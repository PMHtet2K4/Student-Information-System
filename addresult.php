<?php
session_start();
header("Content-Type: application/json");

include "dbcon.php"; // must provide $con = new mysqli(...)

$teacherId = (int)($_SESSION['teacherId'] ?? 0);
if ($teacherId <= 0) {
  echo json_encode(["success" => false, "message" => "Unauthorized"]);
  exit;
}

$courseId = (int)($_GET["Course_ID"] ?? 0);
if ($courseId <= 0) {
  echo json_encode(["success" => false, "message" => "Invalid Course_ID"]);
  exit;
}

/* ---------- grade helpers ---------- */
function grade_from_mark($m) {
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

// Your result.Grade_Score is INT in your schema, so we store int values.
function grade_score_int($grade) {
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
    default:   return 0; // F
  }
}

/* ---------- get credit unit (allow 0) ---------- */
$creditUnit = 0;

// if course not found, treat as 0 (your request)
$stmt = $con->prepare("SELECT Credit_Unit FROM course WHERE Course_ID=? LIMIT 1");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
  $creditUnit = (int)($row["Credit_Unit"] ?? 0);
}
$stmt->close();
// No exit here. Credit unit 0 is allowed.

/* ---------- get totals per Enrollment_ID for this course ---------- */
/*
  We must ensure we only sum marks belonging to this course:
  assessment_mark -> course_assessment -> Course_ID
*/
$stmt = $con->prepare("
  SELECT
    am.Enrollment_ID,
    SUM(am.Score) AS total,
    SUM(CASE WHEN am.Result_ID IS NULL OR am.Result_ID=0 THEN 1 ELSE 0 END) AS no_result_cnt
  FROM assessment_mark am
  INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
  WHERE ca.Course_ID = ?
  GROUP BY am.Enrollment_ID
");
$stmt->bind_param("i", $courseId);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($r = $res->fetch_assoc()) {
  $rows[] = $r;
}
$stmt->close();

if (empty($rows)) {
  echo json_encode(["success" => false, "message" => "No marks found for this course"]);
  exit;
}

/* ---------- generate results and update assessment_mark.Result_ID ---------- */
$con->begin_transaction();

try {
  // Insert into result table
  $insResult = $con->prepare("
    INSERT INTO result (Final_Mark, Grade, Grade_Score, Grade_Point)
    VALUES (?, ?, ?, ?)
  ");

  // Update result_id for marks of this course+enrollment
  $updMark = $con->prepare("
    UPDATE assessment_mark am
    INNER JOIN course_assessment ca ON ca.Course_Assessment_ID = am.Course_Assessment_ID
    SET am.Result_ID = ?
    WHERE am.Enrollment_ID = ? AND ca.Course_ID = ?
  ");

  $generated = 0;
  $skipped = 0;

  foreach ($rows as $r) {
    $enrollId = (int)$r["Enrollment_ID"];
    $total = (float)$r["total"];
    $noResultCnt = (int)$r["no_result_cnt"];

    // validate total
    if ($total > 100) {
      throw new Exception("Enrollment_ID $enrollId total $total exceeds 100");
    }

    // If already has Result_ID for all rows, skip
    if ($noResultCnt === 0) {
      $skipped++;
      continue;
    }

    $finalMark  = (int)round($total);
    $grade      = grade_from_mark($finalMark);
    $gradeScore = grade_score_int($grade);

    // ✅ Your rule: if credit unit is 0, grade point = 0
    $gradePoint = ($creditUnit > 0) ? ($gradeScore * $creditUnit) : 0;

    $insResult->bind_param("isii", $finalMark, $grade, $gradeScore, $gradePoint);
    $insResult->execute();

    $resultId = (int)$con->insert_id;

    $updMark->bind_param("iii", $resultId, $enrollId, $courseId);
    $updMark->execute();

    $generated++;
  }

  $insResult->close();
  $updMark->close();

  $con->commit();

  echo json_encode([
    "success" => true,
    "message" => "Results generated",
    "course_id" => $courseId,
    "credit_unit" => $creditUnit,
    "generated" => $generated,
    "skipped" => $skipped
  ]);

} catch (Throwable $e) {
  $con->rollback();
  echo json_encode(["success" => false, "message" => $e->getMessage()]);
}