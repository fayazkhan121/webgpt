<?php
/**
 * Reset Admin Password
 * Quick script to reset admin password
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance()->getConnection();

// Generate password hash
$password = 'Admin123!';
$passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

echo "Resetting admin password...\n";

try {
    $stmt = $db->prepare("
        UPDATE users 
        SET password_hash = :password_hash,
            failed_login_attempts = 0,
            locked_until = NULL,
            is_active = 1,
            is_verified = 1
        WHERE username = 'admin' OR email = 'admin@example.com'
    ");
    
    $stmt->execute([':password_hash' => $passwordHash]);
    
    $affected = $stmt->rowCount();
    
    if ($affected > 0) {
        echo "✓ Password reset successfully!\n";
        echo "Username: admin\n";
        echo "Password: Admin123!\n";
    } else {
        // Create admin if doesn't exist
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, first_name, last_name, is_active, is_verified)
            VALUES ('admin', 'admin@example.com', :password_hash, 'Admin', 'User', 1, 1)
        ");
        
        $stmt->execute([':password_hash' => $passwordHash]);
        
        echo "✓ Admin user created!\n";
        echo "Username: admin\n";
        echo "Password: Admin123!\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
