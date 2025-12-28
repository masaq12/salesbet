<?php
/**
 * User Login API
 * POST /api/auth/login.php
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

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (empty($input['username']) || empty($input['password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Username and password are required']);
    exit;
}

$username = sanitize($input['username']);
$password = $input['password'];

// Database connection
$conn = getDBConnection();

// Get user by username or email
$stmt = $conn->prepare("SELECT id, username, email, password_hash, name, role, wallet_balance, balance, profile_image, bio, is_admin, is_banned, is_verified, total_followers FROM users WHERE username = ? OR email = ?");
$stmt->bind_param("ss", $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

// Check if user is banned
if ($user['is_banned']) {
    $conn->close();
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Your account has been banned. Please contact support.']);
    exit;
}

// Verify password
if (!password_verify($password, $user['password_hash'])) {
    // Log failed login attempt
    $action = "Failed login attempt";
    $details = json_encode(['username' => $username]);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $log_stmt = $conn->prepare("INSERT INTO activity_logs (action, details, ip_address, user_agent) VALUES (?, ?, ?, ?)");
    $log_stmt->bind_param("ssss", $action, $details, $ip, $user_agent);
    $log_stmt->execute();
    $log_stmt->close();
    
    $conn->close();
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid credentials']);
    exit;
}

// Set session variables
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];
$_SESSION['is_admin'] = $user['is_admin'];
$_SESSION['name'] = $user['name'];

// Log successful login
$action = "User logged in";
$details = json_encode(['role' => $user['role']]);
$ip = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

$log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
$log_stmt->bind_param("issss", $user['id'], $action, $details, $ip, $user_agent);
$log_stmt->execute();
$log_stmt->close();

// Get unread notifications count
$notif_stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_stmt->bind_param("i", $user['id']);
$notif_stmt->execute();
$notif_result = $notif_stmt->get_result();
$unread_notifications = $notif_result->fetch_assoc()['unread_count'];
$notif_stmt->close();

$conn->close();

// Prepare response data
$response_data = [
    'user_id' => $user['id'],
    'username' => $user['username'],
    'email' => $user['email'],
    'name' => $user['name'],
    'role' => $user['role'],
    'is_admin' => (bool)$user['is_admin'],
    'is_verified' => (bool)$user['is_verified'],
    'wallet_balance' => (float)$user['wallet_balance'],
    'profile_image' => $user['profile_image'] ? UPLOAD_URL . 'avatars/' . $user['profile_image'] : null,
    'bio' => $user['bio'],
    'total_followers' => (int)$user['total_followers'],
    'unread_notifications' => (int)$unread_notifications
];

// Generate session token (simple implementation)
$session_token = session_id();

http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'data' => $response_data,
    'session_token' => $session_token
]);
?>
