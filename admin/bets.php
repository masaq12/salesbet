<?php
require_once '../config/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle bet resolution
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $betId = intval($_POST['bet_id']);
    $action = $_POST['action'];
    
    $bet = $conn->query("SELECT * FROM bets WHERE id = $betId")->fetch_assoc();
    
    if ($bet) {
        if ($action == 'win') {
            // Mark as won and credit user
            $conn->query("UPDATE bets SET status = 'won' WHERE id = $betId");
            $conn->query("UPDATE users SET balance = balance + {$bet['potential_reward']} WHERE id = {$bet['user_id']}");
            $conn->query("INSERT INTO transactions (user_id, type, amount, status) VALUES ({$bet['user_id']}, 'bet_won', {$bet['potential_reward']}, 'completed')");
            
            createNotification($bet['user_id'], 'Bet Won! 🎉', 'Congratulations! Your bet has won. ' . formatCurrency($bet['potential_reward']) . ' has been credited to your account.', 'success');
            $success = 'Bet marked as won and user credited';
            
        } elseif ($action == 'lose') {
            // Mark as lost (no-loss system)
            $conn->query("UPDATE bets SET status = 'lost' WHERE id = $betId");
            createNotification($bet['user_id'], 'Bet Result', 'Your bet did not win this time. Remember, you never lose your stake!', 'info');
            $success = 'Bet marked as lost';
            
        } elseif ($action == 'refund') {
            // Refund the bet
            $conn->query("UPDATE bets SET status = 'refunded' WHERE id = $betId");
            $conn->query("UPDATE users SET balance = balance + {$bet['amount']} WHERE id = {$bet['user_id']}");
            $conn->query("INSERT INTO transactions (user_id, type, amount, status) VALUES ({$bet['user_id']}, 'bet_refunded', {$bet['amount']}, 'completed')");
            
            createNotification($bet['user_id'], 'Bet Refunded', 'Your bet has been refunded. ' . formatCurrency($bet['amount']) . ' has been returned to your account.', 'info');
            $success = 'Bet refunded successfully';
        }
    }
}

// Get all bets
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where = $filter != 'all' ? "WHERE b.status = '$filter'" : '';

$bets = $conn->query("
    SELECT b.*, u.username, t.name as team_name 
    FROM bets b 
    JOIN users u ON b.user_id = u.id 
    JOIN teams t ON b.team_id = t.id 
    $where
    ORDER BY b.created_at DESC
");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bets - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Manage Bets</h1>
                    <p>View and resolve user bets</p>
                </div>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>All Bets</h3>
                    <div style="display: flex; gap: 10px;">
                        <a href="?filter=all" class="btn btn-sm <?php echo $filter == 'all' ? 'btn-primary' : 'btn-outline'; ?>">All</a>
                        <a href="?filter=pending" class="btn btn-sm <?php echo $filter == 'pending' ? 'btn-warning' : 'btn-outline'; ?>">Pending</a>
                        <a href="?filter=won" class="btn btn-sm <?php echo $filter == 'won' ? 'btn-success' : 'btn-outline'; ?>">Won</a>
                        <a href="?filter=lost" class="btn btn-sm <?php echo $filter == 'lost' ? 'btn-danger' : 'btn-outline'; ?>">Lost</a>
                        <a href="?filter=refunded" class="btn btn-sm <?php echo $filter == 'refunded' ? 'btn-info' : 'btn-outline'; ?>">Refunded</a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Team</th>
                                    <th>Amount</th>
                                    <th>Potential Reward</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($bet = $bets->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $bet['id']; ?></td>
                                    <td><?php echo htmlspecialchars($bet['username']); ?></td>
                                    <td><?php echo htmlspecialchars($bet['team_name']); ?></td>
                                    <td><?php echo formatCurrency($bet['amount']); ?></td>
                                    <td><?php echo formatCurrency($bet['potential_reward']); ?></td>
                                    <td>
                                        <?php
                                        $statusClass = '';
                                        switch($bet['status']) {
                                            case 'won': $statusClass = 'badge-success'; break;
                                            case 'lost': $statusClass = 'badge-danger'; break;
                                            case 'pending': $statusClass = 'badge-warning'; break;
                                            case 'refunded': $statusClass = 'badge-info'; break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>">
                                            <?php echo ucfirst($bet['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y H:i', strtotime($bet['created_at'])); ?></td>
                                    <td>
                                        <?php if ($bet['status'] == 'pending'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="bet_id" value="<?php echo $bet['id']; ?>">
                                                <input type="hidden" name="action" value="win">
                                                <button type="submit" class="btn btn-sm btn-success">Mark Won</button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="bet_id" value="<?php echo $bet['id']; ?>">
                                                <input type="hidden" name="action" value="lose">
                                                <button type="submit" class="btn btn-sm btn-danger">Mark Lost</button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="bet_id" value="<?php echo $bet['id']; ?>">
                                                <input type="hidden" name="action" value="refund">
                                                <button type="submit" class="btn btn-sm btn-info">Refund</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: var(--text-secondary);">Completed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
