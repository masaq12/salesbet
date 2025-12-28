<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$userId = $_SESSION['user_id'];
$conn = getDBConnection();

$success = '';
$error = '';

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_profile'])) {
        $email = sanitize($_POST['email']);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format';
        } else {
            $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
            $stmt->bind_param("si", $email, $userId);
            if ($stmt->execute()) {
                $success = 'Profile updated successfully';
                $user['email'] = $email;
            } else {
                $error = 'Failed to update profile';
            }
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password must be at least 6 characters';
        } elseif (!password_verify($current_password, $user['password_hash'])) {
            $error = 'Current password is incorrect';
        } else {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->bind_param("si", $new_hash, $userId);
            if ($stmt->execute()) {
                $success = 'Password changed successfully';
            } else {
                $error = 'Failed to change password';
            }
        }
    }
}

// Get user statistics
$stats = [
    'total_bets' => $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId")->fetch_assoc()['count'],
    'won_bets' => $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId AND status = 'won'")->fetch_assoc()['count'],
    'pending_bets' => $conn->query("SELECT COUNT(*) as count FROM bets WHERE user_id = $userId AND status = 'pending'")->fetch_assoc()['count'],
    'total_winnings' => $conn->query("SELECT COALESCE(SUM(potential_reward - amount), 0) as total FROM bets WHERE user_id = $userId AND status = 'won'")->fetch_assoc()['total'],
    'following_teams' => $conn->query("SELECT COUNT(*) as count FROM team_followers WHERE user_id = $userId")->fetch_assoc()['count'],
];

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>👤 My Profile</h1>
                    <p>Manage your account settings</p>
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Profile Overview -->
            <div class="stats-grid" style="margin-bottom: 30px;">
                <div class="stat-card">
                    <div class="stat-icon primary">💰</div>
                    <div class="stat-label">Current Balance</div>
                    <div class="stat-value"><?php echo formatCurrency($user['balance']); ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">🎯</div>
                    <div class="stat-label">Total Bets</div>
                    <div class="stat-value"><?php echo $stats['total_bets']; ?></div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon warning">🏆</div>
                    <div class="stat-label">Won Bets</div>
                    <div class="stat-value"><?php echo $stats['won_bets']; ?></div>
                    <div class="stat-change positive">
                        <?php echo $stats['total_bets'] > 0 ? round(($stats['won_bets'] / $stats['total_bets']) * 100, 1) : 0; ?>% win rate
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon success">💵</div>
                    <div class="stat-label">Total Winnings</div>
                    <div class="stat-value"><?php echo formatCurrency($stats['total_winnings']); ?></div>
                </div>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                <!-- Profile Information -->
                <div class="card">
                    <div class="card-header">
                        <h3>Profile Information</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled
                                       style="background: var(--dark-bg); color: var(--text-secondary); cursor: not-allowed;">
                                <small style="color: var(--text-secondary);">Username cannot be changed</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Member Since</label>
                                <input type="text" value="<?php echo date('F j, Y', strtotime($user['created_at'])); ?>" disabled
                                       style="background: var(--dark-bg); color: var(--text-secondary); cursor: not-allowed;">
                            </div>
                            
                            <button type="submit" name="update_profile" class="btn btn-primary">
                                Update Profile
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Change Password -->
                <div class="card">
                    <div class="card-header">
                        <h3>Change Password</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" required>
                                <small style="color: var(--text-secondary);">Minimum 6 characters</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" name="change_password" class="btn btn-warning">
                                Change Password
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Account Statistics -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>Account Statistics</h3>
                </div>
                <div class="card-body">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                        <div style="text-align: center; padding: 20px; background: var(--dark-bg); border-radius: 12px;">
                            <div style="font-size: 32px; margin-bottom: 10px;">🎲</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;"><?php echo $stats['total_bets']; ?></div>
                            <div style="color: var(--text-secondary);">Total Bets Placed</div>
                        </div>
                        
                        <div style="text-align: center; padding: 20px; background: var(--dark-bg); border-radius: 12px;">
                            <div style="font-size: 32px; margin-bottom: 10px;">✅</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;"><?php echo $stats['won_bets']; ?></div>
                            <div style="color: var(--text-secondary);">Successful Bets</div>
                        </div>
                        
                        <div style="text-align: center; padding: 20px; background: var(--dark-bg); border-radius: 12px;">
                            <div style="font-size: 32px; margin-bottom: 10px;">⏳</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;"><?php echo $stats['pending_bets']; ?></div>
                            <div style="color: var(--text-secondary);">Pending Results</div>
                        </div>
                        
                        <div style="text-align: center; padding: 20px; background: var(--dark-bg); border-radius: 12px;">
                            <div style="font-size: 32px; margin-bottom: 10px;">❤️</div>
                            <div style="font-size: 24px; font-weight: bold; margin-bottom: 5px;"><?php echo $stats['following_teams']; ?></div>
                            <div style="color: var(--text-secondary);">Teams Following</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
