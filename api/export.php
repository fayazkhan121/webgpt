<?php
/**
 * Export Chat History
 * Exports chat history as JSON or TXT
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$db = Database::getInstance()->getConnection();
$format = $_GET['format'] ?? 'json';
$sessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : null;

try {
    $sql = "
        SELECT message, response, role, created_at
        FROM chat_history
        WHERE user_id = :user_id
    ";
    $params = [':user_id' => $user['id']];
    
    if ($sessionId) {
        $sql .= " AND session_id = :session_id";
        $params[':session_id'] = $sessionId;
    }
    
    $sql .= " ORDER BY created_at ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll();
    
    $filename = 'chat_history_' . date('Y-m-d_His') . '.' . $format;
    
    if ($format === 'json') {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo json_encode($messages, JSON_PRETTY_PRINT);
    } else {
        header('Content-Type: text/plain');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        foreach ($messages as $msg) {
            $role = strtoupper($msg['role']);
            $content = $msg['role'] === 'user' ? $msg['message'] : ($msg['response'] ?? $msg['message']);
            $date = date('Y-m-d H:i:s', strtotime($msg['created_at']));
            
            echo "[$date] $role: $content\n\n";
        }
    }
} catch (Exception $e) {
    header('Content-Type: text/plain');
    echo "Error exporting chat history: " . $e->getMessage();
}
