<?php
require_once '../config/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();

$filter = isset($_GET['type']) ? $_GET['type'] : 'all';
$where = $filter != 'all' ? "WHERE type = '$filter'" : '';
$transactions = $conn->query("SELECT t.*, u.username FROM transactions t JOIN users u ON t.user_id = u.id $where ORDER BY t.created_at DESC LIMIT 100");
$conn->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Transactions - SalesBets</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar"><div class="top-bar-left"><h1>Transactions</h1><p>View all transactions</p></div></div>
            <div class="card">
                <div class="card-header">
                    <h3>Transaction History</h3>
                    <div style="display:flex;gap:10px;">
                        <a href="?" class="btn btn-sm <?php echo $filter=='all'?'btn-primary':'btn-outline'; ?>">All</a>
                        <a href="?type=deposit" class="btn btn-sm <?php echo $filter=='deposit'?'btn-primary':'btn-outline'; ?>">Deposits</a>
                        <a href="?type=withdrawal" class="btn btn-sm <?php echo $filter=='withdrawal'?'btn-primary':'btn-outline'; ?>">Withdrawals</a>
                    </div>
                </div>
                <div class="card-body">
                    <table>
                        <thead><tr><th>ID</th><th>User</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php while ($t = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $t['id']; ?></td>
                                <td><?php echo htmlspecialchars($t['username']); ?></td>
                                <td><?php echo ucfirst(str_replace('_', ' ', $t['type'])); ?></td>
                                <td><?php echo formatCurrency($t['amount']); ?></td>
                                <td><span class="badge badge-<?php echo $t['status']=='completed'?'success':($t['status']=='pending'?'warning':'danger'); ?>"><?php echo ucfirst($t['status']); ?></span></td>
                                <td><?php echo date('M d, Y H:i', strtotime($t['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
