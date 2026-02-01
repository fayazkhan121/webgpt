<?php
/**
 * Main Entry Point
 * Redirects to login or dashboard based on authentication status
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';

$auth = new Auth();

if ($auth->isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
} else {
    header('Location: login.php');
    exit;
}
