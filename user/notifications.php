<?php
require_once '../config/config.php';
require_once '../includes/functions.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$userId = $_SESSION['user_id'];
$conn = getDBConnection();

// Mark all as read if requested
if (isset($_GET['mark_all_read'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $userId");
    redirect(SITE_URL . '/user/notifications.php');
}

// Mark single as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $notifId = intval($_GET['id']);
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notifId AND user_id = $userId");
    redirect(SITE_URL . '/user/notifications.php');
}

// Get notifications
$notifications = $conn->query("
    SELECT * FROM notifications 
    WHERE user_id = $userId 
    ORDER BY created_at DESC 
    LIMIT 50
");

$unreadCount = getUnreadNotificationCount($userId);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>🔔 Notifications</h1>
                    <p><?php echo $unreadCount; ?> unread notification<?php echo $unreadCount != 1 ? 's' : ''; ?></p>
                </div>
                <div class="top-bar-right">
                    <?php if ($unreadCount > 0): ?>
                    <a href="?mark_all_read=1" class="btn btn-sm btn-primary">Mark All as Read</a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <?php if ($notifications->num_rows > 0): ?>
                        <?php while ($notif = $notifications->fetch_assoc()): ?>
                        <div style="padding: 20px; border-bottom: 1px solid var(--border-color); 
                                    <?php echo !$notif['is_read'] ? 'background: rgba(99, 102, 241, 0.1);' : ''; ?>">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                                        <h4 style="margin: 0;"><?php echo htmlspecialchars($notif['title']); ?></h4>
                                        <?php if (!$notif['is_read']): ?>
                                        <span style="width: 8px; height: 8px; background: var(--primary-color); border-radius: 50%;"></span>
                                        <?php endif; ?>
                                    </div>
                                    <p style="color: var(--text-secondary); margin-bottom: 10px;">
                                        <?php echo htmlspecialchars($notif['message']); ?>
                                    </p>
                                    <div style="font-size: 12px; color: var(--text-secondary);">
                                        <?php echo timeAgo($notif['created_at']); ?>
                                    </div>
                                </div>
                                <?php if (!$notif['is_read']): ?>
                                <a href="?mark_read=1&id=<?php echo $notif['id']; ?>" 
                                   class="btn btn-sm btn-outline">
                                    Mark as Read
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: 60px 20px; color: var(--text-secondary);">
                            <div style="font-size: 48px; margin-bottom: 15px;">🔕</div>
                            <h3>No Notifications</h3>
                            <p>You're all caught up!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
