<?php
session_start();
$conn = require __DIR__ . '/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

$booking_id = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;

if ($booking_id <= 0) {
    header('Location: admin_panel.php#bookings');
    exit;
}

$sqlBooking = "SELECT * FROM bookings WHERE booking_id = ? LIMIT 1";
$stmtBooking = $conn->prepare($sqlBooking);
$stmtBooking->bind_param('i', $booking_id);
$stmtBooking->execute();
$resultBooking = $stmtBooking->get_result();

if ($resultBooking->num_rows !== 1) {
    die('Заявка не найдена.');
}

$booking = $resultBooking->fetch_assoc();
$stmtBooking->close();

$guest_count = (int)$booking['guest_count'];
$booking_date = $booking['booking_date'];
$start_time = $booking['start_time'];
$booking_id = (int)$booking['booking_id'];

/*Доступные столики:
    - активные
    - подходят по вместимости
    - нет более ранней подтвержденной брони, которая еще не освобождает стол к моменту новой заявки */

$sqlTables = "
    SELECT t.table_id, t.table_number, t.capacity
    FROM tables t
    WHERE t.is_active = 1
      AND t.capacity >= ?
      AND NOT EXISTS (
          SELECT 1
          FROM bookings b
          WHERE b.table_id = t.table_id
            AND b.booking_date = ?
            AND b.status = 'Подтверждена'
            AND b.booking_id <> ?
            AND b.start_time <= ?
            AND (
                b.end_time IS NULL
                OR b.end_time > ?
            )
      )
    ORDER BY t.capacity ASC, t.table_number ASC
";

$stmtTables = $conn->prepare($sqlTables);

if (!$stmtTables) {
    die('Ошибка подготовки списка столов: ' . $conn->error);
}

$stmtTables->bind_param('isiss', $guest_count, $booking_date, $booking_id, $start_time, $start_time);
$stmtTables->execute();
$resultTables = $stmtTables->get_result();

/*Отдельно получаем список столиков, которые скрыты как занятые,чтобы показать админу предупреждение */
$sqlBusyTables = "
    SELECT DISTINCT t.table_number
    FROM tables t
    INNER JOIN bookings b ON b.table_id = t.table_id
    WHERE t.is_active = 1
      AND t.capacity >= ?
      AND b.booking_date = ?
      AND b.status = 'Подтверждена'
      AND b.booking_id <> ?
      AND b.start_time <= ?
      AND (
          b.end_time IS NULL
          OR b.end_time > ?
      )
    ORDER BY t.table_number ASC
";

$stmtBusyTables = $conn->prepare($sqlBusyTables);

if (!$stmtBusyTables) {
    die('Ошибка подготовки списка занятых столов: ' . $conn->error);
}

$stmtBusyTables->bind_param('isiss', $guest_count, $booking_date, $booking_id, $start_time, $start_time);
$stmtBusyTables->execute();
$resultBusyTables = $stmtBusyTables->get_result();

$busyTableNumbers = [];
while ($busyRow = $resultBusyTables->fetch_assoc()) {
    $busyTableNumbers[] = $busyRow['table_number'];
}

$error = $_SESSION['confirm_error'] ?? '';
unset($_SESSION['confirm_error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение заявки</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="hero small-hero">
    <div class="hero-overlay">
        <h1>Подтверждение заявки</h1>
    </div>
</header>

<section class="booking-section">
    <div class="booking-form admin-login-box">
        <p><strong>Код:</strong> <?php echo htmlspecialchars($booking['booking_code']); ?></p>
        <p><strong>Имя:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
        <p><strong>Телефон:</strong> <?php echo htmlspecialchars($booking['phone']); ?></p>
        <p><strong>Дата:</strong> <?php echo htmlspecialchars($booking['booking_date']); ?></p>
        <p><strong>Время начала:</strong> <?php echo htmlspecialchars(substr($booking['start_time'], 0, 5)); ?></p>
        <p><strong>Гостей:</strong> <?php echo htmlspecialchars($booking['guest_count']); ?></p>
        <p><strong>Комментарий:</strong> <?php echo htmlspecialchars($booking['comment']); ?></p>

        <?php if ($error): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form action="process_confirm_booking.php" method="POST">
            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">

            <label style="text-align: left; font-size: 20px;">Выберите столик</label>

            <?php if (!empty($busyTableNumbers)): ?>
                <p class="error-message">
                    Некоторые столики сейчас недоступны для этой заявки, так как на них уже есть более ранние подтвержденные бронирования.
                    Занятые столики: №<?php echo htmlspecialchars(implode(', №', $busyTableNumbers)); ?>.
                    Их можно использовать только после освобождения предыдущими гостями.
                </p>
            <?php endif; ?>

            <?php if ($resultTables->num_rows > 0): ?>
                <select name="table_id" required style="padding: 18px 20px; font-size: 22px; background: rgba(255,255,255,0.14); color: white; border: none;">
                    <option value="">-- Выберите столик --</option>
                    <?php while ($table = $resultTables->fetch_assoc()): ?>
                        <option value="<?php echo $table['table_id']; ?>">
                            Стол №<?php echo $table['table_number']; ?> (мест: <?php echo $table['capacity']; ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label style="text-align: left; font-size: 20px; margin-top: 20px;">
                    Ограничение по времени (только при необходимости)
                </label>
                <input type="time" name="end_time">

                <p style="font-size: 16px; line-height: 1.5; text-align: left; color: rgba(255,255,255,0.8);">
                    Оставьте поле пустым, если ограничение по времени не требуется.
                    Если на выбранный столик есть более поздняя бронь, при необходимости согласуйте
                    с клиентом ограничение по времени и укажите его здесь.
                </p>

                <button type="submit" class="btn">ПОДТВЕРДИТЬ ЗАЯВКУ</button>
            <?php else: ?>
                <p class="error-message">На выбранное время нет подходящих свободных столиков.</p>
            <?php endif; ?>
        </form>
    </div>
</section>

</body>
</html>