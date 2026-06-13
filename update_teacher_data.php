<?php
include "dbcon.php";
session_start();
require_once "notify_helpers.php";

$teacherId = $_POST['teacherId'] ?? 0;

// Flags to check duplicates
$duplicateField = "";

// Check Email
$checkEmailSql = "SELECT Teacher_ID FROM teacher WHERE Email=? AND Teacher_ID != ?";
$stmt = $con->prepare($checkEmailSql);
$stmt->bind_param("si", $_POST['email'], $teacherId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $duplicateField = "Email";
}

// Check Username
$checkUsernameSql = "SELECT Teacher_ID FROM teacher WHERE Username=? AND Teacher_ID != ?";
$stmt = $con->prepare($checkUsernameSql);
$stmt->bind_param("si", $_POST['username'], $teacherId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $duplicateField = $duplicateField ? $duplicateField . " & Username" : "Username";
}

// If any duplicates found, alert the user
if ($duplicateField) {
    sis_notice_redirect('error', $duplicateField . ' already exists!', 'admin_side.php#teachers');
}

// No duplicates, update the teacher
$sql = "UPDATE teacher SET 
        Teacher_Name=?,
        Department_ID=?,
        Phone=?,
        Email=?,
        Address=?,
        Username=?,
        Password=?,
        Status=?
        WHERE Teacher_ID=?";
$stmt = $con->prepare($sql);
$stmt->bind_param(
    "sissssssi",
    $_POST['name'],
    $_POST['department'],
    $_POST['phone'],
    $_POST['email'],
    $_POST['address'],
    $_POST['username'],
    $_POST['password'],
    $_POST['status'],
    $teacherId
);
$stmt->execute();

// Show success alert and go to teachers section
sis_notice_redirect('success', 'Teacher updated successfully!', 'admin_side.php#teachers');
?>
