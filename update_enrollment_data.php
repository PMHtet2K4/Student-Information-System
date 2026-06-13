<?php
include "dbcon.php";
require_once "notify_helpers.php";

$enrollmentId = (int)($_POST['enrollmentId'] ?? 0);
$courseCode = trim($_POST['courseCode'] ?? '');
$academicYear = trim($_POST['acaYear'] ?? '');
$year = trim($_POST['year'] ?? '');
$batch = trim($_POST['batch'] ?? '');
$section = trim($_POST['section'] ?? '');

if ($enrollmentId <= 0 || $courseCode === '' || $academicYear === '' || $year === '' || $batch === '' || $section === '') {
    sis_notice_redirect('error', 'Missing enrollment data.', 'admin_side.php#enrollment');
}

$stmt = $con->prepare("
    SELECT Enrollment_ID, Student_ID, Course_ID, Academic_Year, Year, Batch, Section
    FROM enrollment
    WHERE Enrollment_ID = ?
");
$stmt->bind_param("i", $enrollmentId);
$stmt->execute();
$old = $stmt->get_result()->fetch_assoc();

if (!$old) {
    sis_notice_redirect('error', 'Enrollment not found.', 'admin_side.php#enrollment');
}

$stmt = $con->prepare("SELECT Course_ID FROM course WHERE Course_Code = ?");
$stmt->bind_param("s", $courseCode);
$stmt->execute();
$course = $stmt->get_result()->fetch_assoc();

if (!$course) {
    sis_notice_redirect('error', 'Course not found.', 'admin_side.php#enrollment');
}

$courseId = (int)$course['Course_ID'];

$con->begin_transaction();

try {
    if ($courseId !== (int)$old['Course_ID']) {
        $stmt = $con->prepare("
            UPDATE enrollment
            SET Course_ID = ?
            WHERE Enrollment_ID = ?
        ");
        $stmt->bind_param("ii", $courseId, $enrollmentId);
        $stmt->execute();
    }

    $groupFieldsChanged =
        $academicYear !== (string)$old['Academic_Year'] ||
        $year !== (string)$old['Year'] ||
        $batch !== (string)$old['Batch'] ||
        $section !== (string)$old['Section'];

    if ($groupFieldsChanged) {
        $stmt = $con->prepare("
            UPDATE enrollment
            SET Academic_Year = ?,
                Year = ?,
                Batch = ?,
                Section = ?
            WHERE Student_ID = ?
              AND Academic_Year = ?
              AND Year = ?
              AND Batch = ?
              AND Section = ?
        ");

        $studentId = (int)$old['Student_ID'];
        $oldAcademicYear = (string)$old['Academic_Year'];
        $oldYear = (string)$old['Year'];
        $oldBatch = (string)$old['Batch'];
        $oldSection = (string)$old['Section'];

        $stmt->bind_param(
            "ssssissss",
            $academicYear,
            $year,
            $batch,
            $section,
            $studentId,
            $oldAcademicYear,
            $oldYear,
            $oldBatch,
            $oldSection
        );
        $stmt->execute();
    }

    $con->commit();

    sis_notice_redirect('success', 'Enrollment updated successfully!', 'admin_side.php#enrollment');
} catch (Exception $e) {
    $con->rollback();
    sis_notice_redirect('error', 'Update failed: ' . $e->getMessage(), 'admin_side.php#enrollment');
}
?>
