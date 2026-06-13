<?php
include "dbcon.php";
session_start();
require_once "notify_helpers.php";

$sql = "UPDATE department SET 
        Department_Code=?,
        Department_Name=?
        WHERE Department_ID=?";

$stmt = $con->prepare($sql);
$stmt->bind_param("ssi",
    $_POST['code'],
    $_POST['name'],
    $_POST['departmentId']
);

$stmt->execute();

sis_notice_redirect('success', 'Department updated successfully!', 'admin_side.php#departments');
?>
