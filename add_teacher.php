<?php
session_start();
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php-error.log');

function send_json($success, $message, $field = null, $extra = []) {
    $response = array_merge(['success'=>$success, 'message'=>$message], $extra);
    if ($field) $response['field'] = $field;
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

/* ===========================
   GET JSON INPUT
=========================== */
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    send_json(false, 'No data received');
}

/* ===========================
   REQUIRED FIELDS
=========================== */
$required = ['teacherName','department','phone','email','address','username','passwordd'];

foreach ($required as $field) {
    if (!isset($input[$field]) || trim($input[$field]) === '') {
        send_json(false, 'All fields are required', $field);
    }
}

/* ===========================
   SANITIZE INPUTS
=========================== */
$teacherName = trim($input['teacherName']);
$depID       = (int)$input['department'];
$username    = trim($input['username']);
$password    = password_hash($input['passwordd'], PASSWORD_DEFAULT);
$phone       = preg_replace('/\D/', '', $input['phone']);
$email       = strtolower(trim($input['email']));
$address     = trim($input['address']);
$status      = 'active';

/* ===========================
   VALIDATION
=========================== */

/* Teacher Name Validation */
$name_parts = array_filter(explode(' ', $teacherName));
if (count($name_parts) < 2 || strlen($teacherName) < 5 || 
    !preg_match('/^[a-zA-Z\s\.\-]+$/', $teacherName)) {
    send_json(false,
        'Teacher name must contain at least two words and valid characters',
        'teacherName'
    );
}

/* Phone */
if (!preg_match('/^09\d{9}$/', $phone)) {
    send_json(false,
        'Phone number must start with 09 and be exactly 11 digits',
        'phone'
    );
}

/* Email */
if (!preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/i', $email)) {
    send_json(false,
        'Email must be a valid @gmail.com address',
        'email'
    );
}

/* Username */
if (strlen($username) < 4 || !preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    send_json(false,
        'Username must be at least 4 characters and contain only letters, numbers, and underscores',
        'username'
    );
}

/* ===========================
   DATABASE CONNECTION
=========================== */
require_once 'dbcon.php';

$stmt = mysqli_prepare($con, "SELECT Department_ID FROM department WHERE Department_ID = ?");
mysqli_stmt_bind_param($stmt, "i", $depID);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) === 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($con);
    send_json(false, 'Selected department was not found', 'department');
}
mysqli_stmt_close($stmt);

/* ===========================
   DUPLICATE CHECKS
=========================== */

$duplicateChecks = [
    ['sql' => "SELECT Teacher_ID FROM teacher WHERE TRIM(Teacher_Name) = TRIM(?)", 'param' => $teacherName, 'field' => 'teacherName', 'message' => 'Teacher name already exists in teacher records'],
    ['sql' => "SELECT Teacher_ID FROM teacher WHERE Username = ?", 'param' => $username, 'field' => 'username', 'message' => 'Username already exists in teacher records'],
    ['sql' => "SELECT Student_ID FROM student WHERE Username = ?", 'param' => $username, 'field' => 'username', 'message' => 'Username already exists in student records'],
    ['sql' => "SELECT Admin_ID FROM admin WHERE Username = ?", 'param' => $username, 'field' => 'username', 'message' => 'Username already exists in admin records'],
    ['sql' => "SELECT Teacher_ID FROM teacher WHERE Email = ?", 'param' => $email, 'field' => 'email', 'message' => 'Email already exists in teacher records'],
    ['sql' => "SELECT Student_ID FROM student WHERE Email = ?", 'param' => $email, 'field' => 'email', 'message' => 'Email already exists in student records'],
    ['sql' => "SELECT Teacher_ID FROM teacher WHERE Phone = ?", 'param' => $phone, 'field' => 'phone', 'message' => 'Phone number already exists in teacher records'],
    ['sql' => "SELECT Student_ID FROM student WHERE Phone = ?", 'param' => $phone, 'field' => 'phone', 'message' => 'Phone number already exists in student records'],
];

foreach ($duplicateChecks as $check) {
    if (record_exists($con, $check['sql'], $check['param'])) {
        mysqli_close($con);
        send_json(false, $check['message'], $check['field']);
    }
}

/* ===========================
   INSERT TEACHER
=========================== */

$insert_sql = "INSERT INTO teacher 
(Department_ID, Teacher_Name, Phone, Email, Address, Username, Password, Status)
VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($con, $insert_sql);

mysqli_stmt_bind_param(
    $stmt,
    "isssssss",
    $depID,
    $teacherName,
    $phone,
    $email,
    $address,
    $username,
    $password,
    $status
);

if (mysqli_stmt_execute($stmt)) {

    $new_id = mysqli_insert_id($con);

    mysqli_stmt_close($stmt);
    mysqli_close($con);

    send_json(true, 'Teacher added successfully', null, [
        'Teacher_ID' => $new_id
    ]);

} else {

    $errorCode = mysqli_errno($con);
    $error = mysqli_error($con);

    mysqli_stmt_close($stmt);
    mysqli_close($con);

    if ($errorCode === 1062) {
        send_json(false, 'Username already exists.', 'username');
    }
    send_json(false, 'Database error: ' . $error);
}
?>
