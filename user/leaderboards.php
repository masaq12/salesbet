<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$conn = getDBConnection();

// Get top users by balance
$topUsers = $conn->query("
    SELECT username, balance, 
           (SELECT COUNT(*) FROM bets WHERE user_id = users.id AND status = 'won') as wins,
           (SELECT COUNT(*) FROM bets WHERE user_id = users.id) as total_bets
    FROM users 
    WHERE is_admin = 0 
    ORDER BY balance DESC 
    LIMIT 20
");

// Get top teams by performance
$topTeams = $conn->query("
    SELECT name, performance_score, total_wins, total_matches,
           (SELECT COUNT(*) FROM team_followers WHERE team_id = teams.id) as followers
    FROM teams 
    WHERE is_active = 1 
    ORDER BY performance_score DESC 
    LIMIT 20
");

// Get recent winners
$recentWinners = $conn->query("
    SELECT u.username, b.amount, b.potential_reward, t.name as team_name, b.created_at
    FROM bets b
    JOIN users u ON b.user_id = u.id
    JOIN teams t ON b.team_id = t.id
    WHERE b.status = 'won'
    ORDER BY b.updated_at DESC
    LIMIT 15
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leaderboards - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .leaderboard-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .leaderboard-tab {
            padding: 15px 30px;
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        
        .leaderboard-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .leaderboard-content {
            display: none;
        }
        
        .leaderboard-content.active {
            display: block;
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 20px;
            background: var(--card-bg);
            border-radius: 12px;
            margin-bottom: 15px;
            transition: transform 0.3s;
        }
        
        .leaderboard-item:hover {
            transform: translateX(5px);
        }
        
        .leaderboard-rank {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            border-radius: 50%;
            margin-right: 20px;
        }
        
        .leaderboard-rank.gold {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
        }
        
        .leaderboard-rank.silver {
            background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
            color: #000;
        }
        
        .leaderboard-rank.bronze {
            background: linear-gradient(135deg, #cd7f32, #e8a87c);
            color: #000;
        }
        
        .leaderboard-rank.regular {
            background: var(--dark-bg);
            color: var(--text-primary);
        }
        
        .leaderboard-info {
            flex: 1;
        }
        
        .leaderboard-name {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .leaderboard-stats {
            display: flex;
            gap: 20px;
            color: var(--text-secondary);
            font-size: 14px;
        }
        
        .leaderboard-value {
            font-size: 20px;
            font-weight: bold;
            color: var(--success-color);
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>🏆 Leaderboards</h1>
                    <p>See who's dominating the platform</p>
                </div>
            </div>
            
            <div class="leaderboard-tabs">
                <button class="leaderboard-tab active" onclick="switchTab('users')">
                    👥 Top Users
                </button>
                <button class="leaderboard-tab" onclick="switchTab('teams')">
                    🏅 Top Teams
                </button>
                <button class="leaderboard-tab" onclick="switchTab('winners')">
                    💰 Recent Winners
                </button>
            </div>
            
            <!-- Top Users -->
            <div id="users-content" class="leaderboard-content active">
                <div class="card">
                    <div class="card-header">
                        <h3>Top Users by Balance</h3>
                    </div>
                    <div class="card-body">
                        <?php 
                        $rank = 1;
                        while ($user = $topUsers->fetch_assoc()): 
                            $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'regular'));
                        ?>
                        <div class="leaderboard-item">
                            <div class="leaderboard-rank <?php echo $rankClass; ?>">
                                <?php echo $rank; ?>
                            </div>
                            <div class="leaderboard-info">
                                <div class="leaderboard-name"><?php echo htmlspecialchars($user['username']); ?></div>
                                <div class="leaderboard-stats">
                                    <span>🎯 <?php echo $user['wins']; ?> wins</span>
                                    <span>📊 <?php echo $user['total_bets']; ?> total bets</span>
                                    <span>💹 <?php echo $user['total_bets'] > 0 ? round(($user['wins'] / $user['total_bets']) * 100, 1) : 0; ?>% win rate</span>
                                </div>
                            </div>
                            <div class="leaderboard-value">
                                <?php echo formatCurrency($user['balance']); ?>
                            </div>
                        </div>
                        <?php 
                            $rank++;
                        endwhile; 
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Top Teams -->
            <div id="teams-content" class="leaderboard-content">
                <div class="card">
                    <div class="card-header">
                        <h3>Top Performing Teams</h3>
                    </div>
                    <div class="card-body">
                        <?php 
                        $rank = 1;
                        while ($team = $topTeams->fetch_assoc()): 
                            $rankClass = $rank == 1 ? 'gold' : ($rank == 2 ? 'silver' : ($rank == 3 ? 'bronze' : 'regular'));
                        ?>
                        <div class="leaderboard-item">
                            <div class="leaderboard-rank <?php echo $rankClass; ?>">
                                <?php echo $rank; ?>
                            </div>
                            <div class="leaderboard-info">
                                <div class="leaderboard-name"><?php echo htmlspecialchars($team['name']); ?></div>
                                <div class="leaderboard-stats">
                                    <span>🏆 <?php echo $team['total_wins']; ?>/<?php echo $team['total_matches']; ?> wins</span>
                                    <span>👥 <?php echo $team['followers']; ?> followers</span>
                                </div>
                            </div>
                            <div class="leaderboard-value" style="color: var(--primary-color);">
                                <?php echo $team['performance_score']; ?>%
                            </div>
                        </div>
                        <?php 
                            $rank++;
                        endwhile; 
                        ?>
                    </div>
                </div>
            </div>
            
            <!-- Recent Winners -->
            <div id="winners-content" class="leaderboard-content">
                <div class="card">
                    <div class="card-header">
                        <h3>Recent Winners</h3>
                    </div>
                    <div class="card-body">
                        <?php while ($winner = $recentWinners->fetch_assoc()): ?>
                        <div class="leaderboard-item">
                            <div style="font-size: 30px; margin-right: 20px;">🎉</div>
                            <div class="leaderboard-info">
                                <div class="leaderboard-name"><?php echo htmlspecialchars($winner['username']); ?></div>
                                <div class="leaderboard-stats">
                                    <span>🎯 Bet on <?php echo htmlspecialchars($winner['team_name']); ?></span>
                                    <span>💵 Staked <?php echo formatCurrency($winner['amount']); ?></span>
                                    <span>🕒 <?php echo date('M j, g:i A', strtotime($winner['created_at'])); ?></span>
                                </div>
                            </div>
                            <div class="leaderboard-value">
                                +<?php echo formatCurrency($winner['potential_reward'] - $winner['amount']); ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function switchTab(tab) {
            // Hide all content
            document.querySelectorAll('.leaderboard-content').forEach(el => {
                el.classList.remove('active');
            });
            
            // Remove active from all tabs
            document.querySelectorAll('.leaderboard-tab').forEach(el => {
                el.classList.remove('active');
            });
            
            // Show selected content
            document.getElementById(tab + '-content').classList.add('active');
            
            // Activate selected tab
            event.target.classList.add('active');
        }
    </script>
</body>
</html>
