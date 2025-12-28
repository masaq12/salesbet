<?php
require_once '../../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (!isset($_POST['team_id'])) {
    echo json_encode(['success' => false, 'message' => 'Team ID required']);
    exit;
}

$userId = $_SESSION['user_id'];
$teamId = intval($_POST['team_id']);

$conn = getDBConnection();

// Check if already following
$stmt = $conn->prepare("SELECT id FROM team_followers WHERE user_id = ? AND team_id = ?");
$stmt->bind_param("ii", $userId, $teamId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Unfollow
    $stmt = $conn->prepare("DELETE FROM team_followers WHERE user_id = ? AND team_id = ?");
    $stmt->bind_param("ii", $userId, $teamId);
    $stmt->execute();
    $following = false;
} else {
    // Follow
    $stmt = $conn->prepare("INSERT INTO team_followers (user_id, team_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $userId, $teamId);
    $stmt->execute();
    $following = true;
    
    // Create notification
    $team = $conn->query("SELECT name FROM teams WHERE id = $teamId")->fetch_assoc();
    createNotification($userId, 'Team Followed', "You are now following {$team['name']}", 'info');
}

$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'following' => $following]);
?>
