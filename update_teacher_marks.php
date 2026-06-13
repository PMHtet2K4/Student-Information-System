<?php
session_start();
header("Content-Type: application/json");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include "dbcon.php";

/* grade helpers */
function grade_from_mark(int $m): string {
  if ($m >= 90) return "A+";
  if ($m >= 80) return "A";
  if ($m >= 75) return "A-";
  if ($m >= 70) return "B+";
  if ($m >= 65) return "B";
  if ($m >= 60) return "B-";
  if ($m >= 55) return "C+";
  if ($m >= 50) return "C";
  if ($m >= 40) return "D";
  return "F";
}
function grade_score_int(string $grade): int {
  switch ($grade) {
    case "A+": return 4;
    case "A":  return 4;
    case "A-": return 3;
    case "B+": return 3;
    case "B":  return 3;
    case "B-": return 2;
    case "C+": return 2;
    case "C":  return 2;
    case "D":  return 1;
    default:   return 0;
  }
}

/* auth */
$teacherId = (int)($_SESSION['teacherId'] ?? 0);
if ($teacherId <= 0) {
  echo json_encode(["success"=>false,"message"=>"Unauthorized"]);
  exit;
}

/* read json */
$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) {
  echo json_encode(["success"=>false,"message"=>"Invalid JSON"]);
  exit;
}

$courseId    = (int)($data["course_id"] ?? 0);
$marks       = $data["marks"] ?? [];
$assessments = $data["assessments"] ?? null;

if ($courseId <= 0 || !is_array($marks) || empty($marks)) {
  echo json_encode(["success"=>false,"message"=>"Invalid request format"]);
  exit;
}

/* credit unit */
$stmt = $con->prepare("SELECT Credit_Unit FROM course WHERE Course_ID=? LIMIT 1");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$creditUnit = (int)($row["Credit_Unit"] ?? 0);
if ($creditUnit <= 0) {
  echo json_encode(["success"=>false,"message"=>"Course Credit_Unit not found"]);
  exit;
}

/* maxMap */
$maxMap = [];
if (is_array($assessments)) {
  foreach ($assessments as $a) {
    $caId = (int)($a["course_assessment_id"] ?? 0);
    $max  = $a["percent"] ?? null;
    if ($caId > 0 && is_numeric($max)) $maxMap[$caId] = (float)$max;
  }
}
if (empty($maxMap)) {
  echo json_encode(["success"=>false,"message"=>"Assessments not provided (cannot validate max)."]);
  exit;
}

/* enrollMap: Student_Code -> Enrollment_ID */
$enrollMap = [];
$stmt = $con->prepare("
  SELECT s.Student_Code, e.Enrollment_ID
  FROM enrollment e
  INNER JOIN student s ON s.Student_ID = e.Student_ID
  WHERE e.Course_ID = ?
");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
  $enrollMap[(string)$r["Student_Code"]] = (int)$r["Enrollment_ID"];
}
$stmt->close();

/* group updates by enrollId */
$updatesByEnroll = [];
foreach ($marks as $m) {
  $studentCode = (string)($m["student_code"] ?? "");
  $caId        = (int)($m["course_assessment_id"] ?? 0);
  $score       = $m["score"] ?? null;

  if ($studentCode === "" || $caId <= 0) {
    echo json_encode(["success"=>false,"message"=>"Missing student_code or course_assessment_id"]);
    exit;
  }

  $enrollId = (int)($enrollMap[$studentCode] ?? 0);
  if ($enrollId <= 0) {
    echo json_encode(["success"=>false,"message"=>"Enrollment not found for student_code: $studentCode"]);
    exit;
  }

  // If blank, you can skip OR set to 0. Here I skip.
  if ($score === null || $score === "") continue;

  if (!is_numeric($score)) {
    echo json_encode(["success"=>false,"message"=>"Score must be numeric"]);
    exit;
  }

  $score = (float)$score;

  if (!isset($maxMap[$caId])) {
    echo json_encode(["success"=>false,"message"=>"Assessment not found: $caId"]);
    exit;
  }
  if ($score < 0 || $score > (float)$maxMap[$caId]) {
    echo json_encode(["success"=>false,"message"=>"Score out of range for assessment $caId"]);
    exit;
  }

  $updatesByEnroll[$enrollId][] = ["caId"=>$caId, "score"=>(int)round($score)];
}

if (empty($updatesByEnroll)) {
  echo json_encode(["success"=>false,"message"=>"No marks to update"]);
  exit;
}

$con->begin_transaction();

try {
  /* update mark (NO error on affected_rows==0) */
  $upd = $con->prepare("
    UPDATE assessment_mark
    SET Score=?
    WHERE Enrollment_ID=? AND Course_Assessment_ID=?
    LIMIT 1
  ");

  /* optional: confirm row exists if update changed 0 rows */
  $existsMark = $con->prepare("
    SELECT 1 FROM assessment_mark
    WHERE Enrollment_ID=? AND Course_Assessment_ID=?
    LIMIT 1
  ");

  /* find Result_ID for enroll+course */
  $getResultId = $con->prepare("
    SELECT am.Result_ID
    FROM assessment_mark am
    INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
    WHERE am.Enrollment_ID=? AND ca.Course_ID=?
    LIMIT 1
  ");

  /* recalc total */
  $sum = $con->prepare("
    SELECT COALESCE(SUM(am.Score),0) AS total
    FROM assessment_mark am
    INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
    WHERE am.Enrollment_ID=? AND ca.Course_ID=?
  ");

  /* update result row */
  $updResult = $con->prepare("
    UPDATE result
    SET Final_Mark=?, Grade=?, Grade_Score=?, Grade_Point=?
    WHERE Result_ID=?
    LIMIT 1
  ");

  foreach ($updatesByEnroll as $enrollId => $list) {
    $enrollId = (int)$enrollId;

    // 1) update marks
    foreach ($list as $u) {
      $score = (int)$u["score"];
      $caId  = (int)$u["caId"];

      $upd->bind_param("iii", $score, $enrollId, $caId);
      $upd->execute();

      // If no change, ensure the row exists (so we don't silently pass wrong CA_ID)
      if ($upd->affected_rows === 0) {
        $existsMark->bind_param("ii", $enrollId, $caId);
        $existsMark->execute();
        if ($existsMark->get_result()->num_rows === 0) {
          throw new Exception("Mark row not found for Enrollment_ID $enrollId, Course_Assessment_ID $caId");
        }
      }
    }

    // 2) get Result_ID
    $getResultId->bind_param("ii", $enrollId, $courseId);
    $getResultId->execute();
    $ridRow = $getResultId->get_result()->fetch_assoc();
    $resultId = (int)($ridRow["Result_ID"] ?? 0);
    if ($resultId <= 0) {
      throw new Exception("Result_ID not found for Enrollment_ID $enrollId (maybe results not generated yet?)");
    }

    // 3) sum total
    $sum->bind_param("ii", $enrollId, $courseId);
    $sum->execute();
    $total = (float)($sum->get_result()->fetch_assoc()["total"] ?? 0);

    if ($total > 100) {
      throw new Exception("Enrollment_ID $enrollId total $total exceeds 100");
    }

    // 4) update result total+grade
    $finalMark  = (int)round($total);
    $grade      = grade_from_mark($finalMark);
    $gradeScore = grade_score_int($grade);
    $gradePoint = (int)round($gradeScore * $creditUnit);

    $updResult->bind_param("isiii", $finalMark, $grade, $gradeScore, $gradePoint, $resultId);
    $updResult->execute();
  }

  $upd->close();
  $existsMark->close();
  $getResultId->close();
  $sum->close();
  $updResult->close();

  $con->commit();

  echo json_encode(["success"=>true,"message"=>"Marks updated. Total/Result updated automatically."]);

} catch (Throwable $e) {
  $con->rollback();
  echo json_encode(["success"=>false,"message"=>"Update failed: ".$e->getMessage()]);
}
?>