<?php
session_start();
header('Content-Type: application/json');
include "dbcon.php";

$teacherId = (int)($_SESSION['teacherId'] ?? 0);
$courseId  = (int)($_GET['Course_ID'] ?? 0);

if ($teacherId <= 0) {
  echo json_encode(["success"=>false, "message"=>"Not logged in"]);
  exit;
}
if ($courseId <= 0) {
  echo json_encode(["success"=>false, "message"=>"Invalid Course_ID"]);
  exit;
}

/* Check teacher owns this course */
$chk = $con->prepare("SELECT Course_ID, Course_Name, Course_Code
                      FROM Course
                      WHERE Course_ID = ? AND Teacher_ID = ?
                      LIMIT 1");
$chk->bind_param("ii", $courseId, $teacherId);
$chk->execute();
$course = $chk->get_result()->fetch_assoc();
$chk->close();

if(!$course){
  echo json_encode(["success"=>false, "message"=>"Unauthorized course"]);
  exit;
}

/* Assessment types for this course */
$aStmt = $con->prepare("SELECT
                          ca.Course_Assessment_ID AS course_assessment_id,
                          at.Name AS name,
                          ca.Assessment_Percentage AS percent
                        FROM Course_Assessment ca
                        JOIN Assessment_Type at
                          ON ca.Assessment_Type_ID = at.Assessment_Type_ID
                        WHERE ca.Course_ID = ?
                        ORDER BY ca.Course_Assessment_ID ASC");
$aStmt->bind_param("i", $courseId);
$aStmt->execute();
$aRes = $aStmt->get_result();

$assessments = [];
$assessmentIds = [];
while($r = $aRes->fetch_assoc()){
  $assessments[] = [
    "course_assessment_id" => (int)$r["course_assessment_id"],
    "name" => $r["name"],
    "percent" => $r["percent"] // UI can ignore
  ];
  $assessmentIds[] = (int)$r["course_assessment_id"];
}
$aStmt->close();

/* Latest academic year */
$yStmt = $con->prepare("SELECT MAX(Academic_Year) AS latest_year
                        FROM Enrollment
                        WHERE Course_ID = ?");
$yStmt->bind_param("i", $courseId);
$yStmt->execute();
$latestYear = $yStmt->get_result()->fetch_assoc()['latest_year'] ?? null;
$yStmt->close();

$students = [];
$enrollIds = [];

if ($latestYear) {
  /* Get enrolled students + Enrollment_ID (IMPORTANT) */
  $sStmt = $con->prepare("SELECT e.Enrollment_ID, s.Student_Code, s.Student_Name
                          FROM Enrollment e
                          JOIN Student s ON s.Student_ID = e.Student_ID
                          WHERE e.Course_ID = ? AND e.Academic_Year = ?
                          ORDER BY RIGHT(s.Student_Code, 6) ASC, s.Student_Code ASC");
  $sStmt->bind_param("is", $courseId, $latestYear);
  $sStmt->execute();
  $sRes = $sStmt->get_result();

  while($row = $sRes->fetch_assoc()){
    $eid = (int)$row["Enrollment_ID"];
    $enrollIds[] = $eid;
    $students[] = [
      "enrollment_id" => $eid,
      "roll" => $row["Student_Code"],
      "name" => $row["Student_Name"],
      "marks" => new stdClass()
    ];
  }
  $sStmt->close();
}

/* Load marks using Enrollment_ID + Course_Assessment_ID */
$marksMap = []; // [enrollment_id][ca_id] => score

if(count($enrollIds) > 0 && count($assessmentIds) > 0){

  $ePlace = implode(",", array_fill(0, count($enrollIds), "?"));
  $cPlace = implode(",", array_fill(0, count($assessmentIds), "?"));

  $types = str_repeat("i", count($enrollIds) + count($assessmentIds));
  $params = array_merge($enrollIds, $assessmentIds);

  $sqlMarks = "SELECT Enrollment_ID, Course_Assessment_ID, Score
               FROM assessment_mark
               WHERE Enrollment_ID IN ($ePlace)
                 AND Course_Assessment_ID IN ($cPlace)";

  $mStmt = $con->prepare($sqlMarks);
  $mStmt->bind_param($types, ...$params);
  $mStmt->execute();
  $mRes = $mStmt->get_result();

  while($m = $mRes->fetch_assoc()){
    $eid = (int)$m["Enrollment_ID"];
    $ca  = (int)$m["Course_Assessment_ID"];
    $marksMap[$eid][(string)$ca] = $m["Score"];
  }
  $mStmt->close();

  foreach($students as &$st){
    $eid = (int)$st["enrollment_id"];
    $st["marks"] = $marksMap[$eid] ?? new stdClass();
  }
  unset($st);
}

echo json_encode([
  "success" => true,
  "course" => $course,
  "assessments" => $assessments,
  "students" => $students,
  "latest_year" => $latestYear
]);
