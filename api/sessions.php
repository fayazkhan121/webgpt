<?php
/**
 * Chat Sessions API
 * Handles chat session management
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user = $auth->getCurrentUser();
$db = Database::getInstance()->getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

try {
    switch ($method) {
        case 'GET':
            // Get all sessions
            $stmt = $db->prepare("
                SELECT s.id, s.title, s.created_at, s.updated_at,
                       COUNT(h.id) as message_count
                FROM chat_sessions s
                LEFT JOIN chat_history h ON s.id = h.session_id
                WHERE s.user_id = :user_id
                GROUP BY s.id
                ORDER BY s.updated_at DESC
                LIMIT 50
            ");
            $stmt->execute([':user_id' => $user['id']]);
            $sessions = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'sessions' => $sessions]);
            break;
            
        case 'POST':
            // Create new session
            if (!Security::verifyCsrfToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid security token');
            }
            
            $title = Security::sanitizeInput($input['title'] ?? 'New Chat');
            
            // Deactivate all other sessions
            $stmt = $db->prepare("UPDATE chat_sessions SET is_active = 0 WHERE user_id = :user_id");
            $stmt->execute([':user_id' => $user['id']]);
            
            // Create new session
            $stmt = $db->prepare("
                INSERT INTO chat_sessions (user_id, title, is_active)
                VALUES (:user_id, :title, 1)
            ");
            $stmt->execute([
                ':user_id' => $user['id'],
                ':title' => $title
            ]);
            
            $sessionId = $db->lastInsertId();
            
            echo json_encode(['success' => true, 'session_id' => $sessionId]);
            break;
            
        case 'PUT':
            // Update session title
            if (!Security::verifyCsrfToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid security token');
            }
            
            $sessionId = (int)($input['session_id'] ?? 0);
            $title = Security::sanitizeInput($input['title'] ?? '');
            
            $stmt = $db->prepare("
                UPDATE chat_sessions 
                SET title = :title 
                WHERE id = :session_id AND user_id = :user_id
            ");
            $stmt->execute([
                ':session_id' => $sessionId,
                ':title' => $title,
                ':user_id' => $user['id']
            ]);
            
            echo json_encode(['success' => true]);
            break;
            
        case 'DELETE':
            // Delete session
            if (!Security::verifyCsrfToken($input['csrf_token'] ?? '')) {
                throw new Exception('Invalid security token');
            }
            
            $sessionId = (int)($input['session_id'] ?? 0);
            
            $stmt = $db->prepare("
                DELETE FROM chat_sessions 
                WHERE id = :session_id AND user_id = :user_id
            ");
            $stmt->execute([
                ':session_id' => $sessionId,
                ':user_id' => $user['id']
            ]);
            
            echo json_encode(['success' => true]);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
