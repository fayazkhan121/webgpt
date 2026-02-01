<?php
/**
 * Debug script to check chat history saving
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$auth = new Auth();

if (!$auth->isLoggedIn()) {
    die('Not logged in');
}

$user = $auth->getCurrentUser();
$db = Database::getInstance()->getConnection();

echo "<h2>Debug Chat History</h2>";
echo "<h3>User ID: " . $user['id'] . "</h3>";

// Check sessions
echo "<h4>Sessions:</h4>";
$stmt = $db->prepare("SELECT * FROM chat_sessions WHERE user_id = ? ORDER BY updated_at DESC LIMIT 10");
$stmt->execute([$user['id']]);
$sessions = $stmt->fetchAll();
echo "<pre>";
print_r($sessions);
echo "</pre>";

// Check chat history
echo "<h4>Chat History (Last 10):</h4>";
$stmt = $db->prepare("SELECT * FROM chat_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$user['id']]);
$history = $stmt->fetchAll();
echo "<pre>";
print_r($history);
echo "</pre>";

// Check if tables exist
echo "<h4>Table Check:</h4>";
$tables = ['chat_sessions', 'chat_history'];
foreach ($tables as $table) {
    try {
        $stmt = $db->query("SHOW TABLES LIKE '$table'");
        $exists = $stmt->rowCount() > 0;
        echo "$table: " . ($exists ? "EXISTS" : "MISSING") . "<br>";
    } catch (Exception $e) {
        echo "$table: ERROR - " . $e->getMessage() . "<br>";
    }
}
