<?php
require_once '../config/config.php';
if (!isLoggedIn()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();
$userId = $_SESSION['user_id'];

$filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$where = $filter != 'all' ? "AND b.status = '$filter'" : '';
$bets = $conn->query("SELECT b.*, t.name as team_name FROM bets b JOIN teams t ON b.team_id = t.id WHERE b.user_id = $userId $where ORDER BY b.created_at DESC");
$conn->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>My Bets - SalesBets</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar"><div class="top-bar-left"><h1>My Bets</h1><p>Track all your predictions</p></div></div>
            <div class="card">
                <div class="card-header">
                    <h3>Bet History</h3>
                    <div style="display:flex;gap:10px;">
                        <a href="?" class="btn btn-sm <?php echo $filter=='all'?'btn-primary':'btn-outline'; ?>">All</a>
                        <a href="?status=pending" class="btn btn-sm <?php echo $filter=='pending'?'btn-warning':'btn-outline'; ?>">Pending</a>
                        <a href="?status=won" class="btn btn-sm <?php echo $filter=='won'?'btn-success':'btn-outline'; ?>">Won</a>
                        <a href="?status=lost" class="btn btn-sm <?php echo $filter=='lost'?'btn-danger':'btn-outline'; ?>">Lost</a>
                    </div>
                </div>
                <div class="card-body">
                    <table>
                        <thead><tr><th>Team</th><th>Amount</th><th>Potential Reward</th><th>Status</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php if ($bets->num_rows > 0): while ($bet = $bets->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($bet['team_name']); ?></td>
                                <td><?php echo formatCurrency($bet['amount']); ?></td>
                                <td><?php echo formatCurrency($bet['potential_reward']); ?></td>
                                <td><span class="badge badge-<?php echo $bet['status']=='won'?'success':($bet['status']=='pending'?'warning':'danger'); ?>"><?php echo ucfirst($bet['status']); ?></span></td>
                                <td><?php echo date('M d, Y H:i', strtotime($bet['created_at'])); ?></td>
                                
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="6" class="text-center" style="padding:40px;color:var(--text-secondary)">No bets yet. <a href="teams.php">Start betting now!</a></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
