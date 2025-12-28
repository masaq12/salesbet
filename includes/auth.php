<?php
/**
 * Authentication Middleware
 * Include this in protected pages/APIs
 */

// Ensure session is started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 * @return bool
 */
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        if (isAPIRequest()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'Please login to access this resource'
            ]);
            exit;
        } else {
            header('Location: /salesbit/login.php');
            exit;
        }
    }
    return true;
}

/**
 * Require specific role
 * @param string|array $roles Allowed role(s)
 */
function requireRole($roles) {
    requireAuth();
    
    $roles = is_array($roles) ? $roles : [$roles];
    $userRole = $_SESSION['role'] ?? 'user';
    
    // Admin can access everything
    if ($userRole === 'admin') {
        return true;
    }
    
    if (!in_array($userRole, $roles)) {
        if (isAPIRequest()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Forbidden',
                'message' => 'You do not have permission to access this resource'
            ]);
            exit;
        } else {
            die('Access Denied: You do not have permission to access this page.');
        }
    }
    
    return true;
}

/**
 * Check if current request is an API request
 * @return bool
 */
function isAPIRequest() {
    return strpos($_SERVER['REQUEST_URI'], '/api/') !== false ||
           (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
}

/**
 * Check if user is admin
 * @return bool
 */
function requireAdmin() {
    requireAuth();
    
    if (!isAdmin()) {
        if (isAPIRequest()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Forbidden',
                'message' => 'Admin access required'
            ]);
            exit;
        } else {
            die('Access Denied: Admin access required.');
        }
    }
    
    return true;
}

/**
 * Get current user ID
 * @return int|null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user role
 * @return string|null
 */
function getCurrentUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT id, username, email, name, role, wallet_balance, profile_image, bio, is_admin FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $stmt->close();
    $conn->close();
    
    return $user;
}

/**
 * Check if user owns a resource
 * @param int $resourceUserId The user ID that owns the resource
 * @return bool
 */
function canAccess($resourceUserId) {
    if (!isLoggedIn()) {
        return false;
    }
    
    // Admin can access everything
    if (isAdmin()) {
        return true;
    }
    
    // User can access their own resources
    return getCurrentUserId() == $resourceUserId;
}

/**
 * Validate CSRF token
 * @param string $token Token to validate
 * @return bool
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate CSRF token
 * @return string
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Rate limiting check
 * @param string $action Action identifier
 * @param int $limit Max attempts
 * @param int $period Time period in seconds
 * @return bool
 */
function checkRateLimit($action, $limit = 5, $period = 60) {
    $key = 'rate_limit_' . $action . '_' . $_SERVER['REMOTE_ADDR'];
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = [
            'count' => 1,
            'reset_time' => time() + $period
        ];
        return true;
    }
    
    // Reset if period has passed
    if (time() > $_SESSION[$key]['reset_time']) {
        $_SESSION[$key] = [
            'count' => 1,
            'reset_time' => time() + $period
        ];
        return true;
    }
    
    // Check limit
    if ($_SESSION[$key]['count'] >= $limit) {
        return false;
    }
    
    $_SESSION[$key]['count']++;
    return true;
}

/**
 * Log user activity
 * @param string $action Action description
 * @param string $entityType Entity type (optional)
 * @param int $entityId Entity ID (optional)
 * @param array $details Additional details (optional)
 */
function logActivity($action, $entityType = null, $entityId = null, $details = []) {
    $userId = getCurrentUserId();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $detailsJson = !empty($details) ? json_encode($details) : null;
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $userId, $action, $entityType, $entityId, $detailsJson, $ip, $userAgent);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

/**
 * Check if user has permission for an action
 * @param string $permission Permission to check
 * @param int $resourceId Resource ID (optional)
 * @return bool
 */
function hasPermission($permission, $resourceId = null) {
    requireAuth();
    
    $role = getCurrentUserRole();
    
    // Admin has all permissions
    if ($role === 'admin') {
        return true;
    }
    
    // Define role permissions
    $permissions = [
        'influencer' => [
            'create_post',
            'edit_own_post',
            'delete_own_post',
            'apply_campaign',
            'view_campaigns',
            'view_own_analytics',
            'request_withdrawal'
        ],
        'advertiser' => [
            'create_campaign',
            'edit_own_campaign',
            'delete_own_campaign',
            'view_applicants',
            'approve_influencer',
            'reject_influencer',
            'view_campaign_analytics'
        ],
        'user' => [
            'view_posts'
        ]
    ];
    
    // Check if role has permission
    if (!isset($permissions[$role]) || !in_array($permission, $permissions[$role])) {
        return false;
    }
    
    // If resource ID provided, check ownership for "own" permissions
    if ($resourceId !== null && strpos($permission, '_own_') !== false) {
        return canAccess($resourceId);
    }
    
    return true;
}
?>
