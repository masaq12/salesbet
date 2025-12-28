<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'salesbets');

// Create connection
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Initialize database if not exists
function initDatabase() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Create database if not exists
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    $conn->query($sql);
    
    $conn->select_db(DB_NAME);
    
    // Create tables
    $tables = [
        // Users table
        "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            balance DECIMAL(12,2) DEFAULT 0.00,
            is_admin TINYINT(1) DEFAULT 0,
            is_banned TINYINT(1) DEFAULT 0,
            is_verified TINYINT(1) DEFAULT 0,
            verification_token VARCHAR(100),
            two_fa_enabled TINYINT(1) DEFAULT 0,
            two_fa_secret VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        // Teams table
        "CREATE TABLE IF NOT EXISTS teams (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            logo_url VARCHAR(255),
            description TEXT,
            crypto_symbol VARCHAR(10),
            crypto_price DECIMAL(12,2) DEFAULT 0.00,
            performance_score DECIMAL(5,2) DEFAULT 0.00,
            total_wins INT DEFAULT 0,
            total_matches INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        // Bets/Predictions table
        "CREATE TABLE IF NOT EXISTS bets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            team_id INT NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            potential_reward DECIMAL(12,2) NOT NULL,
            status ENUM('pending','won','lost','refunded') DEFAULT 'pending',
            result_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
        )",
        
        // Transactions table
        "CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            type ENUM('deposit','withdrawal','bet_placed','bet_won','bet_refunded','admin_adjustment') NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            currency VARCHAR(10) DEFAULT 'USD',
            status ENUM('pending','completed','failed','cancelled') DEFAULT 'pending',
            payment_method VARCHAR(50),
            transaction_ref VARCHAR(100),
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        
        // Settings table
        "CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(100) UNIQUE NOT NULL,
            setting_value TEXT,
            description TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        // Embed codes table
        "CREATE TABLE IF NOT EXISTS embeds (
            id INT AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(100) NOT NULL,
            embed_html TEXT,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )",
        
        // Notifications table
        "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            type VARCHAR(50) DEFAULT 'info',
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )",
        
        // Team followers table
        "CREATE TABLE IF NOT EXISTS team_followers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            team_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
            UNIQUE KEY unique_follow (user_id, team_id)
        )",
        
        // Deposit methods table
        "CREATE TABLE IF NOT EXISTS deposit_methods (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            type VARCHAR(50) NOT NULL,
            api_key TEXT,
            api_secret TEXT,
            instructions TEXT,
            is_active TINYINT(1) DEFAULT 1,
            min_amount DECIMAL(12,2) DEFAULT 10.00,
            max_amount DECIMAL(12,2) DEFAULT 10000.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )"
    ];
    
    foreach ($tables as $sql) {
        if (!$conn->query($sql)) {
            echo "Error creating table: " . $conn->error . "\n";
        }
    }
    
    // Insert default settings
    $defaultSettings = [
        "INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES 
            ('min_bet_amount', '10.00', 'Minimum bet amount'),
            ('max_bet_amount', '1000.00', 'Maximum bet amount'),
            ('daily_bet_limit', '5000.00', 'Daily betting limit per user'),
            ('default_reward_multiplier', '1.5', 'Default reward multiplier for winning bets'),
            ('site_name', 'SalesBets', 'Site name'),
            ('site_email', 'admin@salesbets.com', 'Site email'),
            ('maintenance_mode', '0', 'Maintenance mode (0=off, 1=on)')
        "
    ];
    
    foreach ($defaultSettings as $sql) {
        $conn->query($sql);
    }
    
    // Create default admin user (password: admin123)
    $adminCheck = $conn->query("SELECT id FROM users WHERE username = 'admin'");
    if ($adminCheck->num_rows == 0) {
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, email, password_hash, balance, is_admin, is_verified) 
                     VALUES ('admin', 'admin@salesbets.com', '$adminPassword', 10000.00, 1, 1)");
    }
    
    $conn->close();
    return true;
}
?>
