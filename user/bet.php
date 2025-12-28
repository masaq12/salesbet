<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$conn = getDBConnection();
$userId = $_SESSION['user_id'];
$error = '';
$success = '';

// Get team info
$teamId = isset($_GET['team_id']) ? intval($_GET['team_id']) : 0;
$team = $conn->query("SELECT * FROM teams WHERE id = $teamId AND is_active = 1")->fetch_assoc();

if (!$team) {
    redirect(SITE_URL . '/user/teams.php');
}

// Get betting limits
$minBet = floatval(getSetting('min_bet_amount', 10));
$maxBet = floatval(getSetting('max_bet_amount', 1000));
$rewardMultiplier = floatval(getSetting('default_reward_multiplier', 1.5));

// Handle bet placement
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    $balance = getUserBalance($userId);
    
    if ($amount < $minBet) {
        $error = 'Minimum bet amount is ' . formatCurrency($minBet);
    } elseif ($amount > $maxBet) {
        $error = 'Maximum bet amount is ' . formatCurrency($maxBet);
    } elseif ($amount > $balance) {
        $error = 'Insufficient balance';
    } else {
        // Calculate potential reward
        $potentialReward = $amount * $rewardMultiplier;
        
        // Deduct from balance
        $conn->query("UPDATE users SET balance = balance - $amount WHERE id = $userId");
        
        // Create bet
        $stmt = $conn->prepare("INSERT INTO bets (user_id, team_id, amount, potential_reward) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iidd", $userId, $teamId, $amount, $potentialReward);
        
        if ($stmt->execute()) {
            // Log transaction
            $conn->query("INSERT INTO transactions (user_id, type, amount, status) VALUES ($userId, 'bet_placed', $amount, 'completed')");
            
            createNotification($userId, 'Bet Placed! 🎯', 'Your bet of ' . formatCurrency($amount) . ' on ' . $team['name'] . ' has been placed. Potential reward: ' . formatCurrency($potentialReward), 'success');
            
            $success = 'Bet placed successfully! Good luck!';
            $_SESSION['balance'] = getUserBalance($userId);
        } else {
            $error = 'Failed to place bet. Please try again.';
        }
        $stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Bet - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Place Your Bet</h1>
                    <p>No-loss betting on <?php echo htmlspecialchars($team['name']); ?></p>
                </div>
                <div class="top-bar-right">
                    <div class="balance-display">
                        <span class="label">Available Balance</span>
                        <span class="amount"><?php echo formatCurrency(getUserBalance($userId)); ?></span>
                    </div>
                </div>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                    <div style="margin-top: 15px;">
                        <a href="my-bets.php" class="btn btn-sm btn-primary">View My Bets</a>
                        <a href="teams.php" class="btn btn-sm btn-outline">Back to Teams</a>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">
                            <h3>Team Information</h3>
                        </div>
                        <div class="card-body">
                            <div style="text-align: center; margin-bottom: 20px;">
                                <div class="team-logo" style="margin: 0 auto;">
                                    <?php if ($team['logo_url']): ?>
                                        <img src="../<?php echo $team['logo_url']; ?>" alt="<?php echo htmlspecialchars($team['name']); ?>" 
                                             style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                    <?php else: ?>
                                        <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                                    <?php endif; ?>
                                </div>
                                <h2 style="margin: 15px 0 5px;"><?php echo htmlspecialchars($team['name']); ?></h2>
                                <p style="color: var(--text-secondary);"><?php echo htmlspecialchars($team['description']); ?></p>
                            </div>
                            
                            <div class="team-stats" style="margin: 20px 0;">
                                <div class="team-stat">
                                    <span class="team-stat-label">Performance Score</span>
                                    <span class="team-stat-value"><?php echo $team['performance_score']; ?>%</span>
                                </div>
                                <div class="team-stat">
                                    <span class="team-stat-label">Total Wins</span>
                                    <span class="team-stat-value"><?php echo $team['total_wins']; ?></span>
                                </div>
                                <div class="team-stat">
                                    <span class="team-stat-label">Total Matches</span>
                                    <span class="team-stat-value"><?php echo $team['total_matches']; ?></span>
                                </div>
                            </div>
                            
                            <?php if ($team['crypto_symbol']): ?>
                            <div style="padding: 15px; background: var(--dark-bg); border-radius: 8px; text-align: center;">
                                <div style="font-size: 12px; color: var(--text-secondary); margin-bottom: 5px;">Associated Cryptocurrency</div>
                                <div style="font-size: 18px; font-weight: 600;"><?php echo $team['crypto_symbol']; ?></div>
                                <div style="font-size: 24px; font-weight: 700; color: var(--primary-color);"><?php echo formatCurrency($team['crypto_price']); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">
                            <h3>Place Your Bet</h3>
                        </div>
                        <div class="card-body">
                            <div style="background: linear-gradient(135deg, rgba(99, 102, 241, 0.2), rgba(236, 72, 153, 0.2)); 
                                        padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid var(--primary-color);">
                                <h4 style="margin-bottom: 10px;">🎉 No-Loss Betting!</h4>
                                <p style="margin: 0; color: var(--text-secondary);">
                                    Your stake is never at risk! If you lose, you don't lose your bet amount. 
                                    If you win, you earn rewards! It's a win-win situation.
                                </p>
                            </div>
                            
                            <form method="POST" id="betForm">
                                <div class="form-group">
                                    <label>Bet Amount</label>
                                    <input type="number" name="amount" id="betAmount" step="0.01" min="<?php echo $minBet; ?>" 
                                           max="<?php echo $maxBet; ?>" class="form-control" required 
                                           oninput="calculateReward()" placeholder="Enter amount">
                                    <div style="display: flex; justify-content: space-between; margin-top: 5px; font-size: 12px; color: var(--text-secondary);">
                                        <span>Min: <?php echo formatCurrency($minBet); ?></span>
                                        <span>Max: <?php echo formatCurrency($maxBet); ?></span>
                                    </div>
                                </div>
                                
                                <div style="padding: 20px; background: var(--dark-bg); border-radius: 8px; margin-bottom: 20px;">
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="color: var(--text-secondary);">Your Stake:</span>
                                        <span id="stakeDisplay" style="font-weight: 600;">$0.00</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                        <span style="color: var(--text-secondary);">Multiplier:</span>
                                        <span style="font-weight: 600;"><?php echo $rewardMultiplier; ?>x</span>
                                    </div>
                                    <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid var(--border-color);">
                                        <span style="font-weight: 600;">Potential Reward:</span>
                                        <span id="rewardDisplay" style="font-size: 20px; font-weight: 700; color: var(--success-color);">$0.00</span>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block btn-lg">
                                    🎯 Place Bet
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const multiplier = <?php echo $rewardMultiplier; ?>;
        
        function calculateReward() {
            const amount = parseFloat(document.getElementById('betAmount').value) || 0;
            const reward = amount * multiplier;
            
            document.getElementById('stakeDisplay').textContent = '$' + amount.toFixed(2);
            document.getElementById('rewardDisplay').textContent = '$' + reward.toFixed(2);
        }
        
        // Initialize
        calculateReward();
    </script>
</body>
</html>
