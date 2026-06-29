<?php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TastyFood</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="hero">
    <nav class="navbar">
        <div class="logo">TastyFood</div>
        <ul class="nav-links">
            <li><a href="index.php">Главная</a></li>
            <li><a href="booking.php">Бронирование</a></li>
            <li><a href="check_status.php">Проверить бронь</a></li>
            <li><a href="#contacts">Контакты</a></li>
        </ul>
    </nav>

    <div class="hero-overlay">
        <h1>Добро пожаловать в наш ресторан!</h1>
        <a href="booking.php" class="btn">БРОНИРОВАНИЕ</a>
        <p class="status-link-text">Уже оставили заявку?</p>
        <a href="check_status.php" class="status-link">Проверить статус брони</a>
    </div>
</header>

<section class="about">
    <div class="about-image">
        <img src="images/about.jpg" alt="О ресторане">
    </div>
    <div class="about-text">
        <h2>О нас</h2>
        <p>
            Мы — ресторан итальянской кухни, где каждое блюдо готовится с вниманием
            к деталям и уважением к традициям Италии. Уютный интерьер, теплая атмосфера
            и разнообразное меню делают наш ресторан отличным местом для отдыха, встреч
            и приятных вечеров.
        </p>
    </div>
</section>

<section class="gallery">
    <img src="images/food1.jpg" alt="Блюдо 1">
    <img src="images/food2.jpg" alt="Блюдо 2">
    <img src="images/food3.jpg" alt="Блюдо 3">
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
