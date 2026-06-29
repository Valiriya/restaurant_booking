<?php
$conn = require __DIR__ . '/config.php';

$resultData = null;
$errorMessage = '';
$prefillCode = isset($_GET['code']) ? trim($_GET['code']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_code = trim($_POST['booking_code'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if ($booking_code === '' || $phone === '') {
        $errorMessage = 'Введите код бронирования и номер телефона.';
    } else {
        $sql = "SELECT guest_name, booking_date, start_time, guest_count, status, booking_code
                FROM bookings
                WHERE booking_code = ? AND phone = ?
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ss', $booking_code, $phone);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $resultData = $result->fetch_assoc();
        } else {
            $errorMessage = 'Заявка не найдена. Проверьте код бронирования и номер телефона.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Проверка статуса | TastyFood</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="hero small-hero">
    <nav class="navbar">
        <div class="logo">TastyFood</div>
        <ul class="nav-links">
            <li><a href="index.php">Главная</a></li>
            <li><a href="booking.php">Бронирование</a></li>
            <li><a href="check_status.php">Проверить бронь</a></li>
            <li><a href="index.php#contacts">Контакты</a></li>
        </ul>
    </nav>

    <div class="hero-overlay">
        <h1>Проверка статуса заявки</h1>
    </div>
</header>

<section class="booking-section">
    <div class="booking-form">
        <form action="check_status.php" method="POST">
            <input
                    type="text"
                    name="booking_code"
                    placeholder="Код бронирования"
                    value="<?php echo htmlspecialchars($prefillCode); ?>"
                    required
            >
            <input type="text" name="phone" placeholder="Телефон" required>
            <button type="submit" class="btn">ПРОВЕРИТЬ</button>
        </form>

        <?php if ($errorMessage): ?>
            <p style="font-size: 22px; margin-top: 25px;">
                <?php echo htmlspecialchars($errorMessage); ?>
            </p>
        <?php endif; ?>

        <?php if ($resultData): ?>
            <div style="margin-top: 30px; font-size: 24px; line-height: 1.8; text-align: left;">
                <p>Имя: <?php echo htmlspecialchars($resultData['guest_name']); ?></p>
                <p>Дата: <?php echo htmlspecialchars($resultData['booking_date']); ?></p>
                <p>Время: <?php echo htmlspecialchars(substr($resultData['start_time'], 0, 5)); ?></p>
                <p>Количество гостей: <?php echo htmlspecialchars($resultData['guest_count']); ?></p>
                <p>Код бронирования: <?php echo htmlspecialchars($resultData['booking_code']); ?></p>
                <p>Статус: <?php echo htmlspecialchars($resultData['status']); ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="contacts" id="contacts">
    <div class="contacts-overlay">
        <p>Адрес: г. Москва, ул. Солнечная, д. 18</p>
        <p>Телефон: +7 (999) 123-45-67</p>
        <p>Часы работы: 10:00 - 22:00</p>
    </div>
</section>

</body>
</html>