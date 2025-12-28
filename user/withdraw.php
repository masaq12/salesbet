<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();
$userId = $_SESSION['user_id'];
$balance = getUserBalance($userId);
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    
    if ($amount < 20) {
        $error = 'Minimum withdrawal is $20';
    } elseif ($amount > $balance) {
        $error = 'Insufficient balance';
    } else {
        $conn->query("UPDATE users SET balance = balance - $amount WHERE id = $userId");
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, status) VALUES (?, 'withdrawal', ?, 'pending')");
        $stmt->bind_param("id", $userId, $amount);
        if ($stmt->execute()) {
            $success = 'Withdrawal request submitted. Processing within 24-48 hours.';
            $balance = getUserBalance($userId);
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Withdraw - SalesBets</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar"><div class="top-bar-left"><h1>Withdraw Funds</h1><p>Available: <?php echo formatCurrency($balance); ?></p></div></div>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <div class="card">
                <div class="card-header"><h3>Withdrawal Request</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Withdrawal Amount ($)</label>
                            <input type="number" name="amount" step="0.01" min="20" max="<?php echo $balance; ?>" class="form-control" required>
                            <div style="font-size:12px;color:var(--text-secondary);margin-top:5px;">Min: $20 | Available: <?php echo formatCurrency($balance); ?></div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Request Withdrawal</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
