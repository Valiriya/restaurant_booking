<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Бронирование | TastyFood</title>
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
        <h1>МЫ ВАС ЖДЕМ!</h1>
        <p>Уже оформили заявку?</p>
        <a href="check_status.php" class="btn">ПРОВЕРИТЬ СТАТУС</a>
    </div>
</header>

<section class="booking-section">
    <h2>Форма для бронирования</h2>

    <form class="booking-form" action="save_booking.php" method="POST">
        <input type="text" name="guest_name" placeholder="Имя" required>
        <input type="date" name="booking_date" required>
        <input type="time" name="start_time" min="10:00" max="20:30" required>
        <input type="number" name="guest_count" placeholder="Количество гостей" min="1" required>
        <input type="text" name="phone" placeholder="Телефон" required>
        <textarea name="comment" placeholder="Комментарий"></textarea>

        <button type="submit" class="btn">ЗАБРОНИРОВАТЬ</button>
    </form>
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