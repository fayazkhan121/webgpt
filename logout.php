<?php
/**
 * Logout Handler
 * Handles user logout and session cleanup
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$auth = new Auth();
$auth->logout();

header('Location: login.php');
exit;
