<?php
$userId = $_SESSION['user_id'] ?? 0;
$unreadCount = 0;
if ($userId > 0) {
    require_once __DIR__ . '/../includes/functions.php';
    $unreadCount = getUnreadNotificationCount($userId);
}
?>
<div class="sidebar">
    <div class="sidebar-header">
        <h2>SalesBets</h2>
        <p style="color: var(--text-secondary); font-size: 12px;">Your Dashboard</p>
    </div>
    
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">📊 Dashboard</a></li>
        <li><a href="teams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'teams.php' ? 'active' : ''; ?>">🏆 Teams</a></li>
        <li><a href="leaderboards.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'leaderboards.php' ? 'active' : ''; ?>">🏅 Leaderboards</a></li>
        <li><a href="my-bets.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'my-bets.php' ? 'active' : ''; ?>">🎯 My Bets</a></li>
        <li>
            <a href="notifications.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'notifications.php' ? 'active' : ''; ?>">
                🔔 Notifications
                <?php if ($unreadCount > 0): ?>
                    <span style="background: var(--danger-color); color: white; padding: 2px 8px; border-radius: 12px; font-size: 11px; margin-left: 5px;">
                        <?php echo $unreadCount; ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
        <li><a href="deposit.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'deposit.php' ? 'active' : ''; ?>">💳 Deposit</a></li>
        <li><a href="withdraw.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'withdraw.php' ? 'active' : ''; ?>">💰 Withdraw</a></li>
        <li><a href="transactions.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>">📜 Transactions</a></li>
        <li><a href="profile.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">👤 Profile</a></li>
        <li><a href="../logout.php">🚪 Logout</a></li>
    </ul>
</div>
