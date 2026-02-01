<?php
/**
 * Settings Page
 * User settings and API key management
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
$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (Security::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        if (isset($_POST['action']) && $_POST['action'] === 'update_api_key') {
            $apiKey = Security::sanitizeInput($_POST['api_key'] ?? '');
            if (!empty($apiKey)) {
                $result = $chatGPT->saveApiKey($user['id'], $apiKey);
                $message = $result['success'] ? 'API key saved successfully!' : ($result['message'] ?? 'Failed to save API key');
                $messageType = $result['success'] ? 'success' : 'danger';
            }
        }
    }
}

$pageTitle = 'Settings';
include __DIR__ . '/includes/header.php';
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
                    <h1 class="m-0">Settings</h1>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <?php echo Security::escapeHtml($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- API Configuration -->
                <div class="col-md-6">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-key mr-2"></i>API Configuration</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <form method="POST">
                            <div class="card-body">
                                <input type="hidden" name="action" value="update_api_key">
                                <input type="hidden" name="csrf_token" value="<?php echo Security::generateCsrfToken(); ?>">
                                
                                <div class="form-group">
                                    <label for="api_key">OpenAI API Key</label>
                                    <input type="password" id="api_key" name="api_key" class="form-control" 
                                           placeholder="sk-..." style="font-family: monospace;">
                                    <small class="form-text text-muted">
                                        Enter your OpenAI API key. Get one from 
                                        <a href="https://platform.openai.com/api-keys" target="_blank">OpenAI Platform</a>.
                                        Your key is encrypted using <strong>AES-256-GCM</strong> and stored securely.
                                    </small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save mr-2"></i>Save API Key
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Account Information -->
                <div class="col-md-6">
                    <div class="card card-info card-outline">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-user mr-2"></i>Account Information</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <!-- Info Boxes -->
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
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-comments"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Total Messages</span>
                                            <span class="info-box-number"><?php echo number_format($totalMessages); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-folder"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Chat Sessions</span>
                                            <span class="info-box-number"><?php echo number_format($totalSessions); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="info-box">
                                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-chart-line"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text">Tokens Used</span>
                                            <span class="info-box-number"><?php echo number_format($totalTokens); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr>
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" class="form-control" value="<?php echo Security::escapeHtml($user['username']); ?>" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" class="form-control" value="<?php echo Security::escapeHtml($user['email']); ?>" disabled>
                            </div>
                            
                            <div class="form-group">
                                <label>Member Since</label>
                                <input type="text" class="form-control" value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled>
                            </div>
                            
                            <?php if ($user['last_login']): ?>
                            <div class="form-group">
                                <label>Last Login</label>
                                <input type="text" class="form-control" value="<?php echo date('M d, Y H:i', strtotime($user['last_login'])); ?>" disabled>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
