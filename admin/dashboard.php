<?php
require_once '../config/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();

// Get statistics
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_admin = 0")->fetch_assoc()['count'];
$totalTeams = $conn->query("SELECT COUNT(*) as count FROM teams")->fetch_assoc()['count'];
$totalBets = $conn->query("SELECT COUNT(*) as count FROM bets")->fetch_assoc()['count'];
$pendingBets = $conn->query("SELECT COUNT(*) as count FROM bets WHERE status = 'pending'")->fetch_assoc()['count'];
$totalRevenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM transactions WHERE type = 'deposit' AND status = 'completed'")->fetch_assoc()['total'];

// Get recent users
$recentUsers = $conn->query("SELECT id, username, email, balance, created_at FROM users WHERE is_admin = 0 ORDER BY created_at DESC LIMIT 5");

// Get recent bets
$recentBets = $conn->query("
    SELECT b.*, u.username, t.name as team_name 
    FROM bets b 
    JOIN users u ON b.user_id = u.id 
    JOIN teams t ON b.team_id = t.id 
    ORDER BY b.created_at DESC 
    LIMIT 10
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Admin Dashboard</h1>
                    <p>Welcome back, <?php echo $_SESSION['username']; ?></p>
                </div>
                <div class="top-bar-right">
                    <div class="user-info">
                        <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                        <div>
                            <div style="font-weight: 600;"><?php echo $_SESSION['username']; ?></div>
                            <div style="font-size: 12px; color: var(--text-secondary);">Administrator</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">👥</div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?php echo number_format($totalUsers); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">🏆</div>
                    <div class="stat-label">Total Teams</div>
                    <div class="stat-value"><?php echo number_format($totalTeams); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">🎯</div>
                    <div class="stat-label">Total Bets</div>
                    <div class="stat-value"><?php echo number_format($totalBets); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">⏳</div>
                    <div class="stat-label">Pending Bets</div>
                    <div class="stat-value"><?php echo number_format($pendingBets); ?></div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-6">
                    <!-- Recent Users -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Recent Users</h3>
                            <a href="users.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Balance</th>
                                            <th>Joined</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($user = $recentUsers->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo formatCurrency($user['balance']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-6">
                    <!-- Recent Bets -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Recent Bets</h3>
                            <a href="bets.php" class="btn btn-sm btn-primary">View All</a>
                        </div>
                        <div class="card-body">
                            <div class="table-container">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Team</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($bet = $recentBets->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($bet['username']); ?></td>
                                            <td><?php echo htmlspecialchars($bet['team_name']); ?></td>
                                            <td><?php echo formatCurrency($bet['amount']); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = '';
                                                switch($bet['status']) {
                                                    case 'won': $statusClass = 'badge-success'; break;
                                                    case 'lost': $statusClass = 'badge-danger'; break;
                                                    case 'pending': $statusClass = 'badge-warning'; break;
                                                    case 'refunded': $statusClass = 'badge-info'; break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($bet['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
