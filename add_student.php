<?php
// Start session
session_start();

// Force JSON output
header('Content-Type: application/json');

// Log PHP errors instead of showing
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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) send_json(false, 'No data received');

// Required fields
$required_fields = ['roll_no','student_name','major','date_of_birth','username','passwordd'];
$missing_fields = [];
foreach($required_fields as $f){
    if(!isset($input[$f]) || trim($input[$f])==='') $missing_fields[] = ucfirst(str_replace('_',' ',$f));
}
if($missing_fields) send_json(false,'Missing required fields: '.implode(', ',$missing_fields));

// Sanitize inputs
$roll_no = strtoupper(trim($input['roll_no']));
$student_name = trim($input['student_name']);
$username = trim($input['username']);
$password = password_hash($input['passwordd'], PASSWORD_DEFAULT);
$phone = isset($input['phone']) ? preg_replace('/\D/','',$input['phone']) : '';
$email = isset($input['email']) ? strtolower(trim($input['email'])) : '';
$address = isset($input['address']) ? trim($input['address']) : '';
$major = trim($input['major']);
$dob_input = $input['date_of_birth'];
$status = 'active';

// ============================================
// VALIDATIONS
// ============================================

if(!preg_match('/^(KPTMYK|PUMYK)-\d{6}$/',$roll_no))
    send_json(false,'Student code must start with "KPTMYK-" or "PUMYK-" followed by exactly 6 digits','roll_no');

$name_parts = array_filter(explode(' ',$student_name));
if(count($name_parts)<2 || strlen($student_name)<5 || !preg_match('/^[a-zA-Z\s\.\-]+$/',$student_name))
    send_json(false,'Student name must contain at least two words and only letters, spaces, dots, hyphens','student_name');

$major_map = ['CS'=>1,'CT'=>2,'CST'=>3];
if(!isset($major_map[$major]))
    send_json(false,'Invalid major selected. Please select CS, CT, or CST.','major');
$major_id = $major_map[$major];

$dob = DateTime::createFromFormat('Y-m-d',$dob_input);
if(!$dob) send_json(false,'Invalid date of birth format','date_of_birth');
$age = (new DateTime())->diff($dob)->y;
if($age<18 || $age>24)
    send_json(false,"Student age must be between 18 and 24. Current age: $age",'date_of_birth');

if($phone!=='' && !preg_match('/^09\d{9}$/',$phone))
    send_json(false,'Phone number must start with "09" and be exactly 11 digits','phone');

if($email!=='' && !preg_match('/^[a-zA-Z0-9._%+-]+@gmail\.com$/i',$email))
    send_json(false,'Email must be a valid @gmail.com address','email');

if(strlen($username)<4 || !preg_match('/^[a-zA-Z0-9_]+$/',$username))
    send_json(false,'Username must be at least 4 characters and contain only letters, numbers, and underscores','username');

// ============================================
// DATABASE CONNECTION
// ============================================
require_once 'dbcon.php';

// Duplicate checks
$duplicate_checks = [
    ['sql'=>"SELECT Student_ID FROM student WHERE Student_Code = ?", 'param'=>$roll_no, 'field'=>'roll_no', 'msg'=>'Student Roll No / Code already exists'],
    ['sql'=>"SELECT Student_ID FROM student WHERE Username = ?", 'param'=>$username, 'field'=>'username', 'msg'=>'Username already exists in student records'],
    ['sql'=>"SELECT Teacher_ID FROM teacher WHERE Username = ?", 'param'=>$username, 'field'=>'username', 'msg'=>'Username already exists in teacher records'],
    ['sql'=>"SELECT Admin_ID FROM admin WHERE Username = ?", 'param'=>$username, 'field'=>'username', 'msg'=>'Username already exists in admin records'],
];

// Add email & phone duplicates if provided
if($email!=='') {
    $duplicate_checks[] = ['sql'=>"SELECT Student_ID FROM student WHERE Email = ?", 'param'=>$email, 'field'=>'email', 'msg'=>'Email already exists in student records'];
    $duplicate_checks[] = ['sql'=>"SELECT Teacher_ID FROM teacher WHERE Email = ?", 'param'=>$email, 'field'=>'email', 'msg'=>'Email already exists in teacher records'];
}
if($phone!=='') {
    $duplicate_checks[] = ['sql'=>"SELECT Student_ID FROM student WHERE Phone = ?", 'param'=>$phone, 'field'=>'phone', 'msg'=>'Phone number already exists in student records'];
    $duplicate_checks[] = ['sql'=>"SELECT Teacher_ID FROM teacher WHERE Phone = ?", 'param'=>$phone, 'field'=>'phone', 'msg'=>'Phone number already exists in teacher records'];
}

foreach($duplicate_checks as $check){
    if(record_exists($con, $check['sql'], $check['param'])){
        mysqli_close($con);
        send_json(false,$check['msg'],$check['field']);
    }
}

// Insert student
$insert_sql = "INSERT INTO student (Major_ID, Student_Code, Student_Name, Date_Of_Birth, Phone, Email, Address, Username, Password, Status)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = mysqli_prepare($con,$insert_sql);
mysqli_stmt_bind_param($stmt,"isssssssss",$major_id,$roll_no,$student_name,$dob_input,$phone,$email,$address,$username,$password,$status);
if(mysqli_stmt_execute($stmt)){
    $new_id = mysqli_insert_id($con);
    mysqli_stmt_close($stmt);
    mysqli_close($con);
    send_json(true,'Student added successfully',null,['student_id'=>$new_id]);
}else{
    $errorCode = mysqli_errno($con);
    $error = mysqli_error($con);
    mysqli_stmt_close($stmt);
    mysqli_close($con);
    if ($errorCode === 1062) {
        send_json(false, 'Student code, username, or email already exists.');
    }
    send_json(false,'Database error: '.$error);
}
?>
