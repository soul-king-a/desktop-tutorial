<?php
session_start();

if (isset($_SESSION['user_id'])) {
    // Log the logout activity
    require_once __DIR__ . '/includes/config.php';
    require_once __DIR__ . '/models/User.php';
    
    $userModel = new User($pdo);
    $userModel->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
}

// Destroy session
session_destroy();

// Redirect to login
header('Location: index.php');
exit;

