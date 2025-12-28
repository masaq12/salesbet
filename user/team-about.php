<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$conn = getDBConnection();

// Get team ID from query parameter
$teamId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($teamId > 0) {
    // Fetch team details
    $stmt = $conn->prepare("SELECT * FROM teams WHERE id = ?");
    $stmt->bind_param("i", $teamId);
    $stmt->execute();
    $result = $stmt->get_result();
    $team = $result->fetch_assoc();
    
    if (!$team) {
        header('Location: teams.php');
        exit;
    }
} else {
    header('Location: teams.php');
    exit;
}

// Get follower count
$followerStmt = $conn->query("SELECT COUNT(*) as count FROM team_followers WHERE team_id = $teamId");
$followerCount = $followerStmt->fetch_assoc()['count'];

// Check if current user is following
$userId = $_SESSION['user_id'];
$isFollowingStmt = $conn->prepare("SELECT id FROM team_followers WHERE user_id = ? AND team_id = ?");
$isFollowingStmt->bind_param("ii", $userId, $teamId);
$isFollowingStmt->execute();
$isFollowing = $isFollowingStmt->get_result()->num_rows > 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About <?php echo htmlspecialchars($team['name']); ?> - SalesBets</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .about-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            padding: 40px;
            border-radius: 16px;
            color: white;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .about-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        }
        
        .about-header-content {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 30px;
        }
        
        .team-logo-large {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            font-weight: bold;
            color: var(--primary-color);
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .team-logo-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .team-info {
            flex: 1;
        }
        
        .team-info h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .team-stats {
            display: flex;
            gap: 30px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            display: block;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            max-width: 100%;
            background: #000;
            border-radius: 12px;
            margin: 25px 0;
        }
        
        .video-container iframe,
        .video-container video {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        
        .no-video-message {
            text-align: center;
            padding: 60px 20px;
            background: var(--bg-secondary);
            border-radius: 12px;
            color: var(--text-secondary);
        }
        
        .no-video-message svg {
            width: 80px;
            height: 80px;
            opacity: 0.5;
            margin-bottom: 20px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .about-header-content {
                flex-direction: column;
                text-align: center;
            }
            
            .team-info h1 {
                font-size: 2rem;
            }
            
            .team-stats {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-wrapper">
        <?php include 'sidebar.php'; ?>
        
        <div class="main-content">
            <div class="top-bar">
                <div class="top-bar-left">
                    <h1>About <?php echo htmlspecialchars($team['name']); ?></h1>
                    <p>Team information and introduction video</p>
                </div>
                <div class="top-bar-right">
                    <a href="team-profile.php?id=<?php echo $team['id']; ?>" class="btn btn-secondary">
                        ← Back to Profile
                    </a>
                </div>
            </div>
            
            <!-- Team Header -->
            <div class="about-header">
                <div class="about-header-content">
                    <div class="team-logo-large">
                        <?php if (!empty($team['logo_url'])): ?>
                            <img src="../<?php echo htmlspecialchars($team['logo_url']); ?>" alt="<?php echo htmlspecialchars($team['name']); ?>">
                        <?php else: ?>
                            <?php echo strtoupper(substr($team['name'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="team-info">
                        <h1><?php echo htmlspecialchars($team['name']); ?></h1>
                        <p style="font-size: 1.1rem; opacity: 0.95; margin-bottom: 0;">
                            <?php echo htmlspecialchars($team['description']); ?>
                        </p>
                        
                        <div class="team-stats">
                            <div class="stat-item">
                                <span class="stat-value"><?php echo number_format($team['performance_score'], 2); ?>%</span>
                                <span class="stat-label">Performance</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $team['total_wins']; ?>/<?php echo $team['total_matches']; ?></span>
                                <span class="stat-label">Win/Total</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?php echo $followerCount; ?></span>
                                <span class="stat-label">Followers</span>
                            </div>
                            <?php if (!empty($team['crypto_symbol'])): ?>
                            <div class="stat-item">
                                <span class="stat-value">$<?php echo number_format($team['crypto_price'], 2); ?></span>
                                <span class="stat-label"><?php echo htmlspecialchars($team['crypto_symbol']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- About Video Section -->
            <div class="card">
                <div class="card-header">
                    <h3>📺 Team Introduction Video</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($team['about_video_url']) || !empty($team['about_video_embed_code'])): ?>
                        
                        <?php if ($team['about_video_type'] === 'embed' && !empty($team['about_video_embed_code'])): ?>
                            <div class="video-container">
                                <?php echo $team['about_video_embed_code']; ?>
                            </div>
                            
                        <?php elseif ($team['about_video_type'] === 'youtube' && !empty($team['about_video_url'])): ?>
                            <?php
                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $team['about_video_url'], $matches);
                            $videoId = $matches[1] ?? '';
                            ?>
                            <?php if ($videoId): ?>
                                <div class="video-container">
                                    <iframe src="https://www.youtube.com/embed/<?php echo $videoId; ?>" 
                                            allowfullscreen 
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture">
                                    </iframe>
                                </div>
                            <?php endif; ?>
                            
                        <?php elseif ($team['about_video_type'] === 'vimeo' && !empty($team['about_video_url'])): ?>
                            <?php
                            preg_match('/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/([^\/]*)\/videos\/|album\/(\d+)\/video\/|)(\d+)(?:$|\/|\?)/', $team['about_video_url'], $matches);
                            $videoId = $matches[3] ?? '';
                            ?>
                            <?php if ($videoId): ?>
                                <div class="video-container">
                                    <iframe src="https://player.vimeo.com/video/<?php echo $videoId; ?>" 
                                            allowfullscreen 
                                            allow="autoplay; fullscreen; picture-in-picture">
                                    </iframe>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="no-video-message">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <h3>No Video Available</h3>
                            <p>This team hasn't added an introduction video yet.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- About Description -->
            <div class="card">
                <div class="card-header">
                    <h3>📝 About This Team</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($team['about_description'])): ?>
                        <div style="line-height: 1.8; color: var(--text-color);">
                            <?php echo nl2br(htmlspecialchars($team['about_description'])); ?>
                        </div>
                    <?php else: ?>
                        <p style="color: var(--text-secondary);">
                            <?php echo htmlspecialchars($team['description']); ?>
                        </p>
                    <?php endif; ?>
                    
                    <div class="action-buttons">
                        <a href="team-profile.php?id=<?php echo $team['id']; ?>" class="btn btn-secondary">
                            ← Back to Profile
                        </a>
                        <a href="bet.php?team_id=<?php echo $team['id']; ?>" class="btn btn-success">
                            💰 Place Bet on <?php echo htmlspecialchars($team['name']); ?>
                        </a>
                        <?php if (!$isFollowing): ?>
                        <button onclick="followTeam(<?php echo $team['id']; ?>)" class="btn btn-primary">
                            + Follow Team
                        </button>
                        <?php else: ?>
                        <button class="btn btn-primary" disabled>
                            ✓ Following
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function followTeam(teamId) {
            fetch('ajax/toggle-follow.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'team_id=' + teamId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Team followed successfully!');
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>
