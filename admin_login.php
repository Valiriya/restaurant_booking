<?php
session_start();
$conn = require __DIR__ . '/config.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: admin_panel.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль.';
    } else {
        $sql = "SELECT admin_id, login, password_hash FROM admins WHERE login = ? LIMIT 1";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            die('Ошибка подготовки запроса: ' . $conn->error);
        }

        $stmt->bind_param('s', $login);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password_hash'])) {
                $_SESSION['admin_id'] = $admin['admin_id'];
                $_SESSION['admin_login'] = $admin['login'];

                header('Location: admin_panel.php');
                exit;
            } else {
                $error = 'Неверный логин или пароль.';
            }
        } else {
            $error = 'Неверный логин или пароль.';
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
    <title>Вход администратора | TastyFood</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="hero small-hero">
    <div class="hero-overlay">
        <h1>Панель администратора</h1>
    </div>
</header>

<section class="booking-section">
    <div class="booking-form admin-login-box">
        <form action="admin_login.php" method="POST">
            <input type="text" name="login" placeholder="Логин" required>
            <input type="password" name="password" placeholder="Пароль" required>

            <button type="submit" class="btn">ВОЙТИ</button>
        </form>

        <?php if ($error): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
    </div>
</section>

</body>
</html>