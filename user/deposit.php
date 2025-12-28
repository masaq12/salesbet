<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();
$userId = $_SESSION['user_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = floatval($_POST['amount']);
    $method = sanitize($_POST['method']);
    
    if ($amount < 10) {
        $error = 'Minimum deposit is $10';
    } else {
        // In production, integrate with payment gateway
        // For demo, we'll simulate a pending deposit
        $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, payment_method, status) VALUES (?, 'deposit', ?, ?, 'pending')");
        $stmt->bind_param("ids", $userId, $amount, $method);
        if ($stmt->execute()) {
            $success = 'Deposit request submitted. Pending admin approval.';
        }
        $stmt->close();
    }
}

$methods = $conn->query("SELECT * FROM deposit_methods WHERE is_active = 1");
$conn->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Deposit - SalesBets</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar"><div class="top-bar-left"><h1>Deposit Funds</h1><p>Add balance to your account</p></div></div>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <div class="card">
                <div class="card-header"><h3>Deposit Options</h3></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="form-group">
                            <label>Deposit Amount ($)</label>
                            <input type="number" name="amount" step="0.01" min="10" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="method" class="form-control" required>
                                <option value="">Select Method</option>
                                <?php while ($m = $methods->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($m['name']); ?>"><?php echo htmlspecialchars($m['name']); ?> (<?php echo formatCurrency($m['min_amount']); ?> - <?php echo formatCurrency($m['max_amount']); ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Submit Deposit Request</button>
                    </form>
                    <div style="margin-top:20px;padding:15px;background:var(--dark-bg);border-radius:8px;">
                        <p style="margin:0;color:var(--text-secondary);font-size:13px;">
                            <strong>Note:</strong> For demo purposes, deposit requests are pending admin approval. 
                            In production, this would integrate with payment gateways like Stripe, PayPal, or crypto processors.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
