<?php
/**
 * Chat API Endpoint
 * Handles AJAX requests for Web GPT interactions
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$auth = new Auth();

// Check authentication
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Verify CSRF token
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['csrf_token']) || !Security::verifyCsrfToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

// Rate limiting
$user = $auth->getCurrentUser();
$ipAddress = Security::getClientIp();
if (!Security::checkRateLimit('chat_' . $user['id'] . '_' . $ipAddress, 60, 60)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many requests. Please slow down.']);
    exit;
}

// Get and validate message
$message = Security::sanitizeInput($input['message'] ?? '');

if (empty($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message is required']);
    exit;
}

// Additional security validation
if (!Security::validateSqlInput($message)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid message content']);
    exit;
}

// Limit message length to prevent DoS
if (strlen($message) > 10000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Message too long']);
    exit;
}

// Get conversation history if provided
$conversationHistory = $input['history'] ?? [];

// Get session ID if provided
$sessionId = isset($input['session_id']) ? (int)$input['session_id'] : null;

// Initialize ChatGPT
$chatGPT = new ChatGPT($user['id']);

// Send message
$result = $chatGPT->sendMessage($message, $conversationHistory, 'gpt-3.5-turbo', $user['id'], $sessionId);

if ($result['success']) {
    echo json_encode([
        'success' => true,
        'message' => $result['message'],
        'tokens_used' => $result['tokens_used'],
        'session_id' => $result['session_id'] ?? $sessionId
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $result['message']
    ]);
}
