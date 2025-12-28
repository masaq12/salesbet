<?php
require_once '../config/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST as $key => $value) {
        if ($key != 'submit') {
            updateSetting($key, sanitize($value));
        }
    }
    $success = 'Settings updated successfully';
}

// Get all settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Settings</h1>
                    <p>Configure platform settings</p>
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>Betting Settings</h3>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label>Minimum Bet Amount ($)</label>
                                    <input type="number" name="min_bet_amount" step="0.01" 
                                           value="<?php echo $settings['min_bet_amount'] ?? '10.00'; ?>" 
                                           class="form-control" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label>Maximum Bet Amount ($)</label>
                                    <input type="number" name="max_bet_amount" step="0.01" 
                                           value="<?php echo $settings['max_bet_amount'] ?? '1000.00'; ?>" 
                                           class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label>Daily Bet Limit ($)</label>
                                    <input type="number" name="daily_bet_limit" step="0.01" 
                                           value="<?php echo $settings['daily_bet_limit'] ?? '5000.00'; ?>" 
                                           class="form-control" required>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label>Default Reward Multiplier</label>
                                    <input type="number" name="default_reward_multiplier" step="0.01" 
                                           value="<?php echo $settings['default_reward_multiplier'] ?? '1.5'; ?>" 
                                           class="form-control" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Site Name</label>
                            <input type="text" name="site_name" 
                                   value="<?php echo $settings['site_name'] ?? 'SalesBets'; ?>" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Site Email</label>
                            <input type="email" name="site_email" 
                                   value="<?php echo $settings['site_email'] ?? 'admin@salesbets.com'; ?>" 
                                   class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Maintenance Mode</label>
                            <select name="maintenance_mode" class="form-control">
                                <option value="0" <?php echo ($settings['maintenance_mode'] ?? '0') == '0' ? 'selected' : ''; ?>>Off</option>
                                <option value="1" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'selected' : ''; ?>>On</option>
                            </select>
                        </div>
                        
                        <button type="submit" name="submit" class="btn btn-primary">Save Settings</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
