<?php
session_start();
$conn = require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: booking.php');
    exit;
}

$guest_name   = trim($_POST['guest_name'] ?? '');
$booking_date = trim($_POST['booking_date'] ?? '');
$start_time   = trim($_POST['start_time'] ?? '');
$guest_count  = (int)($_POST['guest_count'] ?? 0);
$phone        = trim($_POST['phone'] ?? '');
$comment      = trim($_POST['comment'] ?? '');

if ($guest_name === '' || $booking_date === '' || $start_time === '' || $guest_count <= 0 || $phone === '') {
    die('Пожалуйста, заполните все обязательные поля.');
}

$startDateTime = DateTime::createFromFormat('Y-m-d H:i', $booking_date . ' ' . $start_time);

if (!$startDateTime) {
    die('Некорректная дата или время бронирования.');
}

$start_time_db = $startDateTime->format('H:i:s');

$restaurant_open = '10:00:00';
$restaurant_close = '22:00:00';

if ($start_time_db < $restaurant_open || $start_time_db > $restaurant_close) {
    die('Заявки принимаются только в рабочее время ресторана: с 10:00 до 22:00.');
}

$status = 'Новая';
$booking_code = 'TEMP-' . uniqid();

$sqlInsert = "
    INSERT INTO bookings
    (table_id, guest_name, phone, guest_count, booking_date, start_time, end_time, status, comment, booking_code)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
";

$table_id = null;
$end_time = null;

$stmtInsert = $conn->prepare($sqlInsert);

if (!$stmtInsert) {
    die('Ошибка подготовки запроса: ' . $conn->error);
}

$stmtInsert->bind_param(
    'ississssss',
    $table_id,
    $guest_name,
    $phone,
    $guest_count,
    $booking_date,
    $start_time_db,
    $end_time,
    $status,
    $comment,
    $booking_code
);

if ($stmtInsert->execute()) {
    $booking_id = $stmtInsert->insert_id;
    $final_booking_code = 'BR-' . str_pad($booking_id, 4, '0', STR_PAD_LEFT);

    $sqlUpdateCode = "UPDATE bookings SET booking_code = ? WHERE booking_id = ?";
    $stmtUpdateCode = $conn->prepare($sqlUpdateCode);

    if (!$stmtUpdateCode) {
        die('Ошибка подготовки обновления кода: ' . $conn->error);
    }

    $stmtUpdateCode->bind_param('si', $final_booking_code, $booking_id);
    $stmtUpdateCode->execute();
    $stmtUpdateCode->close();

    $_SESSION['booking_success'] = [
        'guest_name'   => $guest_name,
        'phone'        => $phone,
        'booking_date' => $booking_date,
        'start_time'   => substr($start_time_db, 0, 5),
        'guest_count'  => $guest_count,
        'booking_code' => $final_booking_code,
        'status'       => $status
    ];

    header('Location: result.php');
    exit;
} else {
    die('Ошибка при сохранении заявки: ' . $stmtInsert->error);
}