<?php
/**
 * Auth Controller - Handles authentication operations
 */

require_once __DIR__ . '/../includes/config.php';

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        global $pdo;
        $this->userModel = new User($pdo);
    }
    
    /**
     * Handle user login
     */
    public function login($email, $password) {
        $user = $this->userModel->login($email, $password);
        
        if ($user) {
            // Log activity
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $this->userModel->logActivity($user['id'], 'login', 'User logged in', $ip);
            
            return ['success' => true, 'user' => $user];
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }
    
    /**
     * Handle user registration
     */
    public function register($name, $email, $password, $role = 'student') {
        // Check if email already exists
        $existingUser = $this->userModel->getByEmail($email);
        if ($existingUser) {
            return ['success' => false, 'message' => 'Email already registered'];
        }
        
        // Check password strength
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        $userId = $this->userModel->register($name, $email, $password, $role);
        
        if ($userId) {
            // Log activity
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $this->userModel->logActivity($userId, 'register', 'User registered', $ip);
            
            return ['success' => true, 'message' => 'Registration successful! Please login.'];
        }
        
        return ['success' => false, 'message' => 'Registration failed. Please try again.'];
    }
    
    /**
     * Handle logout
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $this->userModel->logActivity($_SESSION['user_id'], 'logout', 'User logged out', $ip);
        }
        
        session_destroy();
        return ['success' => true];
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Get current user
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['user_email'],
            'role' => $_SESSION['user_role'],
            'avatar' => $_SESSION['user_avatar']
        ];
    }
    
    /**
     * Require login - redirect if not logged in
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: ../auth/login.php');
            exit;
        }
    }
    
    /**
     * Require specific role - redirect if not authorized
     */
    public function requireRole($roles) {
        $this->requireLogin();
        
        if (!in_array($_SESSION['user_role'], (array)$roles)) {
            header('Location: ../error/403.php');
            exit;
        }
    }
    
    /**
     * Update user profile
     */
    public function updateProfile($userId, $data) {
        $result = $this->userModel->update($userId, $data);
        
        if ($result) {
            // Update session data
            if (isset($data['name'])) {
                $_SESSION['user_name'] = $data['name'];
            }
            if (isset($data['avatar'])) {
                $_SESSION['user_avatar'] = $data['avatar'];
            }
            
            return ['success' => true, 'message' => 'Profile updated successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to update profile'];
    }
    
    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        // Verify current password
        $user = $this->userModel->getById($userId);
        
        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Check new password strength
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }
        
        $result = $this->userModel->updatePassword($userId, $newPassword);
        
        if ($result) {
            $this->userModel->logActivity($userId, 'password_change', 'Password changed');
            return ['success' => true, 'message' => 'Password changed successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to change password'];
    }
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    $auth = new AuthController();
    header('Content-Type: application/json');
    
    session_start();
    switch ($_POST['action']) {
        case 'login':
            $result = $auth->login($_POST['email'], $_POST['password']);
            if ($result['success']) {
                $user = $result['user'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_avatar'] = $user['avatar'] ?? '';
                // Log activity already done in login method
                $result['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
            }
            echo json_encode($result);
            break;
            
        case 'check':
            echo json_encode([
                'loggedIn' => $auth->isLoggedIn(),
                'user' => $auth->getCurrentUser()
            ]);
            break;
            
        case 'register':
            $result = $auth->register($_POST['name'], $_POST['email'], $_POST['password'], $_POST['role'] ?? 'student');
            echo json_encode($result);
            break;
            
        case 'logout':
            $result = $auth->logout();
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
    exit;
}

