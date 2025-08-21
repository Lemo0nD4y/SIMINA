<?php
session_start();
include "koneksi.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Mark notification as read if requested
if (isset($_GET['mark_read'])) {
    $notif_id = intval($_GET['mark_read']);
    $stmt = $conn->prepare("UPDATE notifikasi SET sudah_dibaca = 1 WHERE id_notifikasi = ? AND id_user = ?");
    $stmt->bind_param("ii", $notif_id, $id_user);
    $stmt->execute();
    $stmt->close();
    header("Location: view_notifications.php");
    exit();
}

// Fetch notifications for user
$stmt = $conn->prepare("SELECT id_notifikasi, pesan_notifikasi, waktu_dibuat, sudah_dibaca FROM notifikasi WHERE id_user = ? ORDER BY waktu_dibuat DESC");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Notifications</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .notification { border-bottom: 1px solid #ccc; padding: 10px 0; }
        .unread { font-weight: bold; background-color: #eef; }
        .time { color: #666; font-size: 0.9em; }
        a.mark-read { margin-left: 10px; font-size: 0.9em; color: blue; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Your Notifications</h1>
    <?php if (count($notifications) === 0): ?>
        <p>No notifications.</p>
    <?php else: ?>
        <?php foreach ($notifications as $notif): ?>
            <div class="notification <?php echo $notif['sudah_dibaca'] ? '' : 'unread'; ?>">
                <?php echo nl2br(htmlspecialchars($notif['pesan_notifikasi'])); ?>
                <span class="time">(<?php echo htmlspecialchars($notif['waktu_dibuat']); ?>)</span>
                <?php if (!$notif['sudah_dibaca']): ?>
                    <a href="?mark_read=<?php echo $notif['id_notifikasi']; ?>" class="mark-read">Mark as read</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
