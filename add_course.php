<?php
session_start();
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

function send_json($success, $message, $field = null, $extra = []) {
    $response = array_merge([
        'success' => $success,
        'message' => $message
    ], $extra);

    if ($field) {
        $response['field'] = $field;
    }

    echo json_encode($response);
    exit();
}

function record_exists(mysqli $con, string $sql, string $value): bool {
    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "s", $value);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    $exists = mysqli_stmt_num_rows($stmt) > 0;
    mysqli_stmt_close($stmt);

    return $exists;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    send_json(false, 'No data received');
}

$required = ['course_code','course_name','credit_unit','teacherName'];

foreach ($required as $field) {
    if (!isset($input[$field]) || trim($input[$field]) === '') {
        send_json(false, 'All fields are required', $field);
    }
}

/* ===========================
   SANITIZE INPUTS
=========================== */
$courseCode = strtoupper(trim($input['course_code']));
$courseName = trim($input['course_name']);
$creditUnit = (int)$input['credit_unit'];
$teacherID  = (int)$input['teacherName'];
$hasExam    = isset($input['has_exam']) ? (int)$input['has_exam'] : 0;

/* ===========================
   VALIDATION
=========================== */

/* Course Code */
if (!preg_match('/^[A-Z]{2,5}-\d{3,5}$/', $courseCode)) {
    send_json(false,
        'Course code format invalid (Example: CS-1101)',
        'course_code'
    );
}

/* Course Name */
if (strlen($courseName) < 3) {
    send_json(false,
        'Course name must be at least 3 characters',
        'course_name'
    );
}

/* Credit Unit */
if ($creditUnit < 1 || $creditUnit > 10) {
    send_json(false,
        'Credit unit must be between 1 and 10',
        'credit_unit'
    );
}

/* Teacher */
if ($teacherID <= 0) {
    send_json(false,
        'Please select a teacher',
        'teacherName'
    );
}

require_once 'dbcon.php';

$stmt = mysqli_prepare($con, "SELECT Teacher_ID, Status FROM teacher WHERE Teacher_ID = ?");
mysqli_stmt_bind_param($stmt, "i", $teacherID);
mysqli_stmt_execute($stmt);
$teacherResult = mysqli_stmt_get_result($stmt);
$teacherRow = $teacherResult ? mysqli_fetch_assoc($teacherResult) : null;
mysqli_stmt_close($stmt);

if (!$teacherRow) {
    mysqli_close($con);
    send_json(false, 'Selected teacher was not found', 'teacherName');
}

if (strtolower((string)($teacherRow['Status'] ?? '')) !== 'active') {
    mysqli_close($con);
    send_json(false, 'Selected teacher is not active', 'teacherName');
}

if (record_exists($con, "SELECT Course_ID FROM course WHERE Course_Code = ?", $courseCode)) {
    mysqli_close($con);
    send_json(false, 'Course code already exists', 'course_code');
}

if (record_exists($con, "SELECT Course_ID FROM course WHERE Course_Name = ?", $courseName)) {
    mysqli_close($con);
    send_json(false, 'Course name already exists', 'course_name');
}

$insert_sql = "INSERT INTO course 
(Course_Code, Course_Name, Credit_Unit, Teacher_ID, Has_Exam)
VALUES (?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($con, $insert_sql);

mysqli_stmt_bind_param(
    $stmt,
    "ssiii",
    $courseCode,
    $courseName,
    $creditUnit,
    $teacherID,
    $hasExam
);

if (mysqli_stmt_execute($stmt)) {

    $new_id = mysqli_insert_id($con);

    mysqli_stmt_close($stmt);
    mysqli_close($con);

    send_json(true, 'Course added successfully', null, [
        'Course_ID' => $new_id
    ]);

} else {

    $errorCode = mysqli_errno($con);
    $error = mysqli_error($con);

    mysqli_stmt_close($stmt);
    mysqli_close($con);

    if ($errorCode === 1062) {
        send_json(false, 'Course code already exists', 'course_code');
    }
    send_json(false, 'Database error: ' . $error);
}
?>
