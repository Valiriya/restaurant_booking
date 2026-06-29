<?php
session_start();
date_default_timezone_set('Europe/Moscow');
$conn = require __DIR__ . '/config.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель | TastyFood</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="hero small-hero">
    <div class="hero-overlay">
        <h1>Панель администратора</h1>
        <p>Здравствуйте, <?php echo htmlspecialchars($_SESSION['admin_login']); ?></p>
        <a href="logout.php" class="btn">ВЫЙТИ</a>
    </div>
</header>

<section class="admin-section" id="bookings">
    <h2>Список бронирований</h2>

    <div id="bookings-container">
        <?php include __DIR__ . '/admin_bookings_fragment.php'; ?>
    </div>
</section>

<script>
    let lastHtml = document.getElementById('bookings-container').innerHTML;

    async function refreshBookings() {
        const container = document.getElementById('bookings-container');

        try {
            const response = await fetch('admin_bookings_fragment.php?ts=' + Date.now(), {
                cache: 'no-store'
            });

            if (!response.ok) {
                return;
            }

            const html = await response.text();

            if (html !== lastHtml) {
                container.innerHTML = html;
                lastHtml = html;
            }
        } catch (error) {
            console.error('Ошибка автообновления:', error);
        }
    }

    setInterval(refreshBookings, 5000);
</script>

</body>
</html>