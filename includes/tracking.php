<?php
/**
 * Affiliate Tracking System
 * Handles click tracking, conversion tracking, and commission calculations
 */

/**
 * Generate unique tracking code for influencer-campaign combination
 * @param int $influencerId
 * @param int $campaignId
 * @return string
 */
function generateTrackingCode($influencerId, $campaignId) {
    $prefix = 'TRK';
    $unique = strtoupper(substr(md5($influencerId . $campaignId . time()), 0, 8));
    return $prefix . $influencerId . 'C' . $campaignId . '_' . $unique;
}

/**
 * Get or create tracking record for influencer-campaign
 * @param int $influencerId
 * @param int $campaignId
 * @return array|null
 */
function getOrCreateTracking($influencerId, $campaignId) {
    $conn = getDBConnection();
    
    // Check if tracking exists for today
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT * FROM affiliate_tracking WHERE influencer_id = ? AND campaign_id = ? AND date = ?");
    $stmt->bind_param("iis", $influencerId, $campaignId, $today);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $tracking = $result->fetch_assoc();
        $stmt->close();
        $conn->close();
        return $tracking;
    }
    
    $stmt->close();
    
    // Create new tracking record
    $trackingCode = generateTrackingCode($influencerId, $campaignId);
    
    $stmt = $conn->prepare("INSERT INTO affiliate_tracking (influencer_id, campaign_id, tracking_code, date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $influencerId, $campaignId, $trackingCode, $today);
    
    if ($stmt->execute()) {
        $trackingId = $stmt->insert_id();
        $stmt->close();
        
        // Get the created tracking
        $stmt = $conn->prepare("SELECT * FROM affiliate_tracking WHERE id = ?");
        $stmt->bind_param("i", $trackingId);
        $stmt->execute();
        $result = $stmt->get_result();
        $tracking = $result->fetch_assoc();
        $stmt->close();
        $conn->close();
        
        return $tracking;
    }
    
    $stmt->close();
    $conn->close();
    return null;
}

/**
 * Get tracking by code
 * @param string $trackingCode
 * @return array|null
 */
function getTrackingByCode($trackingCode) {
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM affiliate_tracking WHERE tracking_code = ?");
    $stmt->bind_param("s", $trackingCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $tracking = $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $stmt->close();
    $conn->close();
    return $tracking;
}

/**
 * Record a click on affiliate link
 * @param string $trackingCode
 * @param array $options Additional tracking data
 * @return int|false Click ID or false on failure
 */
function recordClick($trackingCode, $options = []) {
    $tracking = getTrackingByCode($trackingCode);
    
    if (!$tracking) {
        return false;
    }
    
    $conn = getDBConnection();
    
    // Record detailed click
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    $country = $options['country'] ?? 'Unknown';
    $deviceType = detectDeviceType($userAgent);
    
    $stmt = $conn->prepare("INSERT INTO affiliate_clicks (tracking_id, ip_address, user_agent, referrer, country, device_type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $tracking['id'], $ip, $userAgent, $referrer, $country, $deviceType);
    
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->close();
        return false;
    }
    
    $clickId = $stmt->insert_id();
    $stmt->close();
    
    // Update tracking statistics
    $stmt = $conn->prepare("UPDATE affiliate_tracking SET clicks = clicks + 1, last_click_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $tracking['id']);
    $stmt->execute();
    $stmt->close();
    
    // Update campaign statistics
    $stmt = $conn->prepare("UPDATE campaigns SET total_clicks = total_clicks + 1 WHERE id = ?");
    $stmt->bind_param("i", $tracking['campaign_id']);
    $stmt->execute();
    $stmt->close();
    
    // Store click ID in session for conversion tracking
    $_SESSION['last_click_id'] = $clickId;
    $_SESSION['last_tracking_code'] = $trackingCode;
    
    $conn->close();
    
    return $clickId;
}

/**
 * Record a conversion (sale, signup, etc.)
 * @param string $trackingCode
 * @param float $orderValue
 * @param string $orderId
 * @return int|false Conversion ID or false
 */
function recordConversion($trackingCode, $orderValue = 0.00, $orderId = null) {
    $tracking = getTrackingByCode($trackingCode);
    
    if (!$tracking) {
        return false;
    }
    
    $conn = getDBConnection();
    
    // Get campaign details
    $stmt = $conn->prepare("SELECT payout_type, payout_amount FROM campaigns WHERE id = ?");
    $stmt->bind_param("i", $tracking['campaign_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $campaign = $result->fetch_assoc();
    $stmt->close();
    
    if (!$campaign) {
        $conn->close();
        return false;
    }
    
    // Calculate commission based on payout type
    $commissionAmount = calculateCommission($campaign['payout_type'], $campaign['payout_amount'], $orderValue);
    
    // Get last click ID from session if available
    $clickId = $_SESSION['last_click_id'] ?? null;
    
    // Record conversion
    $stmt = $conn->prepare("INSERT INTO affiliate_conversions (click_id, tracking_id, order_value, commission_amount, order_id, commission_status) VALUES (?, ?, ?, ?, ?, 'pending')");
    $stmt->bind_param("iidds", $clickId, $tracking['id'], $orderValue, $commissionAmount, $orderId);
    
    if (!$stmt->execute()) {
        $stmt->close();
        $conn->close();
        return false;
    }
    
    $conversionId = $stmt->insert_id();
    $stmt->close();
    
    // Update tracking statistics
    $stmt = $conn->prepare("UPDATE affiliate_tracking SET conversions = conversions + 1, sales_amount = sales_amount + ?, commission_earned = commission_earned + ?, last_conversion_at = NOW() WHERE id = ?");
    $stmt->bind_param("ddi", $orderValue, $commissionAmount, $tracking['id']);
    $stmt->execute();
    $stmt->close();
    
    // Update campaign statistics
    $stmt = $conn->prepare("UPDATE campaigns SET total_conversions = total_conversions + 1, total_revenue = total_revenue + ? WHERE id = ?");
    $stmt->bind_param("di", $orderValue, $tracking['campaign_id']);
    $stmt->execute();
    $stmt->close();
    
    // Update click as converted if click ID exists
    if ($clickId) {
        $stmt = $conn->prepare("UPDATE affiliate_clicks SET converted = 1 WHERE id = ?");
        $stmt->bind_param("i", $clickId);
        $stmt->execute();
        $stmt->close();
    }
    
    // Create notification for influencer
    $notifMessage = "You earned $" . number_format($commissionAmount, 2) . " from a conversion!";
    createNotification($tracking['influencer_id'], 'New Conversion', $notifMessage, 'success');
    
    $conn->close();
    
    return $conversionId;
}

/**
 * Calculate commission amount based on payout type
 * @param string $payoutType
 * @param float $payoutAmount
 * @param float $orderValue
 * @return float
 */
function calculateCommission($payoutType, $payoutAmount, $orderValue = 0) {
    switch ($payoutType) {
        case 'per_click':
            return $payoutAmount;
            
        case 'per_sale':
            return $payoutAmount;
            
        case 'per_engagement':
            return $payoutAmount;
            
        case 'per_action':
            return $payoutAmount;
            
        case 'flat_rate':
            return $payoutAmount;
            
        case 'percentage':
            // If payout_amount is a percentage (e.g., 10 for 10%)
            return ($orderValue * $payoutAmount) / 100;
            
        default:
            return 0.00;
    }
}

/**
 * Approve conversion and add commission to wallet
 * @param int $conversionId
 * @return bool
 */
function approveConversion($conversionId) {
    $conn = getDBConnection();
    
    // Get conversion details
    $stmt = $conn->prepare("SELECT c.*, t.influencer_id FROM affiliate_conversions c JOIN affiliate_tracking t ON c.tracking_id = t.id WHERE c.id = ?");
    $stmt->bind_param("i", $conversionId);
    $stmt->execute();
    $result = $stmt->get_result();
    $conversion = $result->fetch_assoc();
    $stmt->close();
    
    if (!$conversion || $conversion['commission_status'] !== 'pending') {
        $conn->close();
        return false;
    }
    
    // Update conversion status
    $stmt = $conn->prepare("UPDATE affiliate_conversions SET commission_status = 'approved', approved_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $conversionId);
    $stmt->execute();
    $stmt->close();
    
    // Add commission to influencer wallet
    $influencerId = $conversion['influencer_id'];
    $commission = $conversion['commission_amount'];
    
    $stmt = $conn->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");
    $stmt->bind_param("di", $commission, $influencerId);
    $stmt->execute();
    $stmt->close();
    
    // Record transaction
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, reference_type, reference_id, status) VALUES (?, 'commission', ?, 'conversion', ?, 'completed')");
    $stmt->bind_param("idi", $influencerId, $commission, $conversionId);
    $stmt->execute();
    $stmt->close();
    
    // Create notification
    $message = "Your commission of $" . number_format($commission, 2) . " has been approved and added to your wallet!";
    createNotification($influencerId, 'Commission Approved', $message, 'success');
    
    $conn->close();
    
    return true;
}

/**
 * Get tracking statistics for influencer
 * @param int $influencerId
 * @param int $campaignId (optional)
 * @return array
 */
function getInfluencerStats($influencerId, $campaignId = null) {
    $conn = getDBConnection();
    
    if ($campaignId) {
        $stmt = $conn->prepare("
            SELECT 
                SUM(clicks) as total_clicks,
                SUM(conversions) as total_conversions,
                SUM(sales_amount) as total_sales,
                SUM(commission_earned) as total_commission
            FROM affiliate_tracking 
            WHERE influencer_id = ? AND campaign_id = ?
        ");
        $stmt->bind_param("ii", $influencerId, $campaignId);
    } else {
        $stmt = $conn->prepare("
            SELECT 
                SUM(clicks) as total_clicks,
                SUM(conversions) as total_conversions,
                SUM(sales_amount) as total_sales,
                SUM(commission_earned) as total_commission
            FROM affiliate_tracking 
            WHERE influencer_id = ?
        ");
        $stmt->bind_param("i", $influencerId);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    $conn->close();
    
    return [
        'total_clicks' => (int)($stats['total_clicks'] ?? 0),
        'total_conversions' => (int)($stats['total_conversions'] ?? 0),
        'total_sales' => (float)($stats['total_sales'] ?? 0),
        'total_commission' => (float)($stats['total_commission'] ?? 0),
        'conversion_rate' => $stats['total_clicks'] > 0 ? ($stats['total_conversions'] / $stats['total_clicks']) * 100 : 0
    ];
}

/**
 * Detect device type from user agent
 * @param string $userAgent
 * @return string
 */
function detectDeviceType($userAgent) {
    if (preg_match('/mobile|android|iphone|ipod|blackberry|iemobile/i', $userAgent)) {
        return 'mobile';
    } elseif (preg_match('/tablet|ipad/i', $userAgent)) {
        return 'tablet';
    }
    return 'desktop';
}

/**
 * Generate affiliate tracking URL
 * @param int $influencerId
 * @param int $campaignId
 * @param string $targetUrl
 * @return string
 */
function generateAffiliateURL($influencerId, $campaignId, $targetUrl = null) {
    $tracking = getOrCreateTracking($influencerId, $campaignId);
    
    if (!$tracking) {
        return null;
    }
    
    $baseUrl = SITE_URL . '/track.php';
    $params = [
        'code' => $tracking['tracking_code'],
        'aff' => $influencerId,
        'camp' => $campaignId
    ];
    
    if ($targetUrl) {
        $params['url'] = urlencode($targetUrl);
    }
    
    return $baseUrl . '?' . http_build_query($params);
}

/**
 * Get campaign performance for advertiser
 * @param int $campaignId
 * @return array
 */
function getCampaignPerformance($campaignId) {
    $conn = getDBConnection();
    
    // Get overall stats
    $stmt = $conn->prepare("
        SELECT 
            COUNT(DISTINCT influencer_id) as total_influencers,
            SUM(clicks) as total_clicks,
            SUM(conversions) as total_conversions,
            SUM(sales_amount) as total_sales,
            SUM(commission_earned) as total_commission
        FROM affiliate_tracking 
        WHERE campaign_id = ?
    ");
    $stmt->bind_param("i", $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    $overall = $result->fetch_assoc();
    $stmt->close();
    
    // Get top performing influencers
    $stmt = $conn->prepare("
        SELECT 
            t.influencer_id,
            u.username,
            u.name,
            SUM(t.clicks) as clicks,
            SUM(t.conversions) as conversions,
            SUM(t.commission_earned) as commission
        FROM affiliate_tracking t
        JOIN users u ON t.influencer_id = u.id
        WHERE t.campaign_id = ?
        GROUP BY t.influencer_id
        ORDER BY conversions DESC
        LIMIT 10
    ");
    $stmt->bind_param("i", $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $topInfluencers = [];
    while ($row = $result->fetch_assoc()) {
        $topInfluencers[] = $row;
    }
    $stmt->close();
    $conn->close();
    
    return [
        'overall' => $overall,
        'top_influencers' => $topInfluencers
    ];
}
?>
