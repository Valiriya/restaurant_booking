<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Moscow');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Нет доступа');
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    $conn = require __DIR__ . '/config.php';
}

$sql = "
    SELECT 
        b.booking_id,
        b.booking_code,
        b.guest_name,
        b.phone,
        b.guest_count,
        b.booking_date,
        b.start_time,
        b.end_time,
        b.status,
        b.comment,
        t.table_number
    FROM bookings b
    LEFT JOIN tables t ON b.table_id = t.table_id
    ORDER BY b.booking_date DESC, b.start_time DESC, b.booking_id DESC
";

$result = $conn->query($sql);

if (!$result) {
    echo '<p class="error-message">Ошибка запроса к базе: ' . htmlspecialchars($conn->error) . '</p>';
    exit;
}
?>

<?php if ($result->num_rows > 0): ?>
    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
            <tr>
                <th>ID</th>
                <th>Код</th>
                <th>Стол</th>
                <th>Имя гостя</th>
                <th>Телефон</th>
                <th>Гости</th>
                <th>Дата</th>
                <th>Начало</th>
                <th>Ограничение</th>
                <th>Статус</th>
                <th>Комментарий</th>
                <th>Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <?php
                $rowClass = '';

                if ($row['status'] === 'Отменена') {
                    $rowClass = 'cancelled-booking';
                } elseif ($row['status'] === 'Выполнена') {
                    $rowClass = 'past-booking';
                } elseif ($row['status'] === 'Подтверждена') {
                    $rowClass = 'current-booking';
                } elseif ($row['status'] === 'Новая') {
                    $rowClass = 'future-booking';
                }
                ?>
                <tr class="<?php echo $rowClass; ?>">
                    <td><?php echo htmlspecialchars($row['booking_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['booking_code']); ?></td>
                    <td><?php echo $row['table_number'] !== null ? htmlspecialchars($row['table_number']) : '—'; ?></td>
                    <td><?php echo htmlspecialchars($row['guest_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                    <td><?php echo htmlspecialchars($row['guest_count']); ?></td>
                    <td><?php echo htmlspecialchars($row['booking_date']); ?></td>
                    <td><?php echo htmlspecialchars(substr($row['start_time'], 0, 5)); ?></td>
                    <td><?php echo $row['end_time'] ? htmlspecialchars(substr($row['end_time'], 0, 5)) : 'Без ограничения'; ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td><?php echo htmlspecialchars($row['comment']); ?></td>
                    <td class="actions-cell">
                        <?php if ($row['status'] === 'Новая'): ?>
                            <a href="confirm_booking.php?booking_id=<?php echo $row['booking_id']; ?>" class="small-btn" style="display:block; text-align:center;">Назначить стол</a>

                            <form action="update_status.php" method="POST" class="status-form">
                                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                <input type="hidden" name="new_status" value="Отменена">
                                <button type="submit" class="small-btn cancel-btn">Отменить</button>
                            </form>

                        <?php elseif ($row['status'] === 'Подтверждена'): ?>
                            <form action="update_status.php" method="POST" class="status-form">
                                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                <input type="hidden" name="new_status" value="Выполнена">
                                <button type="submit" class="small-btn">Выполнена</button>
                            </form>

                            <form action="update_status.php" method="POST" class="status-form">
                                <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                <input type="hidden" name="new_status" value="Отменена">
                                <button type="submit" class="small-btn cancel-btn">Отменить</button>
                            </form>

                        <?php elseif ($row['status'] === 'Выполнена'): ?>
                            <span>Завершено</span>

                        <?php elseif ($row['status'] === 'Отменена'): ?>
                            <span>Отменено</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="empty-message">Бронирований пока нет.</p>
<?php endif; ?>