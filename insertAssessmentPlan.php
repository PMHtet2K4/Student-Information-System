<?php
session_start();
include "dbcon.php";
require_once "notify_helpers.php";

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
    sis_notice_redirect('error', 'Please submit the assessment form first.', 'addAssessment.php');
}

$courseCode = trim($_POST['course_code'] ?? '');
$assTypes = $_POST['ass_type'] ?? [];
$percentages = $_POST['ass_percentage'] ?? [];

if ($courseCode === '' || empty($assTypes) || empty($percentages)) {
    sis_notice_redirect('error', 'Missing required assessment data.', 'addAssessment.php');
}

if (count($assTypes) !== count($percentages)) {
    sis_notice_redirect('error', 'Assessment data is incomplete.', 'addAssessment.php');
}

$assessmentRows = [];
$selectedTypeIds = [];

for ($i = 0; $i < count($assTypes); $i++) {
    $assTypeID = (int)$assTypes[$i];
    $percentage = (int)$percentages[$i];

    if ($assTypeID <= 0) {
        sis_notice_redirect('error', 'Please select valid assessment types.', 'addAssessment.php');
    }

    if ($percentage < 1 || $percentage > 100) {
        sis_notice_redirect('error', 'Assessment percentage must be between 1 and 100.', 'addAssessment.php');
    }

    $stmtType = $con->prepare("SELECT Name FROM assessment_type WHERE Assessment_Type_ID = ?");
    $stmtType->bind_param("i", $assTypeID);
    $stmtType->execute();
    $typeResult = $stmtType->get_result();
    $typeRow = $typeResult->fetch_assoc();
    $stmtType->close();

    if (!$typeRow) {
        sis_notice_redirect('error', 'One or more assessment types were not found.', 'addAssessment.php');
    }

    $selectedTypeIds[] = $assTypeID;
    $assessmentRows[] = [
        'type_id' => $assTypeID,
        'type_name' => $typeRow['Name'],
        'percentage' => $percentage,
    ];
}

if (count($selectedTypeIds) !== count(array_unique($selectedTypeIds))) {
    sis_notice_redirect(
        'error',
        'Duplicate assessment types selected. Please choose each assessment type only once.',
        'addAssessment.php'
    );
}

$stmtCourse = $con->prepare("SELECT Course_ID FROM course WHERE Course_Code = ?");
$stmtCourse->bind_param("s", $courseCode);
$stmtCourse->execute();
$resultCourse = $stmtCourse->get_result();

if ($resultCourse->num_rows === 0) {
    $stmtCourse->close();
    sis_notice_redirect('error', 'Course not found.', 'addAssessment.php');
}

$courseRow = $resultCourse->fetch_assoc();
$courseID = (int)$courseRow['Course_ID'];
$stmtCourse->close();

$existingNames = [];
$stmtExisting = $con->prepare("
    SELECT at.Name
    FROM course_assessment ca
    JOIN assessment_type at ON at.Assessment_Type_ID = ca.Assessment_Type_ID
    WHERE ca.Course_ID = ? AND ca.Assessment_Type_ID = ?
    LIMIT 1
");

foreach ($assessmentRows as $row) {
    $stmtExisting->bind_param("ii", $courseID, $row['type_id']);
    $stmtExisting->execute();
    $existingResult = $stmtExisting->get_result();
    $existingRow = $existingResult->fetch_assoc();
    if ($existingRow) {
        $existingNames[] = $existingRow['Name'];
    }
}
$stmtExisting->close();

if (!empty($existingNames)) {
    sis_notice_redirect(
        'error',
        'Assessment type already exists for this course: ' . implode(', ', array_unique($existingNames)),
        'addAssessment.php'
    );
}

$con->begin_transaction();

try {
    $stmtInsert = $con->prepare("
        INSERT INTO course_assessment (Course_ID, Assessment_Type_ID, Assessment_Percentage)
        VALUES (?, ?, ?)
    ");

    foreach ($assessmentRows as $row) {
        $stmtInsert->bind_param("iii", $courseID, $row['type_id'], $row['percentage']);
        $stmtInsert->execute();
    }

    $stmtInsert->close();
    $con->commit();

    sis_notice_redirect('success', 'Assessment plan added successfully', 'admin_side.php#assessment');
} catch (Throwable $e) {
    $con->rollback();
    sis_notice_redirect('error', 'Failed to add assessment plan. ' . $e->getMessage(), 'addAssessment.php');
}
?>
