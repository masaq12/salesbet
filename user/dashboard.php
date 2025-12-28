<?php
require_once '../config/config.php';

if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Get user stats
$balance = getUserBalance($userId);
$totalBets = $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId")->fetch_assoc()['count'];
$wonBets = $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId AND status = 'won'")->fetch_assoc()['count'];
$pendingBets = $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId AND status = 'pending'")->fetch_assoc()['count'];

// Get active teams
$teams = $conn->query("SELECT * FROM teams WHERE is_active = 1 ORDER BY name ASC LIMIT 6");

// Get user's recent bets
$recentBets = $conn->query("
    SELECT b.*, t.name as team_name 
    FROM bets b 
    JOIN teams t ON b.team_id = t.id 
    WHERE b.user_id = $userId 
    ORDER BY b.created_at DESC 
    LIMIT 5
");

// Get active embed
$activeEmbed = $conn->query("SELECT * FROM embeds WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

// Get notifications
$notifications = $conn->query("SELECT * FROM notifications WHERE user_id = $userId AND is_read = 0 ORDER BY created_at DESC LIMIT 5");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Welcome back, <?php echo $_SESSION['username']; ?>!</h1>
                    <p>Ready to make some predictions?</p>
                </div>
                <div class="top-bar-right">
                    <div class="balance-display">
                        <span class="label">Your Balance</span>
                        <span class="amount"><?php echo formatCurrency($balance); ?></span>
                    </div>
                    <div class="user-info">
                        <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                        <div>
                            <div style="font-weight: 600;"><?php echo $_SESSION['username']; ?></div>
                            <div style="font-size: 12px; color: var(--text-secondary);">Member</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistics Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">💰</div>
                    <div class="stat-label">Balance</div>
                    <div class="stat-value"><?php echo formatCurrency($balance); ?></div>
                    <div class="stat-change positive">Available for betting</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">🎯</div>
                    <div class="stat-label">Total Bets</div>
                    <div class="stat-value"><?php echo $totalBets; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">🏆</div>
                    <div class="stat-label">Won Bets</div>
                    <div class="stat-value"><?php echo $wonBets; ?></div>
                    <div class="stat-change positive">
                        <?php echo $totalBets > 0 ? round(($wonBets / $totalBets) * 100, 1) : 0; ?>% win rate
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon danger">⏳</div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-value"><?php echo $pendingBets; ?></div>
                    <div class="stat-change">Awaiting results</div>
                </div>
            </div>
            
            <!-- Live Stream Section -->
            <?php if ($activeEmbed): ?>
            <div class="card">
                <div class="card-header">
                    <h3>🔴 Live Stream</h3>
                </div>
                <div class="card-body">
                    <div style="position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;">
                        <?php echo $activeEmbed['embed_html']; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Featured Teams -->
            <div class="card">
                <div class="card-header">
                    <h3>Featured Teams</h3>
                    <a href="teams.php" class="btn btn-sm btn-primary">View All Teams</a>
                </div>
                <div class="card-body">
                    <div class="team-grid">
                        <?php while ($team = $teams->fetch_assoc()): ?>
                        <div class="team-card" onclick="window.location.href='team.php?id=<?php echo $team['id']; ?>'">
                            <div class="team-logo">
                                <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                            </div>
                            <div class="team-name"><?php echo htmlspecialchars($team['name']); ?></div>
                            <div class="team-stats">
                                <div class="team-stat">
                                    <span class="team-stat-label">Performance</span>
                                    <span class="team-stat-value"><?php echo $team['performance_score']; ?>%</span>
                                </div>
                                <div class="team-stat">
                                    <span class="team-stat-label">Wins</span>
                                    <span class="team-stat-value"><?php echo $team['total_wins']; ?></span>
                                </div>
                            </div>
                            <a href="bet.php?team_id=<?php echo $team['id']; ?>" class="btn btn-primary btn-block" 
                               onclick="event.stopPropagation()">Place Bet</a><br>
                            <a href="team-about.php?id=<?php echo $team['id']; ?>" class="btn btn-info btn-block" >
                                ℹ️ About Team
                            </a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Bets -->
            <div class="card">
                <div class="card-header">
                    <h3>Your Recent Bets</h3>
                    <a href="my-bets.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Team</th>
                                    <th>Amount</th>
                                    <th>Potential Reward</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recentBets->num_rows > 0): ?>
                                    <?php while ($bet = $recentBets->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($bet['team_name']); ?></td>
                                        <td><?php echo formatCurrency($bet['amount']); ?></td>
                                        <td><?php echo formatCurrency($bet['potential_reward']); ?></td>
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
                                        <td><?php echo date('M d, Y', strtotime($bet['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center" style="padding: 40px; color: var(--text-secondary);">
                                            No bets yet. Start by placing your first bet!
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
