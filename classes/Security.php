<?php
/**
 * Security Class
 * Handles CSRF protection, input validation, and security utilities
 */

class Security {
    
    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }
    
    /**
     * Verify CSRF token
     */
    public static function verifyCsrfToken($token) {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }
    
    /**
     * Sanitize input - Enhanced security
     */
    public static function sanitizeInput($input) {
        if (is_array($input)) {
            return array_map([self::class, 'sanitizeInput'], $input);
        }
        
        // Remove null bytes and control characters
        $input = str_replace([chr(0), "\r"], '', $input);
        
        // Remove potentially dangerous characters
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // Trim whitespace
        $input = trim($input);
        
        // Limit length to prevent DoS
        if (strlen($input) > 10000) {
            $input = substr($input, 0, 10000);
        }
        
        // Convert special characters to HTML entities
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8', false);
        
        return $input;
    }
    
    /**
     * Validate and sanitize API key format
     */
    public static function validateApiKey($apiKey) {
        $apiKey = trim($apiKey);
        
        // OpenAI API keys start with sk- and are 51 characters
        if (strlen($apiKey) < 20 || strlen($apiKey) > 200) {
            return ['valid' => false, 'message' => 'Invalid API key length'];
        }
        
        // Check for valid characters (alphanumeric, dashes, underscores)
        if (!preg_match('/^[a-zA-Z0-9\-_]+$/', $apiKey)) {
            return ['valid' => false, 'message' => 'API key contains invalid characters'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Encrypt sensitive data
     */
    public static function encryptData($data, $key = null) {
        if ($key === null) {
            $key = getenv('ENCRYPTION_KEY') ?: hash('sha256', 'webgpt_default_key_change_in_production');
            $key = substr($key, 0, 32);
        }
        
        $ivLength = openssl_cipher_iv_length('AES-256-GCM');
        $iv = openssl_random_pseudo_bytes($ivLength);
        $tag = '';
        
        $encrypted = openssl_encrypt($data, 'AES-256-GCM', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false) {
            return false;
        }
        
        return base64_encode($iv . $tag . $encrypted);
    }
    
    /**
     * Decrypt sensitive data
     */
    public static function decryptData($encryptedData, $key = null) {
        if ($key === null) {
            $key = getenv('ENCRYPTION_KEY') ?: hash('sha256', 'webgpt_default_key_change_in_production');
            $key = substr($key, 0, 32);
        }
        
        $data = base64_decode($encryptedData);
        if ($data === false) {
            return false;
        }
        
        $ivLength = openssl_cipher_iv_length('AES-256-GCM');
        if (strlen($data) < $ivLength + 16) {
            return false;
        }
        
        $iv = substr($data, 0, $ivLength);
        $tag = substr($data, $ivLength, 16);
        $ciphertext = substr($data, $ivLength + 16);
        
        $decrypted = openssl_decrypt($ciphertext, 'AES-256-GCM', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $decrypted !== false ? $decrypted : false;
    }
    
    /**
     * Generate secure token with expiration
     */
    public static function generateSecureToken($length = 32, $expiration = 3600) {
        $token = bin2hex(random_bytes($length / 2));
        $expires = time() + $expiration;
        $data = $token . '|' . $expires;
        return base64_encode($data);
    }
    
    /**
     * Verify secure token
     */
    public static function verifySecureToken($token) {
        $data = base64_decode($token);
        if ($data === false) {
            return false;
        }
        
        $parts = explode('|', $data);
        if (count($parts) !== 2) {
            return false;
        }
        
        $expires = (int)$parts[1];
        return $expires > time();
    }
    
    /**
     * Validate input against SQL injection patterns
     */
    public static function validateSqlInput($input) {
        $dangerous = ['union', 'select', 'insert', 'update', 'delete', 'drop', 'create', 'alter', 'exec', 'execute'];
        $inputLower = strtolower($input);
        
        foreach ($dangerous as $pattern) {
            if (strpos($inputLower, $pattern) !== false) {
                // Check if it's part of a SQL statement (has spaces or special chars around it)
                if (preg_match('/\b' . preg_quote($pattern, '/') . '\b/i', $input)) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Validate email
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate password strength
     */
    public static function validatePassword($password) {
        if (strlen($password) < 8) {
            return ['valid' => false, 'message' => 'Password must be at least 8 characters'];
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one uppercase letter'];
        }
        
        if (!preg_match('/[a-z]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one lowercase letter'];
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            return ['valid' => false, 'message' => 'Password must contain at least one number'];
        }
        
        return ['valid' => true];
    }
    
    /**
     * Rate limiting check
     */
    public static function checkRateLimit($key, $maxRequests = 10, $timeWindow = 60) {
        $cacheFile = __DIR__ . '/../cache/ratelimit_' . md5($key) . '.txt';
        $cacheDir = dirname($cacheFile);
        
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0755, true);
        }
        
        $now = time();
        $requests = [];
        
        if (file_exists($cacheFile)) {
            $data = file_get_contents($cacheFile);
            $requests = json_decode($data, true) ?: [];
        }
        
        // Remove old requests outside time window
        $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        });
        
        if (count($requests) >= $maxRequests) {
            return false;
        }
        
        // Add current request
        $requests[] = $now;
        file_put_contents($cacheFile, json_encode($requests));
        
        return true;
    }
    
    /**
     * Get client IP address
     */
    public static function getClientIp() {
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
     * Escape output for HTML
     */
    public static function escapeHtml($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate secure random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
}
