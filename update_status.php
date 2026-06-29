<?php
session_start();
$conn = require __DIR__ . '/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_panel.php');
    exit;
}

$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
$new_status = isset($_POST['new_status']) ? trim($_POST['new_status']) : '';

$allowed_statuses = array('Подтверждена', 'Отменена', 'Выполнена');

if ($booking_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
    header('Location: admin_panel.php');
    exit;
}

$sql = "UPDATE bookings SET status = ? WHERE booking_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die('Ошибка подготовки запроса: ' . $conn->error);
}

$stmt->bind_param('si', $new_status, $booking_id);
$stmt->execute();
$stmt->close();

header('Location: admin_panel.php#bookings');
exit;