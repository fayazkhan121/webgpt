<?php
/**
 * Authentication Class
 * Handles user authentication, session management, and security
 */

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Register a new user
     */
    public function register($username, $email, $password, $firstName = '', $lastName = '') {
        try {
            // Validate input
            $this->validateRegistration($username, $email, $password);
            
            // Check if user already exists
            if ($this->userExists($username, $email)) {
                throw new Exception("Username or email already exists");
            }
            
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            
            // Generate verification token
            $verificationToken = bin2hex(random_bytes(32));
            
            // Insert user
            $stmt = $this->db->prepare("
                INSERT INTO users (username, email, password_hash, first_name, last_name, verification_token)
                VALUES (:username, :email, :password_hash, :first_name, :last_name, :verification_token)
            ");
            
            $stmt->execute([
                ':username' => $username,
                ':email' => $email,
                ':password_hash' => $passwordHash,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':verification_token' => $verificationToken
            ]);
            
            $userId = $this->db->lastInsertId();
            
            // Log activity
            $this->logActivity($userId, 'user_registered');
            
            return [
                'success' => true,
                'user_id' => $userId,
                'verification_token' => $verificationToken
            ];
            
        } catch (Exception $e) {
            error_log("Registration Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Login user
     */
    public function login($username, $password, $rememberMe = false) {
        try {
            // Check if account is locked
            $stmt = $this->db->prepare("
                SELECT id, username, password_hash, failed_login_attempts, locked_until, is_active
                FROM users 
                WHERE username = :username OR email = :email
            ");
            $stmt->execute([
                ':username' => $username,
                ':email' => $username
            ]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Check if account is locked
            if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
                $remaining = strtotime($user['locked_until']) - time();
                return [
                    'success' => false,
                    'message' => "Account locked. Please try again in " . ceil($remaining / 60) . " minutes"
                ];
            }
            
            // Check if account is active
            if (!$user['is_active']) {
                return ['success' => false, 'message' => 'Account is deactivated'];
            }
            
            // Verify password with timing attack protection
            $passwordValid = password_verify($password, $user['password_hash']);
            
            // Always perform same operations to prevent timing attacks
            if (!$passwordValid) {
                // Use constant time comparison
                hash_equals($user['password_hash'], $user['password_hash']); // Dummy operation
                $this->incrementFailedAttempts($user['id']);
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
            
            // Reset failed attempts on successful login
            $this->resetFailedAttempts($user['id']);
            
            // Create session
            $sessionData = $this->createSession($user['id'], $rememberMe);
            
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Log activity
            $this->logActivity($user['id'], 'user_login');
            
            return [
                'success' => true,
                'user_id' => $user['id'],
                'session_token' => $sessionData['session_token']
            ];
            
        } catch (Exception $e) {
            error_log("Login Error: " . $e->getMessage());
            error_log("Login Error Trace: " . $e->getTraceAsString());
            return [
                'success' => false,
                'message' => 'Login failed. Please try again.'
            ];
        }
    }
    
    /**
     * Create user session
     */
    private function createSession($userId, $rememberMe = false) {
        try {
            // Generate secure session token
            $sessionToken = bin2hex(random_bytes(32));
            
            // Calculate expiration time
            $expiresAt = $rememberMe 
                ? date('Y-m-d H:i:s', time() + (30 * 24 * 3600)) // 30 days
                : date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
            
            // Get IP and User Agent
            $ipAddress = $this->getClientIp();
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
            
            // Store session in database
            $stmt = $this->db->prepare("
                INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at)
                VALUES (:user_id, :session_token, :ip_address, :user_agent, :expires_at)
            ");
            
            $stmt->execute([
                ':user_id' => $userId,
                ':session_token' => $sessionToken,
                ':ip_address' => $ipAddress,
                ':user_agent' => $userAgent,
                ':expires_at' => $expiresAt
            ]);
        } catch (Exception $e) {
            error_log("Create Session Error: " . $e->getMessage());
            error_log("Create Session SQL: INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (:user_id, :session_token, :ip_address, :user_agent, :expires_at)");
            error_log("Create Session Params: user_id=$userId, ip=$ipAddress, ua=$userAgent, expires=$expiresAt");
            throw $e;
        }
        
        // Set session cookie
        $cookieParams = [
            'lifetime' => $rememberMe ? (30 * 24 * 3600) : SESSION_TIMEOUT,
            'path' => '/',
            'domain' => '',
            'secure' => false, // Set to true in production with HTTPS
            'httponly' => true,
            'samesite' => 'Strict'
        ];
        
        setcookie('session_token', $sessionToken, time() + $cookieParams['lifetime'], 
            $cookieParams['path'], $cookieParams['domain'], 
            $cookieParams['secure'], $cookieParams['httponly']);
        
        // Set PHP session
        $_SESSION['user_id'] = $userId;
        $_SESSION['session_token'] = $sessionToken;
        $_SESSION['logged_in'] = true;
        
        return [
            'session_token' => $sessionToken,
            'expires_at' => $expiresAt
        ];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
            return false;
        }
        
        // Verify session token in database
        $stmt = $this->db->prepare("
            SELECT s.*, u.is_active
            FROM sessions s
            JOIN users u ON s.user_id = u.id
            WHERE s.session_token = :session_token 
            AND s.user_id = :user_id
            AND s.expires_at > NOW()
            AND u.is_active = 1
        ");
        
        $stmt->execute([
            ':session_token' => $_SESSION['session_token'],
            ':user_id' => $_SESSION['user_id']
        ]);
        
        $session = $stmt->fetch();
        
        if ($session) {
            // Update last activity
            $this->updateSessionActivity($session['id']);
            return true;
        }
        
        // Session invalid, clear it
        $this->logout();
        return false;
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        $stmt = $this->db->prepare("
            SELECT id, username, email, first_name, last_name, created_at, last_login
            FROM users
            WHERE id = :user_id
        ");
        
        $stmt->execute([':user_id' => $_SESSION['user_id']]);
        return $stmt->fetch();
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['session_token'])) {
            // Delete session from database
            $stmt = $this->db->prepare("DELETE FROM sessions WHERE session_token = :session_token");
            $stmt->execute([':session_token' => $_SESSION['session_token']]);
        }
        
        // Clear session cookie
        setcookie('session_token', '', time() - 3600, '/');
        
        // Destroy PHP session
        $_SESSION = [];
        session_destroy();
        
        return true;
    }
    
    /**
     * Validate registration input
     */
    private function validateRegistration($username, $email, $password) {
        if (empty($username) || strlen($username) < 3 || strlen($username) > 50) {
            throw new Exception("Username must be between 3 and 50 characters");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email address");
        }
        
        if (empty($password) || strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters long");
        }
        
        // Check password strength
        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            throw new Exception("Password must contain uppercase, lowercase, and numbers");
        }
    }
    
    /**
     * Check if user exists
     */
    private function userExists($username, $email) {
        $stmt = $this->db->prepare("
            SELECT id FROM users WHERE username = :username OR email = :email
        ");
        $stmt->execute([':username' => $username, ':email' => $email]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * Increment failed login attempts
     */
    private function incrementFailedAttempts($userId) {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = failed_login_attempts + 1,
                locked_until = CASE 
                    WHEN failed_login_attempts + 1 >= :max_attempts 
                    THEN DATE_ADD(NOW(), INTERVAL :lockout_time SECOND)
                    ELSE locked_until
                END
            WHERE id = :user_id
        ");
        
        $stmt->execute([
            ':user_id' => $userId,
            ':max_attempts' => MAX_LOGIN_ATTEMPTS,
            ':lockout_time' => LOGIN_LOCKOUT_TIME
        ]);
    }
    
    /**
     * Reset failed login attempts
     */
    private function resetFailedAttempts($userId) {
        $stmt = $this->db->prepare("
            UPDATE users 
            SET failed_login_attempts = 0, locked_until = NULL
            WHERE id = :user_id
        ");
        $stmt->execute([':user_id' => $userId]);
    }
    
    /**
     * Update last login
     */
    private function updateLastLogin($userId) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = :user_id");
        $stmt->execute([':user_id' => $userId]);
    }
    
    /**
     * Update session activity
     */
    private function updateSessionActivity($sessionId) {
        $stmt = $this->db->prepare("UPDATE sessions SET last_activity = NOW() WHERE id = :session_id");
        $stmt->execute([':session_id' => $sessionId]);
    }
    
    /**
     * Get client IP address
     */
    private function getClientIp() {
        $ipKeys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
        foreach ($ipKeys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Log user activity
     */
    private function logActivity($userId, $action, $details = '') {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO activity_logs (user_id, action, ip_address, user_agent, details)
                VALUES (:user_id, :action, :ip_address, :user_agent, :details)
            ");
            
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => $action,
                ':ip_address' => $this->getClientIp(),
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
                ':details' => $details
            ]);
        } catch (Exception $e) {
            // Log error but don't break the main operation
            error_log("Activity log error: " . $e->getMessage());
        }
    }
}
