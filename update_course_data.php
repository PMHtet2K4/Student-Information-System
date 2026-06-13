<?php
include "dbcon.php";
session_start();
require_once "notify_helpers.php";

$courseId = $_POST['courseId'] ?? 0;
$courseCode = $_POST['code'] ?? '';
$courseName = $_POST['name'] ?? '';
$creditUnit = $_POST['credit'] ?? 0;
$teacherName = $_POST['teacherName'] ?? '';
$hasExam = $_POST['hasExam'] ?? 0;

// Get teacher ID
$sqlTeacher = "SELECT Teacher_ID FROM teacher WHERE Teacher_Name = ?";
$stmtTeacher = $con->prepare($sqlTeacher);
$stmtTeacher->bind_param("s", $teacherName);
$stmtTeacher->execute();
$resultTeacher = $stmtTeacher->get_result();
$teacher = $resultTeacher->fetch_assoc();

if (!$teacher) {
    sis_notice_redirect('error', 'Error: Teacher not found.', 'admin_side.php#courses');
}

$teacherId = $teacher['Teacher_ID'];

// Check if Course_Code is duplicated for another course
$checkSql = "SELECT Course_ID FROM course WHERE Course_Code = ? AND Course_ID != ?";
$stmtCheck = $con->prepare($checkSql);
$stmtCheck->bind_param("si", $courseCode, $courseId);
$stmtCheck->execute();
$resultCheck = $stmtCheck->get_result();

if ($resultCheck->num_rows > 0) {
    sis_notice_redirect('error', 'Course code already exists!', 'admin_side.php#courses');
}

// No duplicates, update the course
$sql = "UPDATE course SET 
        Course_Code = ?, 
        Course_Name = ?, 
        Credit_Unit = ?, 
        Teacher_ID = ?, 
        Has_Exam = ? 
        WHERE Course_ID = ?";
$stmt = $con->prepare($sql);
$stmt->bind_param("ssiiii", $courseCode, $courseName, $creditUnit, $teacherId, $hasExam, $courseId);
$stmt->execute();

// Show success alert
sis_notice_redirect('success', 'Course updated successfully!', 'admin_side.php#courses');
?>
