<?php
require_once '../config/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $userId = intval($_POST['user_id']);
        
        switch ($_POST['action']) {
            case 'ban':
                $conn->query("UPDATE users SET is_banned = 1 WHERE id = $userId");
                $success = 'User banned successfully';
                break;
            case 'unban':
                $conn->query("UPDATE users SET is_banned = 0 WHERE id = $userId");
                $success = 'User unbanned successfully';
                break;
            case 'adjust_balance':
                $newBalance = floatval($_POST['new_balance']);
                $conn->query("UPDATE users SET balance = $newBalance WHERE id = $userId");
                $success = 'Balance adjusted successfully';
                break;
        }
    }
}

// Get all users
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$where = $search ? "AND (username LIKE '%$search%' OR email LIKE '%$search%')" : '';
$users = $conn->query("SELECT * FROM users WHERE is_admin = 0 $where ORDER BY created_at DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Manage Users</h1>
                    <p>View and manage all registered users</p>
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
                    <h3>All Users</h3>
                    <form method="GET" style="display: flex; gap: 10px;">
                        <input type="text" name="search" placeholder="Search users..." value="<?php echo $search; ?>" 
                               style="padding: 8px 12px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--dark-bg); color: var(--text-primary);">
                        <button type="submit" class="btn btn-sm btn-primary">Search</button>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Balance</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo formatCurrency($user['balance']); ?></td>
                                    <td>
                                        <?php if ($user['is_banned']): ?>
                                            <span class="badge badge-danger">Banned</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button onclick="adjustBalance(<?php echo $user['id']; ?>, <?php echo $user['balance']; ?>)" 
                                                class="btn btn-sm btn-info">Adjust Balance</button>
                                        <?php if ($user['is_banned']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="unban">
                                                <button type="submit" class="btn btn-sm btn-success">Unban</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="action" value="ban">
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('Are you sure you want to ban this user?')">Ban</button>
                                            </form>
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
    
    <!-- Adjust Balance Modal -->
    <div id="balanceModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Adjust User Balance</h3>
                <button class="modal-close" onclick="closeBalanceModal()">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="user_id" id="balance_user_id">
                <input type="hidden" name="action" value="adjust_balance">
                
                <div class="form-group">
                    <label>New Balance</label>
                    <input type="number" name="new_balance" id="balance_amount" step="0.01" class="form-control" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">Update Balance</button>
            </form>
        </div>
    </div>
    
    <script>
        function adjustBalance(userId, currentBalance) {
            document.getElementById('balance_user_id').value = userId;
            document.getElementById('balance_amount').value = currentBalance;
            document.getElementById('balanceModal').classList.add('active');
        }
        
        function closeBalanceModal() {
            document.getElementById('balanceModal').classList.remove('active');
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('balanceModal');
            if (event.target == modal) {
                closeBalanceModal();
            }
        }
    </script>
</body>
</html>
