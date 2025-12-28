<?php
// Additional helper functions for the SalesBets platform

/**
 * Send email notification
 */
function sendEmailNotification($to, $subject, $message) {
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= 'From: ' . getSetting('site_email', 'noreply@salesbets.com') . "\r\n";
    
    return mail($to, $subject, $message, $headers);
}

/**
 * Generate transaction reference
 */
function generateTransactionRef($type = 'TXN') {
    return $type . '-' . time() . '-' . strtoupper(substr(md5(uniqid()), 0, 8));
}

/**
 * Log activity
 */
function logActivity($userId, $action, $details = '') {
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("iss", $userId, $action, $details);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($userId) {
    $conn = getDBConnection();
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE user_id = $userId AND is_read = 0");
    $count = $result->fetch_assoc()['count'];
    $conn->close();
    return $count;
}

/**
 * Mark notification as read
 */
function markNotificationRead($notificationId) {
    $conn = getDBConnection();
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notificationId");
    $conn->close();
}

/**
 * Check if user can place bet (daily limit)
 */
function canPlaceBet($userId, $amount) {
    $dailyLimit = floatval(getSetting('daily_bet_limit', 5000));
    $conn = getDBConnection();
    
    $today = date('Y-m-d');
    $result = $conn->query("
        SELECT COALESCE(SUM(amount), 0) as total 
        FROM bets 
        WHERE user_id = $userId 
        AND DATE(created_at) = '$today'
    ");
    $todayTotal = $result->fetch_assoc()['total'];
    $conn->close();
    
    return ($todayTotal + $amount) <= $dailyLimit;
}

/**
 * Get active deposit methods
 */
function getActiveDepositMethods() {
    $conn = getDBConnection();
    $result = $conn->query("SELECT * FROM deposit_methods WHERE is_active = 1 ORDER BY name ASC");
    $methods = [];
    while ($row = $result->fetch_assoc()) {
        $methods[] = $row;
    }
    $conn->close();
    return $methods;
}

/**
 * Process bet win
 */
function processBetWin($betId) {
    $conn = getDBConnection();
    
    // Get bet details
    $bet = $conn->query("SELECT * FROM bets WHERE id = $betId")->fetch_assoc();
    if (!$bet || $bet['status'] != 'pending') {
        return false;
    }
    
    // Update bet status
    $conn->query("UPDATE bets SET status = 'won' WHERE id = $betId");
    
    // Add reward to user balance
    $reward = $bet['potential_reward'];
    $conn->query("UPDATE users SET balance = balance + $reward WHERE id = {$bet['user_id']}");
    
    // Log transaction
    $profit = $reward - $bet['amount'];
    $conn->query("INSERT INTO transactions (user_id, type, amount, status, notes) 
                 VALUES ({$bet['user_id']}, 'bet_won', $profit, 'completed', 'Profit from bet #$betId')");
    
    // Create notification
    createNotification(
        $bet['user_id'], 
        '🎉 You Won!', 
        'Congratulations! Your bet has won. You earned ' . formatCurrency($profit) . '!',
        'success'
    );
    
    $conn->close();
    return true;
}

/**
 * Process bet loss (refund in no-loss system)
 */
function processBetLoss($betId) {
    $conn = getDBConnection();
    
    // Get bet details
    $bet = $conn->query("SELECT * FROM bets WHERE id = $betId")->fetch_assoc();
    if (!$bet || $bet['status'] != 'pending') {
        return false;
    }
    
    // In no-loss system, refund the amount
    $conn->query("UPDATE bets SET status = 'refunded' WHERE id = $betId");
    $conn->query("UPDATE users SET balance = balance + {$bet['amount']} WHERE id = {$bet['user_id']}");
    
    // Log transaction
    $conn->query("INSERT INTO transactions (user_id, type, amount, status, notes) 
                 VALUES ({$bet['user_id']}, 'bet_refunded', {$bet['amount']}, 'completed', 'Refund for bet #$betId (no-loss)')");
    
    // Create notification
    createNotification(
        $bet['user_id'], 
        'Bet Refunded', 
        'Your bet amount of ' . formatCurrency($bet['amount']) . ' has been refunded (no-loss guarantee).',
        'info'
    );
    
    $conn->close();
    return true;
}

/**
 * Upload file (for team logos, etc.)
 */
function uploadFile($file, $directory = 'teams') {
    $uploadDir = UPLOAD_PATH . $directory . '/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid file type'];
    }
    
    if ($file['size'] > 5 * 1024 * 1024) { // 5MB max
        return ['success' => false, 'message' => 'File too large (max 5MB)'];
    }
    
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return [
            'success' => true, 
            'filename' => $filename,
            'path' => 'uploads/' . $directory . '/' . $filename,
            'url' => UPLOAD_URL . $directory . '/' . $filename
        ];
    }
    
    return ['success' => false, 'message' => 'Upload failed'];
}

/**
 * Delete uploaded file
 */
function deleteFile($path) {
    $fullPath = __DIR__ . '/../' . $path;
    if (file_exists($fullPath)) {
        return unlink($fullPath);
    }
    return false;
}

/**
 * Time ago helper
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $difference = time() - $timestamp;
    
    if ($difference < 60) {
        return 'just now';
    } elseif ($difference < 3600) {
        $minutes = floor($difference / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 86400) {
        $hours = floor($difference / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($difference < 604800) {
        $days = floor($difference / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M j, Y', $timestamp);
    }
}
?>
