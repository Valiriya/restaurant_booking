<?php
session_start();

$bookingData = $_SESSION['booking_success'] ?? null;
$bookingError = $_SESSION['booking_error'] ?? null;

unset($_SESSION['booking_success'], $_SESSION['booking_error']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Результат бронирования | TastyFood</title>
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
        <h1>Результат бронирования</h1>
    </div>
</header>

<section class="booking-section">
    <div class="booking-form">

        <?php if ($bookingError): ?>
            <h2>Свободных столиков нет</h2>
            <p style="font-size: 24px; line-height: 1.6;">
                <?php echo htmlspecialchars($bookingError); ?>
            </p>
            <a href="booking.php" class="btn">ПОПРОБОВАТЬ СНОВА</a>

        <?php elseif ($bookingData): ?>
            <h2>Ваша заявка передана администратору. После рассмотрения вы сможете проверить ее статус по коду бронирования и номеру телефона.</h2>
            <p style="font-size: 24px; line-height: 1.8; text-align: left;">
                Имя: <?php echo htmlspecialchars($bookingData['guest_name']); ?><br>
                Телефон: <?php echo htmlspecialchars($bookingData['phone']); ?><br>
                Дата: <?php echo htmlspecialchars($bookingData['booking_date']); ?><br>
                Время: <?php echo htmlspecialchars($bookingData['start_time']); ?><br>
                Количество гостей: <?php echo htmlspecialchars($bookingData['guest_count']); ?><br>
                Код бронирования: <strong style="font-size: 32px; letter-spacing: 2px;"><?php echo htmlspecialchars($bookingData['booking_code']); ?></strong><br>
                Статус: <?php echo htmlspecialchars($bookingData['status']); ?>
            </p>

            <p style="font-size: 20px; line-height: 1.6; margin-top: 20px;">
                Сохраните код бронирования или перейдите сразу к проверке статуса.
            </p>

            <a href="check_status.php?code=<?php echo urlencode($bookingData['booking_code']); ?>" class="btn">ПРОВЕРИТЬ СТАТУС</a>

        <?php else: ?>
            <h2>Нет данных для отображения</h2>
            <a href="booking.php" class="btn">К БРОНИРОВАНИЮ</a>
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