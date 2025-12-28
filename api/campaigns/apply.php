<?php
/**
 * Apply to Campaign API (For Influencers)
 * POST /api/campaigns/apply.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Check authentication
requireAuth();
requireRole(['influencer', 'admin']);

$influencerId = getCurrentUserId();

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (empty($input['campaign_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Campaign ID is required']);
    exit;
}

$campaignId = intval($input['campaign_id']);
$applicationMessage = isset($input['message']) ? sanitize($input['message']) : '';

// Database connection
$conn = getDBConnection();

// Get campaign details
$stmt = $conn->prepare("SELECT * FROM campaigns WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $campaignId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Campaign not found or not active']);
    exit;
}

$campaign = $result->fetch_assoc();
$stmt->close();

// Check if campaign is still running
$today = date('Y-m-d');
if ($campaign['start_date'] > $today || $campaign['end_date'] < $today) {
    $conn->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Campaign is not currently running']);
    exit;
}

// Check if already applied
$stmt = $conn->prepare("SELECT id, status FROM influencer_applications WHERE campaign_id = ? AND influencer_id = ?");
$stmt->bind_param("ii", $campaignId, $influencerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $existing = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'You have already applied to this campaign',
        'application_status' => $existing['status']
    ]);
    exit;
}
$stmt->close();

// Check if max influencers reached
if ($campaign['max_influencers'] > 0) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM influencer_applications WHERE campaign_id = ? AND status = 'approved'");
    $stmt->bind_param("i", $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    
    if ($count >= $campaign['max_influencers']) {
        $conn->close();
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'This campaign has reached maximum influencers']);
        exit;
    }
}

// Check follower requirements
if ($campaign['min_followers'] > 0) {
    $stmt = $conn->prepare("SELECT total_followers FROM users WHERE id = ?");
    $stmt->bind_param("i", $influencerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if ($user['total_followers'] < $campaign['min_followers']) {
        $conn->close();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => "This campaign requires at least {$campaign['min_followers']} followers",
            'your_followers' => $user['total_followers']
        ]);
        exit;
    }
}

// Check if auto-approval is enabled
$autoApprove = getSetting('influencer_approval', 'manual') === 'auto';
$status = $autoApprove ? 'approved' : 'pending';

// Create application
$stmt = $conn->prepare("INSERT INTO influencer_applications (campaign_id, influencer_id, application_message, status, assigned_date) VALUES (?, ?, ?, ?, ?)");
$assignedDate = $autoApprove ? date('Y-m-d H:i:s') : null;
$stmt->bind_param("iisss", $campaignId, $influencerId, $applicationMessage, $status, $assignedDate);

if ($stmt->execute()) {
    $applicationId = $stmt->insert_id();
    $stmt->close();
    
    // Log activity
    logActivity('Applied to campaign', 'campaign', $campaignId, [
        'application_id' => $applicationId,
        'campaign_name' => $campaign['campaign_name']
    ]);
    
    // Create notification for advertiser
    $advertiserMessage = "New influencer application for your campaign: {$campaign['campaign_name']}";
    createNotification($campaign['advertiser_id'], 'New Application', $advertiserMessage, 'campaign');
    
    // Create notification for influencer
    if ($autoApprove) {
        createNotification($influencerId, 'Application Approved', "Your application to {$campaign['campaign_name']} has been automatically approved!", 'success');
    } else {
        createNotification($influencerId, 'Application Submitted', "Your application to {$campaign['campaign_name']} has been submitted and is pending review.", 'info');
    }
    
    $conn->close();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => $autoApprove ? 'Application approved! You can now start promoting this campaign.' : 'Application submitted successfully. Please wait for advertiser approval.',
        'data' => [
            'application_id' => $applicationId,
            'campaign_id' => $campaignId,
            'campaign_name' => $campaign['campaign_name'],
            'status' => $status,
            'auto_approved' => $autoApprove
        ]
    ]);
} else {
    $stmt->close();
    $conn->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to submit application']);
}
?>
