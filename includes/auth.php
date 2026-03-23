<?php
/**
 * Central Authentication Helper
 * Session-based authentication functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data from session
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
        'avatar' => $_SESSION['user_avatar'] ?? ''
    ];
}

/**
 * Require login - redirect if not authenticated
 */
function requireLogin($redirect = '../index.php') {
    if (!isLoggedIn()) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Require specific role(s) - redirect if not authorized
 */
function requireRole($roles, $redirect = '../error/403.php') {
    requireLogin();
    
    $userRole = $_SESSION['user_role'] ?? '';
    if (!in_array($userRole, (array)$roles)) {
        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Logout user
 */
function logout() {
    if (isset($_SESSION['user_id'])) {
        // Log activity if User model available
        // require_once 'config.php';
        // require_once 'models/User.php';
        // $userModel = new User($pdo);
        // $userModel->logActivity($_SESSION['user_id'], 'logout', 'User logged out');
    }
    session_destroy();
    header('Location: ../index.php');
    exit;
}

