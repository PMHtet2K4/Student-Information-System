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

$data = json_decode(file_get_contents("php://input"), true);
$start = trim($data['start_time'] ?? '');

if ($start === '') {
    echo json_encode([
        "success" => false,
        "message" => "Start time required"
    ]);
    exit;
}

$tz = new DateTimeZone("Asia/Yangon");

try {
    $startDT = new DateTime($start, $tz);
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid date/time"
    ]);
    exit;
}

$nowMinute = new DateTime("now", $tz);
$nowMinute->setTime(
    (int)$nowMinute->format("H"),
    (int)$nowMinute->format("i"),
    0
);

if ($startDT < $nowMinute) {
    echo json_encode([
        "success" => false,
        "message" => "Release time must be current time or future time"
    ]);
    exit;
}

$startSql = $startDT->format("Y-m-d H:i:s");

$check = $con->query("SELECT id FROM result_time_window WHERE id = 1 LIMIT 1");

if ($check && $check->num_rows > 0) {
    $stmt = $con->prepare("UPDATE result_time_window SET start_time = ?, end_time = NULL WHERE id = 1");
    $stmt->bind_param("s", $startSql);
} else {
    $stmt = $con->prepare("INSERT INTO result_time_window (id, start_time, end_time) VALUES (1, ?, NULL)");
    $stmt->bind_param("s", $startSql);
}

if (!$stmt->execute()) {
    $stmt->close();
    echo json_encode([
        "success" => false,
        "message" => "DB save failed"
    ]);
    exit;
}

$stmt->close();

echo json_encode([
    "success" => true,
    "message" => "Result start time set successfully",
    "start_time" => $startSql
]);
?>
