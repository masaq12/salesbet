<?php
/**
 * Create Campaign API (Advertiser only)
 * POST /api/campaigns/create.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Check authentication
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

// Check if user is advertiser or admin
if ($_SESSION['role'] !== 'advertiser' && $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Only advertisers can create campaigns']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required_fields = ['campaign_name', 'description', 'payout_type', 'payout_amount', 'start_date', 'end_date'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
        exit;
    }
}

$advertiser_id = $_SESSION['user_id'];
$campaign_name = sanitize($input['campaign_name']);
$description = sanitize($input['description']);
$payout_type = sanitize($input['payout_type']);
$payout_amount = floatval($input['payout_amount']);
$start_date = sanitize($input['start_date']);
$end_date = sanitize($input['end_date']);

// Optional fields
$target_url = isset($input['target_url']) ? sanitize($input['target_url']) : '';
$total_budget = isset($input['total_budget']) ? floatval($input['total_budget']) : 0.00;
$max_influencers = isset($input['max_influencers']) ? intval($input['max_influencers']) : 0;
$min_followers = isset($input['min_followers']) ? intval($input['min_followers']) : 0;
$bonus_threshold = isset($input['bonus_threshold']) ? intval($input['bonus_threshold']) : 0;
$bonus_amount = isset($input['bonus_amount']) ? floatval($input['bonus_amount']) : 0.00;
$required_platforms = isset($input['required_platforms']) ? json_encode($input['required_platforms']) : null;

// Validate payout type
$allowed_payout_types = ['per_click', 'per_sale', 'per_engagement', 'per_action', 'per_bet_outcome', 'flat_rate'];
if (!in_array($payout_type, $allowed_payout_types)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid payout type']);
    exit;
}

// Validate amount
if ($payout_amount <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Payout amount must be greater than 0']);
    exit;
}

// Validate dates
$start = strtotime($start_date);
$end = strtotime($end_date);
if ($start >= $end) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'End date must be after start date']);
    exit;
}

// Database connection
$conn = getDBConnection();

// Insert campaign
$stmt = $conn->prepare("INSERT INTO campaigns (advertiser_id, campaign_name, description, payout_type, payout_amount, target_url, start_date, end_date, total_budget, max_influencers, min_followers, bonus_threshold, bonus_amount, required_platforms, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')");

$stmt->bind_param("isssdsssdiiiis", 
    $advertiser_id,
    $campaign_name,
    $description,
    $payout_type,
    $payout_amount,
    $target_url,
    $start_date,
    $end_date,
    $total_budget,
    $max_influencers,
    $min_followers,
    $bonus_threshold,
    $bonus_amount,
    $required_platforms
);

if ($stmt->execute()) {
    $campaign_id = $stmt->insert_id();
    
    // Log activity
    $action = "Campaign created";
    $details = json_encode(['campaign_id' => $campaign_id, 'campaign_name' => $campaign_name]);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent) VALUES (?, ?, 'campaign', ?, ?, ?, ?)");
    $log_stmt->bind_param("isissss", $advertiser_id, $action, $campaign_id, $details, $ip, $user_agent);
    $log_stmt->execute();
    $log_stmt->close();
    
    // Create notification
    createNotification($advertiser_id, 'Campaign Created', "Your campaign '$campaign_name' has been created successfully.", 'success');
    
    $stmt->close();
    $conn->close();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Campaign created successfully',
        'data' => [
            'campaign_id' => $campaign_id,
            'campaign_name' => $campaign_name,
            'status' => 'draft'
        ]
    ]);
} else {
    $stmt->close();
    $conn->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to create campaign']);
}
?>
