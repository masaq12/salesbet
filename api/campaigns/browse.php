<?php
/**
 * Browse Campaigns API (For Influencers)
 * GET /api/campaigns/browse.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Check authentication
requireAuth();
requireRole(['influencer', 'admin']);

$influencerId = getCurrentUserId();

// Get query parameters
$status = isset($_GET['status']) ? sanitize($_GET['status']) : 'active';
$payoutType = isset($_GET['payout_type']) ? sanitize($_GET['payout_type']) : null;
$minPayout = isset($_GET['min_payout']) ? floatval($_GET['min_payout']) : 0;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$perPage = isset($_GET['per_page']) ? intval($_GET['per_page']) : 20;
$offset = ($page - 1) * $perPage;

// Database connection
$conn = getDBConnection();

// Build WHERE clause
$where = ["c.status = ?"];
$params = [$status];
$types = "s";

if ($payoutType) {
    $where[] = "c.payout_type = ?";
    $params[] = $payoutType;
    $types .= "s";
}

if ($minPayout > 0) {
    $where[] = "c.payout_amount >= ?";
    $params[] = $minPayout;
    $types .= "d";
}

// Only show campaigns that are currently running
$where[] = "c.start_date <= CURDATE()";
$where[] = "c.end_date >= CURDATE()";

$whereClause = implode(" AND ", $where);

// Get total count
$countSql = "SELECT COUNT(*) as total FROM campaigns c WHERE $whereClause";
$stmt = $conn->prepare($countSql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$totalCount = $result->fetch_assoc()['total'];
$stmt->close();

// Get campaigns with advertiser info
$sql = "
    SELECT 
        c.*,
        u.username as advertiser_username,
        u.name as advertiser_name,
        (SELECT COUNT(*) FROM influencer_applications WHERE campaign_id = c.id AND status = 'approved') as approved_influencers,
        (SELECT status FROM influencer_applications WHERE campaign_id = c.id AND influencer_id = ? LIMIT 1) as my_application_status
    FROM campaigns c
    JOIN users u ON c.advertiser_id = u.id
    WHERE $whereClause
    ORDER BY c.created_at DESC
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($sql);
$params[] = $influencerId;
$types .= "i";
$params[] = $perPage;
$types .= "i";
$params[] = $offset;
$types .= "i";
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$campaigns = [];
while ($row = $result->fetch_assoc()) {
    // Check if influencer meets requirements
    $meetsRequirements = true;
    if ($row['min_followers'] > 0) {
        $userStmt = $conn->prepare("SELECT total_followers FROM users WHERE id = ?");
        $userStmt->bind_param("i", $influencerId);
        $userStmt->execute();
        $userResult = $userStmt->get_result();
        $user = $userResult->fetch_assoc();
        $userStmt->close();
        
        if ($user && $user['total_followers'] < $row['min_followers']) {
            $meetsRequirements = false;
        }
    }
    
    // Check if max influencers reached
    $spotsAvailable = true;
    if ($row['max_influencers'] > 0 && $row['approved_influencers'] >= $row['max_influencers']) {
        $spotsAvailable = false;
    }
    
    $campaigns[] = [
        'id' => (int)$row['id'],
        'campaign_name' => $row['campaign_name'],
        'description' => $row['description'],
        'payout_type' => $row['payout_type'],
        'payout_amount' => (float)$row['payout_amount'],
        'bonus_threshold' => (int)$row['bonus_threshold'],
        'bonus_amount' => (float)$row['bonus_amount'],
        'start_date' => $row['start_date'],
        'end_date' => $row['end_date'],
        'min_followers' => (int)$row['min_followers'],
        'required_platforms' => $row['required_platforms'] ? json_decode($row['required_platforms']) : null,
        'advertiser' => [
            'username' => $row['advertiser_username'],
            'name' => $row['advertiser_name']
        ],
        'stats' => [
            'total_clicks' => (int)$row['total_clicks'],
            'total_conversions' => (int)$row['total_conversions'],
            'approved_influencers' => (int)$row['approved_influencers'],
            'max_influencers' => (int)$row['max_influencers']
        ],
        'eligibility' => [
            'meets_requirements' => $meetsRequirements,
            'spots_available' => $spotsAvailable,
            'can_apply' => $meetsRequirements && $spotsAvailable && !$row['my_application_status']
        ],
        'my_application_status' => $row['my_application_status'],
        'campaign_media' => $row['campaign_media'] ? UPLOAD_URL . 'campaigns/' . $row['campaign_media'] : null
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'data' => $campaigns,
    'pagination' => [
        'current_page' => $page,
        'per_page' => $perPage,
        'total_items' => (int)$totalCount,
        'total_pages' => ceil($totalCount / $perPage)
    ]
]);
?>
