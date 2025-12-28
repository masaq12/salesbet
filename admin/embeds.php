<?php
require_once '../config/config.php';
if (!isLoggedIn() || !isAdmin()) redirect(SITE_URL . '/login.php');
$conn = getDBConnection();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $label = sanitize($_POST['label']);
        $embed = $_POST['embed_html'];
        
        if ($_POST['action'] == 'add') {
            $stmt = $conn->prepare("INSERT INTO embeds (label, embed_html) VALUES (?, ?)");
            $stmt->bind_param("ss", $label, $embed);
            $success = $stmt->execute() ? 'Embed added' : 'Failed';
            $stmt->close();
        }
    }
}

$embeds = $conn->query("SELECT * FROM embeds ORDER BY created_at DESC");
$conn->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Stream Embeds - SalesBets</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left"><h1>Stream Embeds</h1><p>Manage live stream codes</p></div>
                <div class="top-bar-right"><button onclick="openModal()" class="btn btn-primary">+ Add Embed</button></div>
            </div>
            <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <div class="card">
                <div class="card-body">
                    <table>
                        <thead><tr><th>Label</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php while ($e = $embeds->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($e['label']); ?></td>
                                <td><span class="badge <?php echo $e['is_active'] ? 'badge-success' : 'badge-danger'; ?>"><?php echo $e['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                <td><button class="btn btn-sm btn-info" onclick="viewEmbed('<?php echo htmlspecialchars($e['embed_html']); ?>')">View</button></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div id="embedModal" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>Add Embed Code</h3><button class="modal-close" onclick="closeModal()">×</button></div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group"><label>Label</label><input type="text" name="label" class="form-control" required></div>
                <div class="form-group"><label>Embed HTML/iframe</label><textarea name="embed_html" class="form-control" rows="5" placeholder="<iframe src='...'></iframe>" required></textarea></div>
                <button type="submit" class="btn btn-primary btn-block">Add Embed</button>
            </form>
        </div>
    </div>
    <script>
        function openModal() { document.getElementById('embedModal').classList.add('active'); }
        function closeModal() { document.getElementById('embedModal').classList.remove('active'); }
        function viewEmbed(html) { alert('Embed Code:\n\n' + html); }
    </script>
</body>
</html>
