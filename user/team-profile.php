<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$teamId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$teamId) redirect(SITE_URL . '/user/teams.php');

$conn = getDBConnection();
$userId = $_SESSION['user_id'];

// Get team details
$stmt = $conn->prepare("SELECT * FROM teams WHERE id = ?");
$stmt->bind_param("i", $teamId);
$stmt->execute();
$team = $stmt->get_result()->fetch_assoc();

if (!$team) {
    redirect(SITE_URL . '/user/teams.php');
}

// Check if following
$stmt = $conn->prepare("SELECT id FROM team_followers WHERE user_id = ? AND team_id = ?");
$stmt->bind_param("ii", $userId, $teamId);
$stmt->execute();
$isFollowing = $stmt->get_result()->num_rows > 0;

// Get follower count
$followerCount = $conn->query("SELECT COUNT(*) as count FROM team_followers WHERE team_id = $teamId")->fetch_assoc()['count'];

// Get team stats
$totalBetsOnTeam = $conn->query("SELECT COUNT(*) as count FROM bets WHERE team_id = $teamId")->fetch_assoc()['count'];
$totalWonOnTeam = $conn->query("SELECT COUNT(*) as count FROM bets WHERE team_id = $teamId AND status = 'won'")->fetch_assoc()['count'];

// Get recent bets on this team
$recentBets = $conn->query("
    SELECT b.*, u.username 
    FROM bets b 
    JOIN users u ON b.user_id = u.id 
    WHERE b.team_id = $teamId 
    ORDER BY b.created_at DESC 
    LIMIT 10
");

// Get active embed/stream
$activeEmbed = $conn->query("SELECT * FROM embeds WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1")->fetch_assoc();

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($team['name']); ?> - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .team-profile-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            padding: 40px;
            border-radius: 16px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
        }
        
        .team-profile-logo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            color: var(--primary-color);
            overflow: hidden;
        }
        
        .team-profile-info {
            flex: 1;
        }
        
        .team-profile-name {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .team-profile-stats {
            display: flex;
            gap: 30px;
            margin-top: 20px;
        }
        
        .team-profile-stat {
            text-align: center;
        }
        
        .team-profile-stat-value {
            font-size: 24px;
            font-weight: bold;
            display: block;
        }
        
        .team-profile-stat-label {
            font-size: 14px;
            opacity: 0.9;
            display: block;
        }
        
        .stream-container {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 30px;
        }
        
        .stream-wrapper {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            border-radius: 12px;
            background: var(--dark-bg);
        }
        
        .stream-wrapper iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        
        .chat-container {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 20px;
            height: 600px;
            display: flex;
            flex-direction: column;
        }
        
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--dark-bg);
            border-radius: 8px;
        }
        
        .chat-message {
            margin-bottom: 15px;
            padding: 10px;
            background: var(--card-bg);
            border-radius: 8px;
        }
        
        .chat-username {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .chat-text {
            color: var(--text-secondary);
        }
        
        .chat-input-container {
            display: flex;
            gap: 10px;
        }
        
        .chat-input {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--dark-bg);
            color: var(--text-primary);
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="team-profile-header">
                <div class="team-profile-logo">
                    <?php if ($team['logo_url']): ?>
                        <img src="../<?php echo $team['logo_url']; ?>" alt="<?php echo htmlspecialchars($team['name']); ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                    <?php endif; ?>
                </div>
                
                <div class="team-profile-info">
                    <div class="team-profile-name"><?php echo htmlspecialchars($team['name']); ?></div>
                    <p style="opacity: 0.9; margin-bottom: 20px;"><?php echo htmlspecialchars($team['description']); ?></p>
                    
                    <div class="team-profile-stats">
                        <div class="team-profile-stat">
                            <span class="team-profile-stat-value"><?php echo $team['performance_score']; ?>%</span>
                            <span class="team-profile-stat-label">Performance</span>
                        </div>
                        <div class="team-profile-stat">
                            <span class="team-profile-stat-value"><?php echo $team['total_wins']; ?>/<?php echo $team['total_matches']; ?></span>
                            <span class="team-profile-stat-label">Win/Total</span>
                        </div>
                        <div class="team-profile-stat">
                            <span class="team-profile-stat-value"><?php echo $followerCount; ?></span>
                            <span class="team-profile-stat-label">Followers</span>
                        </div>
                        <div class="team-profile-stat">
                            <span class="team-profile-stat-value"><?php echo $totalBetsOnTeam; ?></span>
                            <span class="team-profile-stat-label">Total Bets</span>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <a href="bet.php?team_id=<?php echo $team['id']; ?>" class="btn btn-success" style="min-width: 150px;">
                        💰 Place Bet
                    </a>
                    <a href="team-about.php?id=<?php echo $team['id']; ?>" class="btn btn-info" style="min-width: 150px;">
                        ℹ️ About Team
                    </a>
                    <button onclick="toggleFollow(<?php echo $team['id']; ?>)" 
                            id="follow-btn"
                            class="btn <?php echo $isFollowing ? 'btn-primary' : 'btn-outline'; ?>">
                        <?php echo $isFollowing ? '✓ Following' : '+ Follow'; ?>
                    </button>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                <!-- Live Stream Section -->
                <div>
                    <?php if ($activeEmbed): ?>
                    <div class="stream-container">
                        <h2 style="margin-bottom: 20px;">🔴 Live Stream</h2>
                        <div class="stream-wrapper">
                            <?php echo $activeEmbed['embed_html']; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Recent Bets on This Team -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Recent Bets on <?php echo htmlspecialchars($team['name']); ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>User</th>
                                            <th>Amount</th>
                                            <th>Potential Reward</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($bet = $recentBets->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($bet['username']); ?></td>
                                            <td><?php echo formatCurrency($bet['amount']); ?></td>
                                            <td><?php echo formatCurrency($bet['potential_reward']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php 
                                                    echo $bet['status'] == 'won' ? 'success' : 
                                                        ($bet['status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($bet['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, Y g:i A', strtotime($bet['created_at'])); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Live Chat Section -->
                <div class="chat-container" style="display: none;">
                    <h3 style="margin-bottom: 15px;">💬 Live Chat</h3>
                    <div class="chat-messages" id="chat-messages">
                        <!-- Chat messages will appear here -->
                        <div class="chat-message">
                            <div class="chat-username">System</div>
                            <div class="chat-text">Welcome to the live chat! Share your thoughts about this team.</div>
                        </div>
                    </div>
                    
                    <div class="chat-input-container">
                        <input type="text" id="chat-input" class="chat-input" placeholder="Type your message...">
                        <button onclick="sendMessage()" class="btn btn-primary">Send</button>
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
                    const btn = document.getElementById('follow-btn');
                    if (data.following) {
                        btn.textContent = '✓ Following';
                        btn.className = 'btn btn-primary';
                    } else {
                        btn.textContent = '+ Follow';
                        btn.className = 'btn btn-outline';
                    }
                    location.reload();
                }
            });
        }
        
        function sendMessage() {
            const input = document.getElementById('chat-input');
            const message = input.value.trim();
            
            if (!message) return;
            
            const messagesDiv = document.getElementById('chat-messages');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'chat-message';
            messageDiv.innerHTML = `
                <div class="chat-username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                <div class="chat-text">${escapeHtml(message)}</div>
            `;
            messagesDiv.appendChild(messageDiv);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
            
            input.value = '';
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        document.getElementById('chat-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    </script>
</body>
</html>
