<?php
/**
 * Affiliate Link Tracker & Redirector
 * URL: /track.php?code=TRK123C456_ABCD1234
 * or: /track.php?aff=123&camp=456
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/tracking.php';

// Get tracking code from URL
$trackingCode = isset($_GET['code']) ? sanitize($_GET['code']) : null;
$affId = isset($_GET['aff']) ? intval($_GET['aff']) : null;
$campId = isset($_GET['camp']) ? intval($_GET['camp']) : null;
$redirectUrl = isset($_GET['url']) ? $_GET['url'] : null;

// If no tracking code but has aff & camp, generate/get tracking code
if (!$trackingCode && $affId && $campId) {
    $tracking = getOrCreateTracking($affId, $campId);
    if ($tracking) {
        $trackingCode = $tracking['tracking_code'];
    }
}

// Validate tracking code
if (!$trackingCode) {
    http_response_code(400);
    die('Invalid tracking link');
}

// Get tracking details
$tracking = getTrackingByCode($trackingCode);

if (!$tracking) {
    http_response_code(404);
    die('Tracking link not found');
}

// Get campaign details
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT target_url, campaign_name, status FROM campaigns WHERE id = ?");
$stmt->bind_param("i", $tracking['campaign_id']);
$stmt->execute();
$result = $stmt->get_result();
$campaign = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$campaign) {
    http_response_code(404);
    die('Campaign not found');
}

// Check if campaign is active
if ($campaign['status'] !== 'active') {
    die('This campaign is no longer active');
}

// Record the click
$clickId = recordClick($trackingCode);

// Determine redirect URL
$finalUrl = $redirectUrl ? urldecode($redirectUrl) : $campaign['target_url'];

if (!$finalUrl) {
    die('No target URL configured for this campaign');
}

// Validate URL
if (!filter_var($finalUrl, FILTER_VALIDATE_URL)) {
    die('Invalid target URL');
}

// Log the redirect
if ($clickId) {
    error_log("Click tracked: ID=$clickId, Code=$trackingCode, URL=$finalUrl");
}

// Set tracking cookie for conversion tracking (7 days)
setcookie('tracking_code', $trackingCode, time() + (7 * 24 * 60 * 60), '/');

// Redirect to target URL
header('Location: ' . $finalUrl);
exit;
?>
