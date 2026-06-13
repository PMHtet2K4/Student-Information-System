<?php
include "dbcon.php";
session_start();
require_once "notify_helpers.php";

$id = $_SESSION['ID'] ?? 0;

// Flags to check duplicates
$duplicateField = "";

// Check Student_Code
$checkCodeSql = "SELECT Student_ID FROM student WHERE Student_Code=? AND Student_ID != ?";
$stmt = $con->prepare($checkCodeSql);
$stmt->bind_param("si", $_POST['stuCode'], $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $duplicateField = "Student Code";
}

// Check Email
$checkEmailSql = "SELECT Student_ID FROM student WHERE Email=? AND Student_ID != ?";
$stmt = $con->prepare($checkEmailSql);
$stmt->bind_param("si", $_POST['email'], $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $duplicateField = $duplicateField ? $duplicateField . " & Email" : "Email";
}

// Check Username
$checkUsernameSql = "SELECT Student_ID FROM student WHERE Username=? AND Student_ID != ?";
$stmt = $con->prepare($checkUsernameSql);
$stmt->bind_param("si", $_POST['username'], $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $duplicateField = $duplicateField ? $duplicateField . " & Username" : "Username";
}

// If any duplicates found, alert the user
if ($duplicateField) {
    sis_notice_redirect('error', $duplicateField . ' already exists!', 'admin_side.php#students');
}

// No duplicates, update the student
$sql = "UPDATE student SET
        Student_Code=?,
        Student_Name=?,
        Major_ID=?,
        Date_Of_Birth=?,
        Phone=?,
        Email=?,
        Address=?,
        Username=?,
        Password=?,
        Status=?
        WHERE Student_ID=?";
$stmt = $con->prepare($sql);
$stmt->bind_param(
    "ssisssssssi",
    $_POST['stuCode'],
    $_POST['name'],
    $_POST['major'],
    $_POST['dob'],
    $_POST['phone'],
    $_POST['email'],
    $_POST['address'],
    $_POST['username'],
    $_POST['password'],
    $_POST['status'],
    $id
);
$stmt->execute();

sis_notice_redirect('success', 'Student updated successfully!', 'admin_side.php#students');
?>
