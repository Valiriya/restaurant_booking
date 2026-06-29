<?php
session_start();
$conn = require __DIR__ . '/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_panel.php#bookings');
    exit;
}

$booking_id = isset($_POST['booking_id']) ? (int) $_POST['booking_id'] : 0;
$table_id = isset($_POST['table_id']) ? (int) $_POST['table_id'] : 0;
$end_time_raw = trim($_POST['end_time'] ?? '');

if ($booking_id <= 0 || $table_id <= 0) {
    $_SESSION['confirm_error'] = 'Выберите столик.';
    header('Location: confirm_booking.php?booking_id=' . $booking_id);
    exit;
}

$sqlBooking = "SELECT booking_date, start_time FROM bookings WHERE booking_id = ? LIMIT 1";
$stmtBooking = $conn->prepare($sqlBooking);
$stmtBooking->bind_param('i', $booking_id);
$stmtBooking->execute();
$resultBooking = $stmtBooking->get_result();

if ($resultBooking->num_rows !== 1) {
    die('Заявка не найдена.');
}

$booking = $resultBooking->fetch_assoc();
$stmtBooking->close();

$booking_date = $booking['booking_date'];
$start_time = $booking['start_time'];

/*
    Сначала проверяем, не занят ли столик более ранней подтвержденной бронью,
    которая еще не освобождает стол к моменту новой заявки.
*/
$sqlBlockingPrevious = "
    SELECT booking_id
    FROM bookings
    WHERE booking_date = ?
      AND table_id = ?
      AND status = 'Подтверждена'
      AND booking_id <> ?
      AND start_time <= ?
      AND (
          end_time IS NULL
          OR end_time > ?
      )
    LIMIT 1
";

$stmtBlockingPrevious = $conn->prepare($sqlBlockingPrevious);
$stmtBlockingPrevious->bind_param('siiss', $booking_date, $table_id, $booking_id, $start_time, $start_time);
$stmtBlockingPrevious->execute();
$resultBlockingPrevious = $stmtBlockingPrevious->get_result();

if ($resultBlockingPrevious->num_rows > 0) {
    $_SESSION['confirm_error'] = 'Этот столик уже занят предыдущими гостями. Его можно выбрать только после освобождения или при наличии согласованного ограничения у более ранней брони.';
    header('Location: confirm_booking.php?booking_id=' . $booking_id);
    exit;
}

$stmtBlockingPrevious->close();

$restaurant_close = '22:00:00';

/*
    Вариант 1: ограничение не указано.
    Тогда нельзя подтверждать стол, если на него уже есть
    более поздняя подтвержденная бронь в этот же день.
*/
if ($end_time_raw === '') {
    $sqlFutureConflict = "
        SELECT booking_id, start_time
        FROM bookings
        WHERE booking_date = ?
          AND table_id = ?
          AND status = 'Подтверждена'
          AND booking_id <> ?
          AND start_time > ?
        ORDER BY start_time ASC
        LIMIT 1
    ";

    $stmtFutureConflict = $conn->prepare($sqlFutureConflict);
    $stmtFutureConflict->bind_param('siis', $booking_date, $table_id, $booking_id, $start_time);
    $stmtFutureConflict->execute();
    $resultFutureConflict = $stmtFutureConflict->get_result();

    if ($resultFutureConflict->num_rows > 0) {
        $futureBooking = $resultFutureConflict->fetch_assoc();
        $_SESSION['confirm_error'] =
            'На выбранный столик уже есть более поздняя бронь на ' .
            substr($futureBooking['start_time'], 0, 5) .
            '. Выберите другой столик или укажите согласованное ограничение по времени.';
        header('Location: confirm_booking.php?booking_id=' . $booking_id);
        exit;
    }

    $stmtFutureConflict->close();

    $sqlUpdate = "
        UPDATE bookings
        SET table_id = ?, end_time = NULL, status = 'Подтверждена'
        WHERE booking_id = ?
    ";

    $stmtUpdate = $conn->prepare($sqlUpdate);
    $stmtUpdate->bind_param('ii', $table_id, $booking_id);
    $stmtUpdate->execute();
    $stmtUpdate->close();

    header('Location: admin_panel.php#bookings');
    exit;
}

/*
    Вариант 2: ограничение по времени указано.
*/
$end_time_db = $end_time_raw . ':00';

if ($end_time_db <= $start_time) {
    $_SESSION['confirm_error'] = 'Ограничение по времени должно быть позже времени начала.';
    header('Location: confirm_booking.php?booking_id=' . $booking_id);
    exit;
}

if ($end_time_db > $restaurant_close) {
    $_SESSION['confirm_error'] = 'Ограничение по времени не может выходить за пределы рабочего времени ресторана.';
    header('Location: confirm_booking.php?booking_id=' . $booking_id);
    exit;
}

/*
    Проверяем конфликты:
    - с бронями без ограничения (NULL) — они блокируют столик с момента начала;
    - с бронями с ограничением — обычное пересечение интервалов.
*/
$sqlConflict = "
    SELECT booking_id
    FROM bookings
    WHERE booking_date = ?
      AND table_id = ?
      AND status = 'Подтверждена'
      AND booking_id <> ?
      AND (
            (end_time IS NULL AND start_time < ?)
         OR (end_time IS NOT NULL AND start_time < ? AND end_time > ?)
      )
    LIMIT 1
";

$stmtConflict = $conn->prepare($sqlConflict);
$stmtConflict->bind_param('siisss', $booking_date, $table_id, $booking_id, $end_time_db, $end_time_db, $start_time);
$stmtConflict->execute();
$resultConflict = $stmtConflict->get_result();

if ($resultConflict->num_rows > 0) {
    $_SESSION['confirm_error'] = 'Этот столик уже занят в указанный интервал. Выберите другой столик или измените ограничение по времени.';
    header('Location: confirm_booking.php?booking_id=' . $booking_id);
    exit;
}

$stmtConflict->close();

$sqlUpdate = "
    UPDATE bookings
    SET table_id = ?, end_time = ?, status = 'Подтверждена'
    WHERE booking_id = ?
";

$stmtUpdate = $conn->prepare($sqlUpdate);
$stmtUpdate->bind_param('isi', $table_id, $end_time_db, $booking_id);
$stmtUpdate->execute();
$stmtUpdate->close();

header('Location: admin_panel.php#bookings');
exit;