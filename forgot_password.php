<?php
session_start();
include "dbcon.php";
header('Content-Type: application/json; charset=utf-8');

function send($ok, $msg = ''){
  $out = ['success' => (bool)$ok];
  if($msg !== '') $out['message'] = $msg;
  echo json_encode($out, JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  send(false, "Invalid request");
}

$action = $_POST['action'] ?? '';

/* =========================
   VERIFY USERNAME + EMAIL
   ========================= */
if ($action === 'verify') {

  $username = trim($_POST['username'] ?? '');
  $email    = trim($_POST['email'] ?? '');

  if($username === '' || $email === ''){
    send(false, "All fields are required");
  }

  // Check Student
  $sql = "SELECT Student_ID FROM student WHERE Username = ? AND Email = ? LIMIT 1";
  $stmt = $con->prepare($sql);
  if(!$stmt) send(false, "Server error");
  $stmt->bind_param("ss", $username, $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($row = $result->fetch_assoc()) {
    $_SESSION['reset_user_id'] = (int)$row['Student_ID'];
    $_SESSION['reset_table']   = 'student';
    send(true);
  }
  $stmt->close();

  // Check Teacher
  $sql = "SELECT Teacher_ID FROM teacher WHERE Username = ? AND Email = ? LIMIT 1";
  $stmt = $con->prepare($sql);
  if(!$stmt) send(false, "Server error");
  $stmt->bind_param("ss", $username, $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($row = $result->fetch_assoc()) {
    $_SESSION['reset_user_id'] = (int)$row['Teacher_ID'];
    $_SESSION['reset_table']   = 'teacher';
    send(true);
  }
  $stmt->close();

  send(false, "No match found");
}

/* =========================
   RESET PASSWORD
   ========================= */
if ($action === 'reset') {

  if (!isset($_SESSION['reset_user_id'], $_SESSION['reset_table'])) {
    send(false, "Session expired");
  }

  $new_password     = (string)($_POST['newPassword'] ?? '');
  $confirm_password = (string)($_POST['confirmPassword'] ?? '');

  if(trim($new_password) === '' || trim($confirm_password) === ''){
    send(false, "All fields are required");
  }

  if ($new_password !== $confirm_password) {
    send(false, "Passwords do not match");
  }

  // ✅ Strong password rules (same as student/teacher update password)
  $hasLength    = (strlen($new_password) >= 8);
  $hasUppercase = preg_match('/[A-Z]/', $new_password);
  $hasLowercase = preg_match('/[a-z]/', $new_password);
  $hasNumber    = preg_match('/[0-9]/', $new_password);
  $hasSpecial   = preg_match('/[!@#$%^&*()_\+\-=\[\]{};\':"\\\\|,.<>\/?]/', $new_password);

  $missing = [];
if(!$hasLength)    $missing[] = "at least 8 characters";
if(!$hasUppercase) $missing[] = "uppercase letter";
if(!$hasLowercase) $missing[] = "lowercase letter";
if(!$hasNumber)    $missing[] = "number";
if(!$hasSpecial)   $missing[] = "special character";

if(!empty($missing)){
  send(false, "Missing: " . implode(", ", $missing));
}

  // hash
  $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
  if(!$hashed_password){
    send(false, "Server error (hash failed)");
  }

  $table = $_SESSION['reset_table'];

  // allow only these tables (security)
  if($table !== 'student' && $table !== 'teacher'){
    send(false, "Invalid session");
  }

  $id_field = ($table === 'student') ? 'Student_ID' : 'Teacher_ID';
  $user_id  = (int)$_SESSION['reset_user_id'];

  $sql = "UPDATE `$table` SET Password = ? WHERE `$id_field` = ? LIMIT 1";
  $stmt = $con->prepare($sql);
  if(!$stmt) send(false, "Server error");
  $stmt->bind_param("si", $hashed_password, $user_id);

  if ($stmt->execute()) {
    $stmt->close();
    // clear only reset session keys (better than destroying all session)
    unset($_SESSION['reset_user_id'], $_SESSION['reset_table']);
    send(true, "Password reset successful");
  }

  $stmt->close();
  send(false, "Update failed");
}

send(false, "Invalid action");