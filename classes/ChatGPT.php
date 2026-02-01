<?php
/**
 * ChatGPT API Integration Class
 * Handles communication with OpenAI ChatGPT API
 */

class ChatGPT {
    private $db;
    private $apiKey;
    private $apiUrl;
    
    public function __construct($userId = null) {
        $this->db = Database::getInstance()->getConnection();
        $this->apiUrl = OPENAI_API_URL;
        
        // Get API key from user credentials or use default
        if ($userId) {
            $this->apiKey = $this->getUserApiKey($userId);
        }
        
        // Fallback to default API key from config
        if (empty($this->apiKey)) {
            $this->apiKey = OPENAI_API_KEY;
        }
    }
    
    /**
     * Send message to ChatGPT API
     */
    public function sendMessage($message, $conversationHistory = [], $model = 'gpt-3.5-turbo', $userId = null, $sessionId = null) {
        try {
            if (empty($this->apiKey)) {
                throw new Exception("ChatGPT API key is not configured");
            }
            
            // Prepare messages array
            $messages = [];
            
            // Add conversation history
            foreach ($conversationHistory as $history) {
                $messages[] = [
                    'role' => $history['role'],
                    'content' => $history['content']
                ];
            }
            
            // Add current message
            $messages[] = [
                'role' => 'user',
                'content' => $message
            ];
            
            // Prepare API request
            $data = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.7,
                'max_tokens' => 2000
            ];
            
            // Make API request
            $response = $this->makeApiRequest($data);
            
            if ($response['success']) {
                $assistantMessage = $response['data']['choices'][0]['message']['content'];
                $tokensUsed = $response['data']['usage']['total_tokens'] ?? 0;
                
                // Save to database if user is logged in
                $savedSessionId = null;
                if ($userId) {
                    $savedSessionId = $this->saveChatHistory($userId, $message, $assistantMessage, $model, $tokensUsed, $sessionId);
                }
                
                return [
                    'success' => true,
                    'message' => $assistantMessage,
                    'tokens_used' => $tokensUsed,
                    'session_id' => $savedSessionId
                ];
            } else {
                throw new Exception($response['message']);
            }
            
        } catch (Exception $e) {
            error_log("ChatGPT API Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to get response from ChatGPT: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Make API request to OpenAI
     */
    private function makeApiRequest($data) {
        $ch = curl_init($this->apiUrl);
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ];
        
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'message' => 'CURL Error: ' . $error
            ];
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMessage = $errorData['error']['message'] ?? 'Unknown API error';
            return [
                'success' => false,
                'message' => 'API Error: ' . $errorMessage
            ];
        }
        
        $responseData = json_decode($response, true);
        
        return [
            'success' => true,
            'data' => $responseData
        ];
    }
    
    /**
     * Get user's API key from database
     */
    private function getUserApiKey($userId) {
        $stmt = $this->db->prepare("
            SELECT api_key_encrypted 
            FROM api_credentials 
            WHERE user_id = :user_id AND is_active = 1
            ORDER BY created_at DESC
            LIMIT 1
        ");
        
        $stmt->execute([':user_id' => $userId]);
        $result = $stmt->fetch();
        
        if ($result) {
            $encryptedData = base64_decode($result['api_key_encrypted']);
            
            // Try AES-256-GCM decryption (new format)
            try {
                $encryptionKey = $this->getEncryptionKey();
                $ivLength = openssl_cipher_iv_length('AES-256-GCM');
                
                // Check if data is in new encrypted format (has IV + tag)
                if (strlen($encryptedData) > $ivLength + 16) {
                    $iv = substr($encryptedData, 0, $ivLength);
                    $tag = substr($encryptedData, $ivLength, 16);
                    $ciphertext = substr($encryptedData, $ivLength + 16);
                    
                    $decrypted = openssl_decrypt($ciphertext, 'AES-256-GCM', $encryptionKey, OPENSSL_RAW_DATA, $iv, $tag);
                    if ($decrypted !== false) {
                        // Extract API key from payload (format: apiKey|userId|timestamp)
                        $parts = explode('|', $decrypted);
                        if (count($parts) >= 1) {
                            return $parts[0]; // Return just the API key
                        }
                        return $decrypted; // Fallback for old format
                    }
                }
            } catch (Exception $e) {
                error_log("Decryption error: " . $e->getMessage());
            }
            
            // Fallback to old base64 format (backward compatibility)
            $decoded = base64_decode($result['api_key_encrypted'], true);
            if ($decoded !== false && strlen($decoded) > 0) {
                // Check if it looks like an API key (starts with sk-)
                if (strpos($decoded, 'sk-') === 0) {
                    return $decoded;
                }
            }
            
            return null;
        }
        
        return null;
    }
    
    /**
     * Get encryption key for API keys
     */
    private function getEncryptionKey() {
        $key = getenv('ENCRYPTION_KEY') ?: hash('sha256', 'webgpt_default_key_change_in_production');
        return substr($key, 0, 32); // AES-256 requires 32 bytes
    }
    
    /**
     * Save user's API key - Enhanced security
     */
    public function saveApiKey($userId, $apiKey) {
        try {
            // Validate API key format
            $validation = Security::validateApiKey($apiKey);
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'message' => $validation['message']
                ];
            }
            
            // Additional validation - check for SQL injection patterns
            if (!Security::validateSqlInput($apiKey)) {
                return [
                    'success' => false,
                    'message' => 'Invalid API key format'
                ];
            }
            
            // Encrypt API key using AES-256-GCM with additional security
            $encryptionKey = $this->getEncryptionKey();
            $ivLength = openssl_cipher_iv_length('AES-256-GCM');
            $iv = openssl_random_pseudo_bytes($ivLength);
            $tag = '';
            
            // Add timestamp and user ID to encryption payload for additional security
            $payload = $apiKey . '|' . $userId . '|' . time();
            
            $encrypted = openssl_encrypt($payload, 'AES-256-GCM', $encryptionKey, OPENSSL_RAW_DATA, $iv, $tag);
            if ($encrypted === false) {
                throw new Exception('Encryption failed');
            }
            
            $encryptedKey = base64_encode($iv . $tag . $encrypted);
            
            // Check if user already has an API key
            $stmt = $this->db->prepare("
                SELECT id FROM api_credentials WHERE user_id = :user_id AND is_active = 1
            ");
            $stmt->execute([':user_id' => $userId]);
            
            if ($stmt->fetch()) {
                // Update existing
                $stmt = $this->db->prepare("
                    UPDATE api_credentials 
                    SET api_key_encrypted = :api_key, updated_at = NOW()
                    WHERE user_id = :user_id AND is_active = 1
                ");
            } else {
                // Insert new
                $stmt = $this->db->prepare("
                    INSERT INTO api_credentials (user_id, api_key_encrypted)
                    VALUES (:user_id, :api_key)
                ");
            }
            
            $stmt->execute([
                ':user_id' => $userId,
                ':api_key' => $encryptedKey
            ]);
            
            // Update last used timestamp
            $updateStmt = $this->db->prepare("
                UPDATE api_credentials 
                SET last_used = NOW() 
                WHERE user_id = :user_id AND is_active = 1
            ");
            $updateStmt->execute([':user_id' => $userId]);
            
            return ['success' => true];
            
        } catch (Exception $e) {
            error_log("Save API Key Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to save API key'
            ];
        }
    }
    
    /**
     * Save chat history
     */
    private function saveChatHistory($userId, $userMessage, $assistantMessage, $model, $tokensUsed, $sessionId = null) {
        try {
            // Get or create active chat session
            if (!$sessionId) {
                $sessionId = $this->getOrCreateChatSession($userId, $userMessage);
            } else {
                // Ensure session exists and is active
                $stmt = $this->db->prepare("
                    SELECT id FROM chat_sessions 
                    WHERE id = :session_id AND user_id = :user_id
                ");
                $stmt->execute([
                    ':session_id' => $sessionId,
                    ':user_id' => $userId
                ]);
                $session = $stmt->fetch();
                
                if (!$session) {
                    // Session doesn't exist or doesn't belong to user, create new one
                    $sessionId = $this->getOrCreateChatSession($userId, $userMessage);
                } else {
                    // Update session timestamp and mark as active
                    $stmt = $this->db->prepare("
                        UPDATE chat_sessions 
                        SET updated_at = NOW(), is_active = 1
                        WHERE id = :session_id
                    ");
                    $stmt->execute([':session_id' => $sessionId]);
                }
            }
            
            // Save user message
            $stmt = $this->db->prepare("
                INSERT INTO chat_history (user_id, session_id, message, role, model, tokens_used)
                VALUES (:user_id, :session_id, :message, 'user', :model, 0)
            ");
            $userMessageResult = $stmt->execute([
                ':user_id' => $userId,
                ':session_id' => $sessionId,
                ':message' => $userMessage,
                ':model' => $model
            ]);
            
            if (!$userMessageResult) {
                error_log("Failed to save user message. Session ID: $sessionId, User ID: $userId");
            }
            
            // Save assistant response
            $stmt = $this->db->prepare("
                INSERT INTO chat_history (user_id, session_id, message, response, role, model, tokens_used)
                VALUES (:user_id, :session_id, :message, :response, 'assistant', :model, :tokens_used)
            ");
            $assistantMessageResult = $stmt->execute([
                ':user_id' => $userId,
                ':session_id' => $sessionId,
                ':message' => $userMessage,
                ':response' => $assistantMessage,
                ':model' => $model,
                ':tokens_used' => $tokensUsed
            ]);
            
            if (!$assistantMessageResult) {
                error_log("Failed to save assistant message. Session ID: $sessionId, User ID: $userId");
            }
            
            // Log successful save
            error_log("Chat history saved successfully. Session ID: $sessionId, User ID: $userId, Messages: 2");
            
            // Return session ID so frontend can update
            return $sessionId;
            
        } catch (Exception $e) {
            error_log("Save Chat History Error: " . $e->getMessage());
            error_log("Save Chat History Trace: " . $e->getTraceAsString());
            error_log("Save Chat History - User ID: " . $userId . ", Session ID: " . ($sessionId ?? 'null'));
            // Return null on error, but don't throw - we don't want to break the chat if history save fails
            return null;
        }
    }
    
    /**
     * Get or create active chat session
     */
    private function getOrCreateChatSession($userId, $userMessage = null) {
        $stmt = $this->db->prepare("
            SELECT id FROM chat_sessions 
            WHERE user_id = :user_id AND is_active = 1
            ORDER BY updated_at DESC
            LIMIT 1
        ");
        $stmt->execute([':user_id' => $userId]);
        $session = $stmt->fetch();
        
        if ($session) {
            return $session['id'];
        }
        
        // Create new session
        $title = 'New Chat';
        if ($userMessage) {
            $title = substr(trim($userMessage), 0, 50);
            if (empty($title)) {
                $title = 'New Chat';
            }
        }
        
        $stmt = $this->db->prepare("
            INSERT INTO chat_sessions (user_id, title, is_active)
            VALUES (:user_id, :title, 1)
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Get chat history for user
     */
    public function getChatHistory($userId, $sessionId = null, $limit = 50) {
        $sql = "
            SELECT id, message, response, role, model, tokens_used, created_at
            FROM chat_history
            WHERE user_id = :user_id
        ";
        
        $params = [':user_id' => $userId];
        
        if ($sessionId) {
            $sql .= " AND session_id = :session_id";
            $params[':session_id'] = $sessionId;
        }
        
        $sql .= " ORDER BY created_at ASC LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        if ($sessionId) {
            $stmt->bindValue(':session_id', $sessionId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        // Return in chronological order (oldest first)
        return $stmt->fetchAll();
    }
}
