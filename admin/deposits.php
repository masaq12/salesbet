<?php
require_once '../config/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize($_POST['name']);
                $type = sanitize($_POST['type']);
                $instructions = sanitize($_POST['instructions']);
                $min = floatval($_POST['min_amount']);
                $max = floatval($_POST['max_amount']);
                
                $stmt = $conn->prepare("INSERT INTO deposit_methods (name, type, instructions, min_amount, max_amount) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdd", $name, $type, $instructions, $min, $max);
                $success = $stmt->execute() ? 'Deposit method added' : 'Failed to add';
                $stmt->close();
                break;
            case 'toggle':
                $id = intval($_POST['method_id']);
                $conn->query("UPDATE deposit_methods SET is_active = NOT is_active WHERE id = $id");
                $success = 'Status updated';
                break;
            case 'delete':
                $id = intval($_POST['method_id']);
                $conn->query("DELETE FROM deposit_methods WHERE id = $id");
                $success = 'Method deleted';
                break;
        }
    }
}

$methods = $conn->query("SELECT * FROM deposit_methods ORDER BY created_at DESC");
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Methods - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Deposit Methods</h1>
                    <p>Manage deposit options</p>
                </div>
                <div class="top-bar-right">
                    <button onclick="openAddModal()" class="btn btn-primary">+ Add Method</button>
                </div>
            </div>
            
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            
            <div class="card">
                <div class="card-header"><h3>All Methods</h3></div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr><th>Name</th><th>Type</th><th>Min/Max</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody>
                                <?php while ($m = $methods->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['name']); ?></td>
                                    <td><?php echo htmlspecialchars($m['type']); ?></td>
                                    <td><?php echo formatCurrency($m['min_amount']) . ' - ' . formatCurrency($m['max_amount']); ?></td>
                                    <td><span class="badge <?php echo $m['is_active'] ? 'badge-success' : 'badge-danger'; ?>"><?php echo $m['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                    <td>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="method_id" value="<?php echo $m['id']; ?>">
                                            <input type="hidden" name="action" value="toggle">
                                            <button type="submit" class="btn btn-sm btn-warning">Toggle</button>
                                        </form>
                                        <form method="POST" style="display:inline">
                                            <input type="hidden" name="method_id" value="<?php echo $m['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
                                        </form>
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
    
    <div id="methodModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Deposit Method</h3>
                <button class="modal-close" onclick="closeModal()">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group">
                    <label>Method Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" class="form-control" required>
                        <option value="crypto">Cryptocurrency</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="card">Credit/Debit Card</option>
                        <option value="paypal">PayPal</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Instructions</label>
                    <textarea name="instructions" class="form-control" rows="3"></textarea>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label>Min Amount</label>
                            <input type="number" name="min_amount" step="0.01" value="10" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label>Max Amount</label>
                            <input type="number" name="max_amount" step="0.01" value="10000" class="form-control" required>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Add Method</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() { document.getElementById('methodModal').classList.add('active'); }
        function closeModal() { document.getElementById('methodModal').classList.remove('active'); }
        window.onclick = e => { if (e.target == document.getElementById('methodModal')) closeModal(); }
    </script>
</body>
</html>
