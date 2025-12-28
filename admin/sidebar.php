<div class="sidebar">
    <div class="sidebar-header">
        <h2>SalesBets</h2>
        <p style="color: var(--text-secondary); font-size: 12px;">Admin Panel</p>
    </div>
    
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">📊 Dashboard</a></li>
        <li><a href="users.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">👥 Users</a></li>
        <li><a href="teams.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'teams.php' ? 'active' : ''; ?>">🏆 Teams</a></li>
        <li><a href="bets.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'bets.php' ? 'active' : ''; ?>">🎯 Bets</a></li>
        <li><a href="transactions.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'transactions.php' ? 'active' : ''; ?>">💰 Transactions</a></li>
        <li><a href="deposits.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'deposits.php' ? 'active' : ''; ?>">💳 Deposit Methods</a></li>
        <li><a href="embeds.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'embeds.php' ? 'active' : ''; ?>">📺 Stream Embeds</a></li>
        <li><a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">⚙️ Settings</a></li>
        <li><a href="../logout.php">🚪 Logout</a></li>
    </ul>
</div>
