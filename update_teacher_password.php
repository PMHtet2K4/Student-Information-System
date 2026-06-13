<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once "dbcon.php";

function send($ok, $msg){
  echo json_encode(["success"=>$ok, "message"=>$msg]);
  exit;
}

$teacherId = $_SESSION['teacherId'] ?? $_SESSION['teacher_id'] ?? $_SESSION['ID'] ?? null;
if(!$teacherId){
  send(false, "User not logged in");
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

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

// Optional strength rule
$hasLength = strlen($newPassword) >= 8;
$hasUpper  = preg_match('/[A-Z]/', $newPassword);
$hasLower  = preg_match('/[a-z]/', $newPassword);
$hasNum    = preg_match('/[0-9]/', $newPassword);
$hasSpec   = preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $newPassword);

if(!($hasLength && $hasUpper && $hasLower && $hasNum && $hasSpec)){
  send(false, "Password must be 8+ chars with uppercase, lowercase, number, special char");
}

$stmt = $con->prepare("SELECT Password FROM teacher WHERE Teacher_ID = ? LIMIT 1");
$stmt->bind_param("i", $teacherId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$user){
  send(false, "User not found");
}

$stored = $user['Password'] ?? '';
$isHash = preg_match('/^\$(2y|2a|argon2)/', $stored);

// Verify (supports hash OR plain)
$valid = $isHash ? password_verify($currentPassword, $stored)
                 : hash_equals((string)$stored, (string)$currentPassword);

if(!$valid){
  send(false, "Current password is incorrect");
}

// Save hashed
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);
$up = $con->prepare("UPDATE teacher SET Password=? WHERE Teacher_ID=?");
$up->bind_param("si", $newHash, $teacherId);

if($up->execute()){
  $up->close();
  send(true, "Password updated successfully!");
}

$up->close();
send(false, "Error updating password");