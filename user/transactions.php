<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');

$userId = $_SESSION['user_id'];
$conn = getDBConnection();

// Get filter
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'all';
$whereClause = $filter != 'all' ? "AND type = '$filter'" : '';

// Get transactions
$transactions = $conn->query("
    SELECT * FROM transactions 
    WHERE user_id = $userId $whereClause 
    ORDER BY created_at DESC 
    LIMIT 50
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transactions - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>📜 Transaction History</h1>
                    <p>View all your financial activities</p>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <h3>All Transactions</h3>
                    <div style="display: flex; gap: 10px;">
                        <a href="?filter=all" class="btn btn-sm <?php echo $filter == 'all' ? 'btn-primary' : 'btn-outline'; ?>">All</a>
                        <a href="?filter=deposit" class="btn btn-sm <?php echo $filter == 'deposit' ? 'btn-primary' : 'btn-outline'; ?>">Deposits</a>
                        <a href="?filter=withdrawal" class="btn btn-sm <?php echo $filter == 'withdrawal' ? 'btn-primary' : 'btn-outline'; ?>">Withdrawals</a>
                        <a href="?filter=bet_placed" class="btn btn-sm <?php echo $filter == 'bet_placed' ? 'btn-primary' : 'btn-outline'; ?>">Bets</a>
                        <a href="?filter=bet_won" class="btn btn-sm <?php echo $filter == 'bet_won' ? 'btn-primary' : 'btn-outline'; ?>">Wins</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment Method</th>
                                    <th>Reference</th>
                                    <th>Notes</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($transactions->num_rows > 0): ?>
                                    <?php while ($tx = $transactions->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $tx['type'] == 'deposit' ? 'success' : 
                                                    ($tx['type'] == 'withdrawal' ? 'warning' : 'info'); 
                                            ?>">
                                                <?php 
                                                    $types = [
                                                        'deposit' => '💳 Deposit',
                                                        'withdrawal' => '💰 Withdrawal',
                                                        'bet_placed' => '🎯 Bet Placed',
                                                        'bet_won' => '🏆 Bet Won',
                                                        'bet_refunded' => '↩️ Refund',
                                                        'admin_adjustment' => '⚙️ Admin Adjustment'
                                                    ];
                                                    echo $types[$tx['type']] ?? ucfirst(str_replace('_', ' ', $tx['type']));
                                                ?>
                                            </span>
                                        </td>
                                        <td style="font-weight: 600; color: <?php echo in_array($tx['type'], ['deposit', 'bet_won', 'bet_refunded']) ? 'var(--success-color)' : 'var(--danger-color)'; ?>">
                                            <?php echo in_array($tx['type'], ['deposit', 'bet_won', 'bet_refunded']) ? '+' : '-'; ?>
                                            <?php echo formatCurrency(abs($tx['amount'])); ?>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php 
                                                echo $tx['status'] == 'completed' ? 'success' : 
                                                    ($tx['status'] == 'pending' ? 'warning' : 'danger'); 
                                            ?>">
                                                <?php echo ucfirst($tx['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $tx['payment_method'] ? htmlspecialchars($tx['payment_method']) : '-'; ?></td>
                                        <td><code style="font-size: 11px;"><?php echo $tx['transaction_ref'] ? htmlspecialchars($tx['transaction_ref']) : '-'; ?></code></td>
                                        <td><?php echo $tx['notes'] ? htmlspecialchars(substr($tx['notes'], 0, 50)) : '-'; ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($tx['created_at'])); ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: var(--text-secondary);">
                                            No transactions found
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
