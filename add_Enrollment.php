<?php
$pdo = new PDO("mysql:host=localhost;dbname=studentinformationsystem", "root", "");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
require_once "notify_helpers.php";

$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function respondEnrollment(bool $success, string $message, string $redirect = ''): void
{
    global $isAjax;

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'redirect' => $redirect
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($success) {
        sis_notice_redirect('success', $message, $redirect ?: 'admin_side.php#enrollment');
    }

    sis_notice_redirect('error', $message, $redirect ?: 'addEnrollment.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    respondEnrollment(false, 'Please submit the enrollment form first.', 'addEnrollment.php');
}

try {
    $studentCode = strtoupper(trim($_POST['student'] ?? ''));
    $academicYear = trim($_POST['academic_year'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $batch = trim($_POST['batch'] ?? '');
    $section = trim($_POST['section'] ?? '-');
    $courseCodes = array_values(array_filter(array_map(
        static fn($code) => strtoupper(trim((string)$code)),
        $_POST['course_codes'] ?? []
    )));

    if (!$studentCode || !$academicYear || !$year || !$batch || empty($courseCodes)) {
        respondEnrollment(false, 'Missing required data.', 'addEnrollment.php');
    }

    if (count($courseCodes) !== count(array_unique($courseCodes))) {
        respondEnrollment(false, 'Duplicate courses selected.', 'addEnrollment.php');
    }

    $pdo->beginTransaction();

    $getStudent = $pdo->prepare("SELECT Student_ID, Status FROM student WHERE Student_Code = ?");
    $getStudent->execute([$studentCode]);
    $student = $getStudent->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        respondEnrollment(false, 'Student code "' . $studentCode . '" is not in the database yet. Please add the student first.', 'addEnrollment.php');
    }

    $placeholders = implode(',', array_fill(0, count($courseCodes), '?'));
    $sql = "SELECT Course_ID, Course_Code FROM course WHERE Course_Code IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($courseCodes);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($courses) !== count($courseCodes)) {
        respondEnrollment(false, 'Some courses were not found.', 'addEnrollment.php');
    }

    $alreadyEnrolled = [];
    $checkEnroll = $pdo->prepare("SELECT Course_ID FROM enrollment WHERE Student_ID = ? AND Course_ID = ?");
    foreach ($courses as $course) {
        $checkEnroll->execute([$student['Student_ID'], $course['Course_ID']]);
        if ($checkEnroll->fetchColumn()) {
            $alreadyEnrolled[] = $course['Course_Code'];
        }
    }

    if (!empty($alreadyEnrolled)) {
        respondEnrollment(false, 'Student is already enrolled in: ' . implode(', ', $alreadyEnrolled), 'addEnrollment.php');
    }

    $studentStatus = strtolower(trim((string)($student['Status'] ?? '')));
    if ($studentStatus !== 'active') {
        respondEnrollment(false, 'Enrollment not allowed. Student is ' . $student['Status'], 'addEnrollment.php');
    }

    $insert = $pdo->prepare("
        INSERT INTO enrollment (Student_ID, Course_ID, Academic_Year, Year, Batch, Section)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($courses as $course) {
        $insert->execute([
            $student['Student_ID'],
            $course['Course_ID'],
            $academicYear,
            $year,
            $batch,
            $section
        ]);
    }

    $pdo->commit();
    respondEnrollment(true, 'Enrollment added successfully.', 'admin_side.php#enrollment');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    respondEnrollment(false, 'Error: ' . $e->getMessage(), 'addEnrollment.php');
}
?>
