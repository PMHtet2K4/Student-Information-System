<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once "dbcon.php";

function send($ok, $msg){
  echo json_encode(["success"=>$ok, "message"=>$msg]);
  exit;
}

$studentId = $_SESSION['studentid'] ?? $_SESSION['student_id'] ?? $_SESSION['ID'] ?? null;
if(!$studentId){
  send(false, "User not logged in");
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

// fallback if normal POST
if(!is_array($data) && !empty($_POST)){
  $data = $_POST;
}
if(!is_array($data)){
  send(false, "Invalid request");
}

$currentPassword = trim($data['current_password'] ?? '');
$newPassword     = trim($data['new_password'] ?? '');

if($currentPassword === '' || $newPassword === ''){
  send(false, "All fields are required");
}

$stmt = $con->prepare("SELECT Password FROM student WHERE Student_ID = ? LIMIT 1");
$stmt->bind_param("i", $studentId);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if(!$row){
  send(false, "Student not found");
}

$stored = rtrim($row['Password'] ?? '');
$isHash = preg_match('/^\$(2y|2a|argon2)/', $stored);

// Verify (supports hash OR plain)
$valid = $isHash ? password_verify($currentPassword, $stored)
                 : hash_equals((string)$stored, (string)$currentPassword);

if(!$valid){
  send(false, "Current password is incorrect");
}

// Always save hashed
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$up = $con->prepare("UPDATE student SET Password=? WHERE Student_ID=?");
$up->bind_param("si", $newHash, $studentId);

if($up->execute()){
  $up->close();
  send(true, "Password updated successfully!");
}

$up->close();
send(false, "Password update failed");
?>