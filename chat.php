<?php
/**
 * Chat Interface
 * Dedicated chat page for Web GPT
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

// Get current session ID from URL
$currentSessionId = isset($_GET['session_id']) ? (int)$_GET['session_id'] : null;

// If no session ID provided, get the most recent active session (don't create new one automatically)
if (!$currentSessionId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT id FROM chat_sessions 
        WHERE user_id = :user_id
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $stmt->execute([':user_id' => $user['id']]);
    $session = $stmt->fetch();
    
    if ($session) {
        $currentSessionId = $session['id'];
    }
    // If no session exists, $currentSessionId will remain null and no history will be shown
}

// Get chat history for current session
$chatHistory = [];
if ($currentSessionId) {
    $chatHistory = $chatGPT->getChatHistory($user['id'], $currentSessionId, 100);
    // Debug: Log if history is empty
    if (empty($chatHistory)) {
        error_log("No chat history found for session ID: $currentSessionId, User ID: " . $user['id']);
    } else {
        error_log("Loaded " . count($chatHistory) . " messages for session ID: $currentSessionId");
    }
}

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

$pageTitle = 'Chat';
include __DIR__ . '/includes/header.php';
// Pass variables to sidebar
$sidebarChatSessions = $chatSessions;
$sidebarCurrentSessionId = $currentSessionId;
include __DIR__ . '/includes/sidebar.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper" style="background: #f4f6f9;">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"><i class="fas fa-comments mr-2"></i>Chat</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Chat</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <!-- Chat Interface -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline direct-chat direct-chat-primary" style="height: calc(100vh - 200px); display: flex; flex-direction: column;">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-comments mr-2"></i>Web GPT Chat
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" id="searchBtn" title="Search">
                                    <i class="fas fa-search"></i>
                                </button>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-tool" id="exportBtn" title="Export">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <button type="button" class="btn btn-tool" id="clearChatBtn" title="Clear">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body" style="padding: 0; display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                            <div class="direct-chat-messages chat-messages" id="chatMessages" style="flex: 1; overflow-y: auto; min-height: 0; padding: 1rem; background: #f4f6f9;">
                                <?php if (empty($chatHistory)): ?>
                                    <div class="welcome-message">
                                        <h2>Welcome to Web GPT</h2>
                                        <p>Start a conversation by typing a message below.</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($chatHistory as $message): ?>
                                        <div class="direct-chat-msg <?php echo $message['role'] === 'user' ? 'right' : ''; ?>">
                                            <div class="direct-chat-infos clearfix">
                                                <span class="direct-chat-name float-<?php echo $message['role'] === 'user' ? 'right' : 'left'; ?>">
                                                    <?php echo $message['role'] === 'user' ? Security::escapeHtml($user['username']) : 'Web GPT'; ?>
                                                </span>
                                                <span class="direct-chat-timestamp float-<?php echo $message['role'] === 'user' ? 'left' : 'right'; ?>">
                                                    <?php echo date('M d, Y H:i', strtotime($message['created_at'])); ?>
                                                </span>
                                            </div>
                                            <img class="direct-chat-img" src="assets/img/<?php echo $message['role'] === 'user' ? 'user.png' : 'bot.png'; ?>" alt="message user image" onerror="this.style.display='none'">
                                            <div class="direct-chat-text message-content">
                                                <?php if ($message['role'] === 'user'): ?>
                                                    <?php echo nl2br(Security::escapeHtml($message['message'])); ?>
                                                <?php else: ?>
                                                    <?php echo nl2br(Security::escapeHtml($message['response'] ?? $message['message'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Search Bar (hidden by default) -->
                            <div id="searchBar" class="p-2" style="display: none; background: #fff; border-top: 1px solid #dee2e6;">
                                <div class="input-group">
                                    <input type="text" id="searchInput" class="form-control" placeholder="Search messages...">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-default" id="closeSearchBtn">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer" style="flex-shrink: 0; background: #fff; border-top: 1px solid #dee2e6;">
                                <form id="chatForm" class="chat-form">
                                    <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <button type="button" class="btn btn-info" id="promptsToggle" title="Quick Prompts" data-toggle="modal" data-target="#promptsModal">
                                                <i class="fas fa-lightbulb"></i>
                                            </button>
                                        </div>
                                        <textarea 
                                            id="messageInput" 
                                            name="message" 
                                            class="form-control" 
                                            placeholder="Type your message here..." 
                                            rows="1"
                                            required></textarea>
                                        <div class="input-group-append">
                                            <button type="submit" class="btn btn-primary" id="sendBtn">
                                                <i class="fas fa-paper-plane"></i> Send
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row mt-2">
                                        <div class="col-sm-6">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle"></i> 
                                                Your conversations are saved automatically
                                            </small>
                                        </div>
                                        <div class="col-sm-6 text-right">
                                            <small class="text-muted" id="charCount">0 / 10000 characters</small>
                                        </div>
                                    </div>
                                    <input type="hidden" id="currentSessionId" name="currentSessionId" value="<?php echo $currentSessionId ? $currentSessionId : ''; ?>">
                                    <?php if ($currentSessionId): ?>
                                    <script>
                                        console.log('Current Session ID:', <?php echo $currentSessionId; ?>);
                                    </script>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Quick Prompts Modal -->
<div class="modal fade" id="promptsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info">
                <h4 class="modal-title"><i class="fas fa-lightbulb mr-2"></i>Quick Prompts</h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-3">Click a prompt to insert it into your message:</p>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-lightbulb fa-2x text-primary mb-2"></i>
                                <h5>Explain Simply</h5>
                                <p class="text-muted small">Get simple explanations</p>
                                <button type="button" class="btn btn-primary btn-sm prompt-btn" data-prompt="Explain this in simple terms">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-success">
                            <div class="card-body text-center">
                                <i class="fas fa-code fa-2x text-success mb-2"></i>
                                <h5>Write Code</h5>
                                <p class="text-muted small">Generate code snippets</p>
                                <button type="button" class="btn btn-success btn-sm prompt-btn" data-prompt="Write code for">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-warning">
                            <div class="card-body text-center">
                                <i class="fas fa-file-alt fa-2x text-warning mb-2"></i>
                                <h5>Summarize</h5>
                                <p class="text-muted small">Create summaries</p>
                                <button type="button" class="btn btn-warning btn-sm prompt-btn" data-prompt="Summarize">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-info">
                            <div class="card-body text-center">
                                <i class="fas fa-language fa-2x text-info mb-2"></i>
                                <h5>Translate</h5>
                                <p class="text-muted small">Translate text</p>
                                <button type="button" class="btn btn-info btn-sm prompt-btn" data-prompt="Translate to">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-danger">
                            <div class="card-body text-center">
                                <i class="fas fa-bug fa-2x text-danger mb-2"></i>
                                <h5>Debug Code</h5>
                                <p class="text-muted small">Fix code issues</p>
                                <button type="button" class="btn btn-danger btn-sm prompt-btn" data-prompt="Debug this code">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card card-outline card-secondary">
                            <div class="card-body text-center">
                                <i class="fas fa-graduation-cap fa-2x text-secondary mb-2"></i>
                                <h5>Create Tutorial</h5>
                                <p class="text-muted small">Generate tutorials</p>
                                <button type="button" class="btn btn-secondary btn-sm prompt-btn" data-prompt="Create a tutorial about">
                                    Use Prompt
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="assets/js/markdown.js"></script>
<script src="assets/js/chat.js"></script>
<script src="assets/js/advanced-features.js"></script>

<script>
// Character counter - ensure it works after all scripts load
$(document).ready(function() {
    function updateCharCount() {
        var messageInput = $('#messageInput');
        var charCount = $('#charCount');
        
        if (messageInput.length && charCount.length) {
            var length = messageInput.val().length;
            charCount.text(length + ' / 10000 characters');
            if (length > 9000) {
                charCount.removeClass('text-muted').addClass('text-danger');
            } else {
                charCount.removeClass('text-danger').addClass('text-muted');
            }
        }
    }
    
    // Initialize on load
    updateCharCount();
    
    // Update on input
    $(document).on('input keyup paste', '#messageInput', function() {
        updateCharCount();
    });
    
    // Also update when form is cleared
    $('#chatForm').on('submit', function() {
        setTimeout(function() {
            updateCharCount();
        }, 100);
    });
});
</script>
