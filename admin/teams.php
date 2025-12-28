<?php
require_once '../config/config.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$conn = getDBConnection();
$success = '';
$error = '';

// Handle team actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $crypto_symbol = sanitize($_POST['crypto_symbol']);
                $crypto_price = floatval($_POST['crypto_price']);
                $about_description = sanitize($_POST['about_description'] ?? '');
                $about_video_type = sanitize($_POST['about_video_type'] ?? 'embed');
                
                // Handle video fields based on type
                $about_video_url = '';
                $about_video_embed_code = '';
                
                if ($about_video_type === 'embed') {
                    $about_video_embed_code = trim($_POST['about_video_embed_code'] ?? '');
                } else {
                    // YouTube or Vimeo - get the URL and trim whitespace
                    $about_video_url = trim($_POST['about_video_url'] ?? '');
                    // Make sure it's not empty
                    if (empty($about_video_url)) {
                        $error = 'Please enter a valid ' . strtoupper($about_video_type) . ' URL';
                        break;
                    }
                }
                
                // Handle logo upload
                $logo_url = '';
                if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
                    $target_dir = "../uploads/";
                    $file_extension = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'team_' . time() . '.' . $file_extension;
                    $target_file = $target_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {
                        $logo_url = 'uploads/' . $new_filename;
                    }
                }
                
                $stmt = $conn->prepare("INSERT INTO teams (name, description, crypto_symbol, crypto_price, logo_url, about_video_type, about_video_url, about_video_embed_code, about_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssdsssss", $name, $description, $crypto_symbol, $crypto_price, $logo_url, $about_video_type, $about_video_url, $about_video_embed_code, $about_description);
                
                if ($stmt->execute()) {
                    $success = 'Team added successfully';
                } else {
                    $error = 'Failed to add team: ' . $stmt->error;
                }
                $stmt->close();
                break;
                
            case 'edit':
                $id = intval($_POST['team_id']);
                $name = sanitize($_POST['name']);
                $description = sanitize($_POST['description']);
                $crypto_symbol = sanitize($_POST['crypto_symbol']);
                $crypto_price = floatval($_POST['crypto_price']);
                $about_description = sanitize($_POST['about_description'] ?? '');
                $about_video_type = sanitize($_POST['about_video_type'] ?? 'embed');
                
                // Handle video fields based on type
                $about_video_url = '';
                $about_video_embed_code = '';
                
                if ($about_video_type === 'embed') {
                    $about_video_embed_code = trim($_POST['about_video_embed_code'] ?? '');
                } else {
                    // YouTube or Vimeo - get the URL and trim whitespace
                    $about_video_url = trim($_POST['about_video_url'] ?? '');
                }
                
                $stmt = $conn->prepare("UPDATE teams SET name = ?, description = ?, crypto_symbol = ?, crypto_price = ?, about_video_type = ?, about_video_url = ?, about_video_embed_code = ?, about_description = ? WHERE id = ?");
                $stmt->bind_param("sssdssssi", $name, $description, $crypto_symbol, $crypto_price, $about_video_type, $about_video_url, $about_video_embed_code, $about_description, $id);
                
                if ($stmt->execute()) {
                    $success = 'Team updated successfully';
                } else {
                    $error = 'Failed to update team: ' . $stmt->error;
                }
                $stmt->close();
                break;
                
            case 'delete':
                $id = intval($_POST['team_id']);
                $conn->query("DELETE FROM teams WHERE id = $id");
                $success = 'Team deleted successfully';
                break;
                
            case 'toggle_status':
                $id = intval($_POST['team_id']);
                $conn->query("UPDATE teams SET is_active = NOT is_active WHERE id = $id");
                $success = 'Team status updated';
                break;
        }
    }
}

// Get all teams
$teams = $conn->query("SELECT * FROM teams ORDER BY created_at DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teams - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .modal.active {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
        }
        
        .modal-content {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 30px;
            max-width: 700px;
            width: 100%;
            margin: 20px auto;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border-color);
        }
        
        .modal-close {
            background: none;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            color: var(--text-secondary);
            padding: 0;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-close:hover {
            color: var(--danger-color);
        }
        
        .video-type-fields {
            display: none;
            margin-top: 15px;
            padding: 15px;
            background: var(--bg-secondary);
            border-radius: 8px;
        }
        
        .video-type-fields.active {
            display: block;
        }
        
        .section-divider {
            margin: 30px 0;
            padding: 15px 0;
            border-top: 2px solid var(--border-color);
            border-bottom: 2px solid var(--border-color);
            background: var(--bg-secondary);
            text-align: center;
            font-weight: 600;
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>Manage Teams</h1>
                    <p>Create and manage business teams</p>
                </div>
                <div class="top-bar-right">
                    <button onclick="openAddModal()" class="btn btn-primary">+ Add Team</button>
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
                    <h3>All Teams</h3>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Crypto Symbol</th>
                                    <th>Crypto Price</th>
                                    <th>Performance</th>
                                    <th>About Video</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($team = $teams->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $team['id']; ?></td>
                                    <td><?php echo htmlspecialchars($team['name']); ?></td>
                                    <td><?php echo htmlspecialchars($team['crypto_symbol']); ?></td>
                                    <td><?php echo formatCurrency($team['crypto_price']); ?></td>
                                    <td><?php echo $team['performance_score']; ?>%</td>
                                    <td>
                                        <?php if (!empty($team['about_video_url']) || !empty($team['about_video_embed_code'])): ?>
                                            <span class="badge badge-success">✓ Added</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">No Video</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($team['is_active']): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button onclick='editTeam(<?php echo json_encode($team); ?>)' class="btn btn-sm btn-info">Edit</button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="team_id" value="<?php echo $team['id']; ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <button type="submit" class="btn btn-sm btn-warning">Toggle</button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="team_id" value="<?php echo $team['id']; ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Are you sure?')">Delete</button>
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
    
    <!-- Add/Edit Team Modal -->
    <div id="teamModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add Team</h3>
                <button class="modal-close" onclick="closeTeamModal()">×</button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="team_id" id="team_id">
                <input type="hidden" name="action" id="form_action" value="add">
                
                <h4 style="color: var(--primary-color); margin-bottom: 15px;">Basic Information</h4>
                
                <div class="form-group">
                    <label>Team Name *</label>
                    <input type="text" name="name" id="team_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="team_description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label>Crypto Symbol</label>
                            <input type="text" name="crypto_symbol" id="crypto_symbol" class="form-control" placeholder="BTC">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label>Crypto Price</label>
                            <input type="number" name="crypto_price" id="crypto_price" step="0.01" class="form-control" placeholder="0.00">
                        </div>
                    </div>
                </div>
                
                <div class="form-group" id="logo_upload_group">
                    <label>Team Logo</label>
                    <input type="file" name="logo" accept="image/*" class="form-control">
                </div>
                
                <div class="section-divider">
                    About Section (Video & Description)
                </div>
                
                <div class="form-group">
                    <label>About Description</label>
                    <textarea name="about_description" id="about_description" class="form-control" rows="4" 
                              placeholder="Detailed description about this team..."></textarea>
                    <small style="color: var(--text-secondary);">This will be shown on the team's about page</small>
                </div>
                
                <div class="form-group">
                    <label>Video Type</label>
                    <select name="about_video_type" id="about_video_type" class="form-control" onchange="showVideoFields()">
                        <option value="embed">HTML Embed Code</option>
                        <option value="youtube">YouTube URL</option>
                        <option value="vimeo">Vimeo URL</option>
                    </select>
                </div>
                
                <!-- Embed Code Fields -->
                <div id="embedFields" class="video-type-fields active">
                    <label>HTML Embed Code</label>
                    <textarea name="about_video_embed_code" id="about_video_embed_code" rows="5" class="form-control" 
                              placeholder="<iframe src='...'></iframe>"></textarea>
                    <small style="color: var(--text-secondary);">Paste the complete embed code from YouTube, Vimeo, or any video platform</small>
                </div>
                
                <!-- YouTube Fields -->
                <div id="youtubeFields" class="video-type-fields">
                    <label>YouTube Video URL</label>
                    <input type="url" name="about_video_url" id="youtube_url" class="form-control" 
                           placeholder="https://www.youtube.com/watch?v=...">
                    <small style="color: var(--text-secondary);">Full YouTube URL</small>
                </div>
                
                <!-- Vimeo Fields -->
                <div id="vimeoFields" class="video-type-fields">
                    <label>Vimeo Video URL</label>
                    <input type="url" name="about_video_url" id="vimeo_url" class="form-control" 
                           placeholder="https://vimeo.com/...">
                    <small style="color: var(--text-secondary);">Full Vimeo URL</small>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 20px;">Save Team</button>
            </form>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Add Team';
            document.getElementById('form_action').value = 'add';
            document.getElementById('team_id').value = '';
            document.getElementById('team_name').value = '';
            document.getElementById('team_description').value = '';
            document.getElementById('crypto_symbol').value = '';
            document.getElementById('crypto_price').value = '';
            document.getElementById('about_description').value = '';
            document.getElementById('about_video_type').value = 'embed';
            document.getElementById('about_video_embed_code').value = '';
            document.getElementById('youtube_url').value = '';
            document.getElementById('vimeo_url').value = '';
            document.getElementById('logo_upload_group').style.display = 'block';
            showVideoFields();
            document.getElementById('teamModal').classList.add('active');
        }
        
        function editTeam(team) {
            document.getElementById('modalTitle').textContent = 'Edit Team';
            document.getElementById('form_action').value = 'edit';
            document.getElementById('team_id').value = team.id;
            document.getElementById('team_name').value = team.name;
            document.getElementById('team_description').value = team.description || '';
            document.getElementById('crypto_symbol').value = team.crypto_symbol || '';
            document.getElementById('crypto_price').value = team.crypto_price || '';
            document.getElementById('about_description').value = team.about_description || '';
            document.getElementById('about_video_type').value = team.about_video_type || 'embed';
            
            // First, show the correct fields
            showVideoFields();
            
            // Then set the values for the active field
            if (team.about_video_type === 'embed') {
                document.getElementById('about_video_embed_code').value = team.about_video_embed_code || '';
            } else if (team.about_video_type === 'youtube') {
                document.getElementById('youtube_url').value = team.about_video_url || '';
            } else if (team.about_video_type === 'vimeo') {
                document.getElementById('vimeo_url').value = team.about_video_url || '';
            }
            
            document.getElementById('logo_upload_group').style.display = 'none';
            document.getElementById('teamModal').classList.add('active');
        }
        
        function closeTeamModal() {
            document.getElementById('teamModal').classList.remove('active');
        }
        
        function showVideoFields() {
            const videoType = document.getElementById('about_video_type').value;
            const allFields = document.querySelectorAll('.video-type-fields');
            
            // Remove active class and disable all inputs in hidden fields
            allFields.forEach(field => {
                field.classList.remove('active');
                const inputs = field.querySelectorAll('input, textarea');
                inputs.forEach(input => {
                    input.disabled = true;
                    input.value = ''; // Clear value when hiding
                });
            });
            
            // Show and enable the selected field
            if (videoType === 'embed') {
                const embedField = document.getElementById('embedFields');
                embedField.classList.add('active');
                embedField.querySelectorAll('input, textarea').forEach(input => input.disabled = false);
            } else if (videoType === 'youtube') {
                const youtubeField = document.getElementById('youtubeFields');
                youtubeField.classList.add('active');
                youtubeField.querySelectorAll('input, textarea').forEach(input => input.disabled = false);
            } else if (videoType === 'vimeo') {
                const vimeoField = document.getElementById('vimeoFields');
                vimeoField.classList.add('active');
                vimeoField.querySelectorAll('input, textarea').forEach(input => input.disabled = false);
            }
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('teamModal');
            if (event.target == modal) {
                closeTeamModal();
            }
        }
    </script>
</body>
</html>
