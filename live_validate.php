<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'dbcon.php';

$isAdminLoggedIn =
    (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) ||
    !empty($_SESSION['admin_name']) ||
    !empty($_SESSION['name']);

if (!$isAdminLoggedIn) {
    echo json_encode([
        'success' => false,
        'message' => 'Not logged in as admin'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function respond_live(bool $success, array $payload = []): void
{
    echo json_encode(
        array_merge(['success' => $success], $payload),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function fetch_one(mysqli $con, string $sql, string $types, &...$params): ?array
{
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row ?: null;
}

function record_exists(mysqli $con, string $sql, string $types, &...$params): bool
{
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $exists;
}

$context = trim((string)($_GET['context'] ?? ''));
$field = trim((string)($_GET['field'] ?? ''));
$value = trim((string)($_GET['value'] ?? ''));

if ($context === '' || $field === '') {
    respond_live(false, ['message' => 'Missing validation context.']);
}

switch ($context) {
    case 'student':
        if ($field === 'roll_no') {
            $rollNo = strtoupper($value);
            if ($rollNo === '') {
                respond_live(true, ['ok' => true]);
            }

            $exists = record_exists($con, "SELECT Student_ID FROM student WHERE Student_Code = ?", "s", $rollNo);
            respond_live(true, [
                'ok' => !$exists,
                'message' => $exists ? 'Student code already exists.' : ''
            ]);
        }

        if ($field === 'username') {
            $username = $value;
            if ($username === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Username = ?", "s", $username);
            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Username = ?", "s", $username);
            $existsInAdmin = record_exists($con, "SELECT Admin_ID FROM admin WHERE Username = ?", "s", $username);

            respond_live(true, [
                'ok' => !($existsInStudent || $existsInTeacher || $existsInAdmin),
                'message' => ($existsInStudent || $existsInTeacher || $existsInAdmin)
                    ? 'Username already exists.'
                    : ''
            ]);
        }

        if ($field === 'email') {
            $email = strtolower($value);
            if ($email === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Email = ?", "s", $email);
            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Email = ?", "s", $email);

            respond_live(true, [
                'ok' => !($existsInStudent || $existsInTeacher),
                'message' => ($existsInStudent || $existsInTeacher)
                    ? 'Email already exists.'
                    : ''
            ]);
        }

        if ($field === 'phone') {
            $phone = preg_replace('/\D/', '', $value);
            if ($phone === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Phone = ?", "s", $phone);
            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Phone = ?", "s", $phone);

            respond_live(true, [
                'ok' => !($existsInStudent || $existsInTeacher),
                'message' => ($existsInStudent || $existsInTeacher)
                    ? 'Phone number already exists.'
                    : ''
            ]);
        }
        break;

    case 'teacher':
        if ($field === 'teacher_name') {
            $teacherName = trim($value);
            if ($teacherName === '') {
                respond_live(true, ['ok' => true]);
            }

            $exists = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE TRIM(Teacher_Name) = TRIM(?)", "s", $teacherName);
            respond_live(true, [
                'ok' => !$exists,
                'message' => $exists ? 'Teacher name already exists.' : ''
            ]);
        }

        if ($field === 'username') {
            $username = $value;
            if ($username === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Username = ?", "s", $username);
            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Username = ?", "s", $username);
            $existsInAdmin = record_exists($con, "SELECT Admin_ID FROM admin WHERE Username = ?", "s", $username);

            respond_live(true, [
                'ok' => !($existsInTeacher || $existsInStudent || $existsInAdmin),
                'message' => ($existsInTeacher || $existsInStudent || $existsInAdmin)
                    ? 'Username already exists.'
                    : ''
            ]);
        }

        if ($field === 'email') {
            $email = strtolower($value);
            if ($email === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Email = ?", "s", $email);
            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Email = ?", "s", $email);

            respond_live(true, [
                'ok' => !($existsInTeacher || $existsInStudent),
                'message' => ($existsInTeacher || $existsInStudent)
                    ? 'Email already exists.'
                    : ''
            ]);
        }

        if ($field === 'phone') {
            $phone = preg_replace('/\D/', '', $value);
            if ($phone === '') {
                respond_live(true, ['ok' => true]);
            }

            $existsInTeacher = record_exists($con, "SELECT Teacher_ID FROM teacher WHERE Phone = ?", "s", $phone);
            $existsInStudent = record_exists($con, "SELECT Student_ID FROM student WHERE Phone = ?", "s", $phone);

            respond_live(true, [
                'ok' => !($existsInTeacher || $existsInStudent),
                'message' => ($existsInTeacher || $existsInStudent)
                    ? 'Phone number already exists.'
                    : ''
            ]);
        }
        break;

    case 'course':
        if ($field === 'course_code') {
            $courseCode = strtoupper($value);
            if ($courseCode === '') {
                respond_live(true, ['ok' => true]);
            }

            $exists = record_exists($con, "SELECT Course_ID FROM course WHERE Course_Code = ?", "s", $courseCode);
            respond_live(true, [
                'ok' => !$exists,
                'message' => $exists ? 'Course code already exists.' : ''
            ]);
        }

        if ($field === 'course_name') {
            $courseName = $value;
            if ($courseName === '') {
                respond_live(true, ['ok' => true]);
            }

            $exists = record_exists($con, "SELECT Course_ID FROM course WHERE Course_Name = ?", "s", $courseName);
            respond_live(true, [
                'ok' => !$exists,
                'message' => $exists ? 'Course name already exists.' : ''
            ]);
        }
        break;

    case 'enrollment':
        if ($field === 'student') {
            $studentCode = strtoupper($value);
            if ($studentCode === '') {
                respond_live(true, ['ok' => true]);
            }

            $student = fetch_one($con, "SELECT Student_ID, Status FROM student WHERE Student_Code = ?", "s", $studentCode);
            if (!$student) {
                respond_live(true, [
                    'ok' => false,
                    'message' => 'Student code "' . $studentCode . '" is not in the database yet. Please add the student first.'
                ]);
            }

            $studentStatus = strtolower(trim((string)($student['Status'] ?? '')));
            if ($studentStatus !== 'active') {
                respond_live(true, [
                    'ok' => false,
                    'message' => 'Enrollment not allowed. Student is ' . ($student['Status'] ?? 'inactive')
                ]);
            }

            respond_live(true, ['ok' => true]);
        }
        break;

    case 'assessment_plan':
        if ($field === 'assessment_type') {
            $courseCode = trim((string)($_GET['course_code'] ?? ''));
            $assessmentTypeId = (int)$value;

            if ($courseCode === '' || $assessmentTypeId <= 0) {
                respond_live(true, ['ok' => true]);
            }

            $course = fetch_one($con, "SELECT Course_ID FROM course WHERE Course_Code = ?", "s", $courseCode);
            if (!$course) {
                respond_live(true, [
                    'ok' => false,
                    'message' => 'Course not found.'
                ]);
            }

            $courseId = (int)$course['Course_ID'];
            $existing = fetch_one(
                $con,
                "SELECT at.Name
                 FROM course_assessment ca
                 JOIN assessment_type at ON at.Assessment_Type_ID = ca.Assessment_Type_ID
                 WHERE ca.Course_ID = ? AND ca.Assessment_Type_ID = ?
                 LIMIT 1",
                "ii",
                $courseId,
                $assessmentTypeId
            );

            if ($existing) {
                respond_live(true, [
                    'ok' => false,
                    'message' => 'Assessment type already exists for this course: ' . ($existing['Name'] ?? '')
                ]);
            }

            respond_live(true, ['ok' => true]);
        }
        break;
}

respond_live(false, ['message' => 'Unsupported live validation request.']);
?>
