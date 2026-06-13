<?php
session_start();
header("Content-Type: application/json");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

include "dbcon.php"; // must provide $con = new mysqli(...)

/* ---------- Grade functions ---------- */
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

/* ---------- Auth ---------- */
$teacherId = (int)($_SESSION['teacherId'] ?? 0);
if ($teacherId <= 0) {
  echo json_encode(["success" => false, "message" => "Unauthorized"]);
  exit;
}

/* ---------- Read JSON ---------- */
$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if (!is_array($data)) {
  echo json_encode(["success" => false, "message" => "Invalid JSON"]);
  exit;
}

$courseId    = (int)($data["course_id"] ?? 0);
$marks       = $data["marks"] ?? [];
$assessments = $data["assessments"] ?? null;

if ($courseId <= 0 || !is_array($marks)) {
  echo json_encode(["success" => false, "message" => "Invalid request format"]);
  exit;
}

/* ---------- Get credit unit ---------- */
$creditUnit = 0;
$stmt = $con->prepare("SELECT Credit_Unit FROM course WHERE Course_ID=? LIMIT 1");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

$creditUnit = (int)($row["Credit_Unit"] ?? 0);
if ($creditUnit <= 0) {
  echo json_encode(["success" => false, "message" => "Course Credit_Unit not found."]);
  exit;
}

/* ---------- Build maxMap ---------- */
$maxMap = [];
if (is_array($assessments)) {
  foreach ($assessments as $a) {
    $caId = (int)($a["course_assessment_id"] ?? 0);
    $max  = $a["percent"] ?? null;
    if ($caId > 0 && is_numeric($max)) {
      $maxMap[$caId] = (float)$max;
    }
  }
}
if (empty($maxMap)) {
  echo json_encode(["success" => false, "message" => "Assessments not provided (cannot validate max)."]);
  exit;
}

/* ---------- Build enrollMap: Student_Code => Enrollment_ID ---------- */
$enrollMap = [];
$studentCodeByEnroll = [];

$stmt = $con->prepare("
  SELECT s.Student_Code, e.Enrollment_ID
  FROM enrollment e
  INNER JOIN student s ON s.Student_ID = e.Student_ID
  WHERE e.Course_ID = ?
");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
  $studentCode = (string)$row["Student_Code"];
  $enrollId = (int)$row["Enrollment_ID"];
  $enrollMap[$studentCode] = $enrollId;
  $studentCodeByEnroll[$enrollId] = $studentCode;
}
$stmt->close();

if (empty($enrollMap)) {
  echo json_encode(["success" => false, "message" => "No enrollments found for this course."]);
  exit;
}

/* ---------- Validate + prepare rows ---------- */
$totals = []; // Enrollment_ID => total score
$toSave = []; // rows to insert

foreach ($marks as $m) {
  $studentCode = (string)($m["student_code"] ?? "");
  $caId        = (int)($m["course_assessment_id"] ?? 0);
  $score       = $m["score"] ?? null;

  if ($studentCode === "" || $caId <= 0) {
    echo json_encode(["success" => false, "message" => "Missing student_code or course_assessment_id"]);
    exit;
  }

  $enrollId = (int)($enrollMap[$studentCode] ?? 0);
  if ($enrollId <= 0) {
    echo json_encode(["success" => false, "message" => "Enrollment not found for student_code: $studentCode"]);
    exit;
  }

  // blank allowed -> skip
  if ($score === null || $score === "") continue;

  if (!is_numeric($score)) {
    echo json_encode(["success" => false, "message" => "Score must be numeric for student_code: $studentCode"]);
    exit;
  }

  $score = (float)$score;
  if ($score < 0) {
    echo json_encode(["success" => false, "message" => "Score cannot be negative for student_code: $studentCode"]);
    exit;
  }

  if (!isset($maxMap[$caId])) {
    echo json_encode(["success" => false, "message" => "Assessment not found (Course_Assessment_ID: $caId)"]);
    exit;
  }

  $maxAllowed = (float)$maxMap[$caId];
  if ($score > $maxAllowed) {
    echo json_encode(["success" => false, "message" => "Score $score exceeds max $maxAllowed for student_code: $studentCode"]);
    exit;
  }

  $totals[$enrollId] = ($totals[$enrollId] ?? 0) + $score;

  $toSave[] = [
    "ca_id"     => $caId,
    "enroll_id" => $enrollId,
    "score"     => (int)round($score)
  ];
}

if (empty($toSave) || empty($totals)) {
  echo json_encode(["success" => false, "message" => "No marks to save."]);
  exit;
}

foreach ($totals as $enrollId => $total) {
  if ($total > 100) {
    echo json_encode(["success" => false, "message" => "Enrollment_ID $enrollId: total $total exceeds 100"]);
    exit;
  }
}

/* ---------- Skip students that already have marks for this course ---------- */
$chkExisting = $con->prepare("
  SELECT 1
  FROM assessment_mark am
  INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
  WHERE am.Enrollment_ID = ? AND ca.Course_ID = ?
  LIMIT 1
");

$existingEnrollments = [];

foreach (array_keys($totals) as $enrollId) {
  $enrollId = (int)$enrollId;
  $chkExisting->bind_param("ii", $enrollId, $courseId);
  $chkExisting->execute();
  if ($chkExisting->get_result()->num_rows > 0) {
    $existingEnrollments[$enrollId] = true;
  }
}
$chkExisting->close();

$filteredTotals = [];
$filteredToSave = [];

foreach ($totals as $enrollId => $total) {
  if (!isset($existingEnrollments[$enrollId])) {
    $filteredTotals[$enrollId] = $total;
  }
}

foreach ($toSave as $row) {
  if (!isset($existingEnrollments[$row["enroll_id"]])) {
    $filteredToSave[] = $row;
  }
}

if (empty($filteredTotals) || empty($filteredToSave)) {
  echo json_encode([
    "success" => false,
    "message" => "Marks already exist. Please update them in Review Marks page."
  ]);
  exit;
}

/* ---------- Transaction: insert marks -> insert result -> link result_id ---------- */
$con->begin_transaction();

try {
  // 1) Insert assessment marks FIRST with Result_ID NULL
  $insMark = $con->prepare("
    INSERT INTO assessment_mark (Course_Assessment_ID, Enrollment_ID, Result_ID, Score)
    VALUES (?, ?, NULL, ?)
  ");

  foreach ($filteredToSave as $r) {
    $caId     = (int)$r["ca_id"];
    $enrollId = (int)$r["enroll_id"];
    $score    = (int)$r["score"];

    $insMark->bind_param("iii", $caId, $enrollId, $score);
    $insMark->execute();
  }
  $insMark->close();

  // 2) Insert result rows (one per Enrollment_ID)
  $insResult = $con->prepare("
    INSERT INTO result (Final_Mark, Grade, Grade_Score, Grade_Point)
    VALUES (?, ?, ?, ?)
  ");

  // 3) Link marks to the new Result_ID
  $link = $con->prepare("
    UPDATE assessment_mark am
    INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
    SET am.Result_ID = ?
    WHERE am.Enrollment_ID = ?
      AND ca.Course_ID = ?
      AND am.Result_ID IS NULL
  ");

  $generated = 0;

  foreach ($filteredTotals as $enrollId => $total) {
    $finalMark  = (int)round($total);
    $grade      = grade_from_mark($finalMark);
    $gradeScore = grade_score_int($grade);
    $gradePoint = (int)round($gradeScore * $creditUnit);

    $insResult->bind_param("isii", $finalMark, $grade, $gradeScore, $gradePoint);
    $insResult->execute();
    $resultId = (int)$con->insert_id;

    $enrollId = (int)$enrollId;
    $link->bind_param("iii", $resultId, $enrollId, $courseId);
    $link->execute();

    // If 0 updated -> something wrong (no marks inserted or Result_ID not NULL etc)
    if ($link->affected_rows <= 0) {
      throw new Exception("Failed to link Result_ID for Enrollment_ID $enrollId");
    }

    $generated++;
  }

  $insResult->close();
  $link->close();

  $con->commit();

  echo json_encode([
    "success" => true,
    "message" => "Set marks successfully.",
    "course_id" => $courseId,
    "generated_results" => $generated,
    "credit_unit" => $creditUnit
  ]);

} catch (Throwable $e) {
  $con->rollback();
  echo json_encode(["success" => false, "message" => "Insert failed: " . $e->getMessage()]);
}
?>
