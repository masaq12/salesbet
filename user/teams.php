<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$where = $search ? "AND name LIKE '%$search%'" : '';
$teams = $conn->query("SELECT * FROM teams WHERE is_active = 1 $where ORDER BY performance_score DESC");

// Get followed teams
$followedTeams = [];
$result = $conn->query("SELECT team_id FROM team_followers WHERE user_id = $userId");
while ($row = $result->fetch_assoc()) {
    $followedTeams[] = $row['team_id'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teams - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>🏆 All Teams</h1>
                    <p>Browse and follow teams</p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3>Available Teams</h3>
                    <form method="GET" style="display: flex; gap: 10px;">
                        <input type="text" name="search" placeholder="Search teams..." value="<?php echo htmlspecialchars($search); ?>" 
                               style="padding: 8px 12px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--dark-bg); color: var(--text-primary);">
                        <button type="submit" class="btn btn-sm btn-primary">Search</button>
                        <?php if ($search): ?>
                            <a href="teams.php" class="btn btn-sm btn-outline">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-body">
                    <div class="team-grid">
                        <?php while ($team = $teams->fetch_assoc()): ?>
                        <div class="team-card">
                            <a href="team-profile.php?id=<?php echo $team['id']; ?>" style="text-decoration: none; color: inherit;">
                                <div class="team-logo">
                                    <?php if ($team['logo_url']): ?>
                                        <img src="../<?php echo $team['logo_url']; ?>" alt="<?php echo htmlspecialchars($team['name']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="team-name"><?php echo htmlspecialchars($team['name']); ?></div>
                            </a>
                            
                            <div style="text-align: center; color: var(--text-secondary); font-size: 13px; margin: 10px 0;">
                                <?php echo htmlspecialchars($team['description']); ?>
                            </div>
                            
                            <div class="team-stats">
                                <div class="team-stat">
                                    <span class="team-stat-label">Performance</span>
                                    <span class="team-stat-value"><?php echo $team['performance_score']; ?>%</span>
                                </div>
                                <div class="team-stat">
                                    <span class="team-stat-label">Wins/Total</span>
                                    <span class="team-stat-value"><?php echo $team['total_wins']; ?>/<?php echo $team['total_matches']; ?></span>
                                </div>
                            </div>
                            
                            <?php if ($team['crypto_symbol']): ?>
                            <div style="text-align: center; padding: 10px; background: var(--dark-bg); border-radius: 8px; margin: 10px 0;">
                                <div style="font-size: 12px; color: var(--text-secondary);">Crypto</div>
                                <div style="font-weight: 600;"><?php echo $team['crypto_symbol']; ?>: <?php echo formatCurrency($team['crypto_price']); ?></div>
                            </div>
                            <?php endif; ?>
                            
                            <div style="display: flex; gap: 10px;">
                                <a href="bet.php?team_id=<?php echo $team['id']; ?>" class="btn btn-primary" style="flex: 1;">Place Bet</a>
                                <button onclick="toggleFollow(<?php echo $team['id']; ?>)" 
                                        id="follow-btn-<?php echo $team['id']; ?>"
                                        class="btn <?php echo in_array($team['id'], $followedTeams) ? 'btn-success' : 'btn-outline'; ?>"
                                        style="padding: 10px 15px;">
                                    <?php echo in_array($team['id'], $followedTeams) ? '✓' : '+'; ?>
                                </button>
                                
                            </div><br>
                            <div >
                                <a href="team-about.php?id=<?php echo $team['id']; ?>" class="btn btn-info btn-block" >
                                    ℹ️ About Team
                                </a>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function toggleFollow(teamId) {
            fetch('ajax/toggle-follow.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'team_id=' + teamId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    const btn = document.getElementById('follow-btn-' + teamId);
                    if (data.following) {
                        btn.textContent = '✓';
                        btn.className = 'btn btn-success';
                    } else {
                        btn.textContent = '+';
                        btn.className = 'btn btn-outline';
                    }
                }
            });
        }
    </script>
</body>
</html>
