<?php
if (!isset($auth)) {
    require_once __DIR__ . '/../config/config.php';
    require_once __DIR__ . '/../config/database.php';
    $auth = new Auth();
}
$user = $auth->getCurrentUser();
?>
<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="dashboard.php" class="brand-link">
        <span class="brand-text font-weight-light"><?php echo APP_NAME; ?></span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel mt-3 pb-3 mb-3 d-flex">
            <div class="info">
                <a href="settings.php" class="d-block"><?php echo Security::escapeHtml($user['username']); ?></a>
            </div>
        </div>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                <li class="nav-item">
                    <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="chat.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'chat.php' ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-comments"></i>
                        <p>Chat</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="newChatBtn">
                        <i class="nav-icon fas fa-plus-circle text-success"></i>
                        <p>New Chat</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" class="nav-link" id="chatSessionsToggle">
                        <i class="nav-icon fas fa-history"></i>
                        <p>Chat History</p>
                        <i class="fas fa-angle-left right"></i>
                    </a>
                    <ul class="nav nav-treeview" id="chatSessionsList" style="display: none;">
                        <?php
                        if (isset($sidebarChatSessions) && !empty($sidebarChatSessions)):
                            foreach ($sidebarChatSessions as $session):
                                $isActive = isset($sidebarCurrentSessionId) && $sidebarCurrentSessionId == $session['id'];
                        ?>
                        <li class="nav-item">
                            <a href="chat.php?session_id=<?php echo $session['id']; ?>" 
                               class="nav-link <?php echo $isActive ? 'active' : ''; ?>">
                                <i class="far fa-circle nav-icon"></i>
                                <p><?php echo Security::escapeHtml($session['title'] ?: 'Untitled'); ?></p>
                                <span class="badge badge-info right"><?php echo $session['message_count']; ?></span>
                            </a>
                        </li>
                        <?php
                            endforeach;
                        else:
                        ?>
                        <li class="nav-item">
                            <span class="nav-link text-muted">No chats yet</span>
                        </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <li class="nav-item">
                    <a href="settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-cog"></i>
                        <p>Settings</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="nav-link">
                        <i class="nav-icon fas fa-sign-out-alt"></i>
                        <p>Logout</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>
