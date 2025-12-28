<?php
/**
 * User Registration API
 * POST /api/auth/register.php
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
$required_fields = ['username', 'email', 'password', 'role'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Field '$field' is required"]);
        exit;
    }
}

$username = sanitize($input['username']);
$email = sanitize($input['email']);
$password = $input['password'];
$role = sanitize($input['role']);
$name = isset($input['name']) ? sanitize($input['name']) : '';
$bio = isset($input['bio']) ? sanitize($input['bio']) : '';

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid email format']);
    exit;
}

// Validate role
$allowed_roles = ['influencer', 'advertiser', 'user'];
if (!in_array($role, $allowed_roles)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid role. Must be: influencer, advertiser, or user']);
    exit;
}

// Validate password strength
if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters']);
    exit;
}

// Database connection
$conn = getDBConnection();

// Check if username exists
$stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $stmt->close();
    $conn->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Username already taken']);
    exit;
}
$stmt->close();

// Check if email exists
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    $stmt->close();
    $conn->close();
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Email already registered']);
    exit;
}
$stmt->close();

// Hash password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Generate verification token
$verification_token = bin2hex(random_bytes(32));

// Insert user
$stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, name, bio, role, verification_token, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
$stmt->bind_param("sssssss", $username, $email, $password_hash, $name, $bio, $role, $verification_token);

if ($stmt->execute()) {
    $user_id = $stmt->insert_id;
    
    // Generate referral code for new user
    $referral_code = strtoupper(substr($username, 0, 3)) . $user_id . bin2hex(random_bytes(2));
    
    // Log activity
    $action = "User registered";
    $details = json_encode(['role' => $role, 'email' => $email]);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $log_stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)");
    $log_stmt->bind_param("issss", $user_id, $action, $details, $ip, $user_agent);
    $log_stmt->execute();
    $log_stmt->close();
    
    // Create notification
    createNotification($user_id, 'Welcome!', 'Welcome to SalesBets! Complete your profile to get started.', 'success');
    
    $stmt->close();
    $conn->close();
    
    http_response_code(201);
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'data' => [
            'user_id' => $user_id,
            'username' => $username,
            'email' => $email,
            'role' => $role,
            'referral_code' => $referral_code
        ]
    ]);
} else {
    $stmt->close();
    $conn->close();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Registration failed. Please try again.']);
}
?>
