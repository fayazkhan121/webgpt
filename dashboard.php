<?php
/**
 * Dashboard / Chat Interface
 * Main application interface for Web GPT
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$auth = new Auth();

// Check authentication
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user = $auth->getCurrentUser();
$chatGPT = new ChatGPT($user['id']);

// Handle API key update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_api_key') {
    if (Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $apiKey = Security::sanitizeInput($_POST['api_key'] ?? '');
        if (!empty($apiKey)) {
            $result = $chatGPT->saveApiKey($user['id'], $apiKey);
            $apiKeyMessage = $result['success'] ? 'API key saved successfully' : 'Failed to save API key';
        }
    }
}

// Get current session ID from URL
$currentSessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : null;

// Get chat history for current session
$chatHistory = $chatGPT->getChatHistory($user['id'], $currentSessionId, 100);

// Get all chat sessions for sidebar
$db = Database::getInstance()->getConnection();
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
$chatSessions = $stmt->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/includes/header.php';
// Pass variables to sidebar
$sidebarChatSessions = $chatSessions;
$sidebarCurrentSessionId = $currentSessionId;
include __DIR__ . '/includes/sidebar.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-tachometer-alt mr-2"></i>Dashboard</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                        <li class="breadcrumb-item active">Dashboard</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Statistics Row -->
            <div class="row mb-3">
                <?php
                $db = Database::getInstance()->getConnection();
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM chat_history WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $totalMessages = $stmt->fetch()['total'];
                
                $stmt = $db->prepare("SELECT COUNT(*) as total FROM chat_sessions WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $totalSessions = $stmt->fetch()['total'];
                
                $stmt = $db->prepare("SELECT SUM(tokens_used) as total FROM chat_history WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $totalTokens = $stmt->fetch()['total'] ?? 0;
                ?>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?php echo number_format($totalMessages); ?></h3>
                            <p>Total Messages</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-comments"></i>
                        </div>
                        <a href="chat.php" class="small-box-footer">
                            Go to Chat <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?php echo number_format($totalSessions); ?></h3>
                            <p>Chat Sessions</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-folder"></i>
                        </div>
                        <a href="chat.php" class="small-box-footer">
                            View Chats <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?php echo number_format($totalTokens); ?></h3>
                            <p>Tokens Used</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <a href="settings.php" class="small-box-footer">
                            View Details <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
                
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?php 
                                $db = Database::getInstance()->getConnection();
                                $stmt = $db->prepare("SELECT COUNT(*) as total FROM api_credentials WHERE user_id = ? AND is_active = 1");
                                $stmt->execute([$user['id']]);
                                $hasKey = $stmt->fetch()['total'] > 0;
                                echo $hasKey ? '✓' : '✗'; 
                            ?></h3>
                            <p>API Key Status</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <a href="settings.php" class="small-box-footer">
                            Configure <i class="fas fa-arrow-circle-right"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="row">
                <div class="col-md-6">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-comments mr-2"></i>Quick Actions</h3>
                        </div>
                        <div class="card-body">
                            <a href="chat.php" class="btn btn-primary btn-lg btn-block mb-2">
                                <i class="fas fa-comments mr-2"></i>Start New Chat
                            </a>
                            <a href="settings.php" class="btn btn-info btn-lg btn-block">
                                <i class="fas fa-cog mr-2"></i>Settings
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card card-success card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-info-circle mr-2"></i>Information</h3>
                        </div>
                        <div class="card-body">
                            <p><strong>Welcome to Web GPT Dashboard!</strong></p>
                            <p>Use the chat interface to interact with AI. All your conversations are saved automatically.</p>
                            <p class="mb-0"><small class="text-muted">Make sure your API key is configured in Settings.</small></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
