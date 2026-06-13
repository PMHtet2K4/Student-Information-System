<?php
session_start();
header('Content-Type: application/json');
include "dbcon.php";

$isAdminLoggedIn =
    (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) ||
    !empty($_SESSION['admin_name']) ||
    !empty($_SESSION['name']);

if (!$isAdminLoggedIn) {
    echo json_encode([
        "success" => false,
        "message" => "Not logged in as admin"
    ]);
    exit;
}

$stmt = $con->prepare("SELECT start_time FROM result_time_window WHERE id = 1 LIMIT 1");
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

echo json_encode([
    "success" => true,
    "start_time" => $row['start_time'] ?? null
]);
?>
