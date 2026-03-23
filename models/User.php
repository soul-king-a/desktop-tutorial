<?php
/**
 * User Model - Handles all user-related database operations
 */

class User {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Authenticate user with email and password
     */
    public function login($email, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }
    
    /**
     * Register a new user
     */
    public function register($name, $email, $password, $role = 'student') {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $this->pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashedPassword, $role]);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user by email
     */
    public function getByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all users with optional filters
     */
    public function getAll($role = null, $status = null) {
        $sql = "SELECT * FROM users WHERE 1=1";
        $params = [];
        
        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }
        
        if ($status) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all students
     */
    public function getStudents() {
        return $this->getAll('student');
    }
    
    /**
     * Get all tutors
     */
    public function getTutors() {
        return $this->getAll('tutor');
    }
    
    /**
     * Update user information
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];
        
        foreach ($data as $key => $value) {
            if (in_array($key, ['name', 'email', 'phone', 'bio', 'avatar', 'status'])) {
                $fields[] = "$key = ?";
                $params[] = $value;
            }
        }
        
        if (empty($fields)) return false;
        
        $params[] = $id;
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Update password
     */
    public function updatePassword($id, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([$hashedPassword, $id]);
    }
    
    /**
     * Change password with verification
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = $this->getById($userId);
        
        if (!$user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        if (!password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        if (strlen($newPassword) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }
        
        $result = $this->updatePassword($userId, $newPassword);
        
        if ($result) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        }
        
        return ['success' => false, 'message' => 'Failed to change password'];
    }
    
    /**
     * Delete user
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Get user's enrolled subjects
     */
    public function getEnrolledSubjects($userId) {
        $stmt = $this->pdo->prepare("
            SELECT s.* FROM subjects s
            JOIN user_subjects us ON s.id = us.subject_id
            WHERE us.user_id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Enroll user in a subject (auto-assigns tutors)
     */
    public function enrollInSubject($userId, $subjectId) {
        $result = false;
        try {
            $stmt = $this->pdo->prepare("INSERT IGNORE INTO user_subjects (user_id, subject_id) VALUES (?, ?)");
            $result = $stmt->execute([$userId, $subjectId]);
            
            if ($result) {
                // Auto-assign to tutors teaching this course
                require_once dirname(__DIR__) . '/services/AssignmentService.php';
                require_once dirname(__DIR__) . '/services/Database.php';
                $db = new Database("mysql:host=localhost;dbname=tutora", "root", "vikinganson");
                $assignmentService = new AssignmentService($db);
                $assignmentService->autoAssignCourseEnrollment($userId, $subjectId);
            }
        } catch (PDOException $e) {
            error_log("Enrollment error: " . $e->getMessage());
            return false;
        }
        return $result;
    }
    
    /**
     * Unenroll user from a subject
     */
    public function unenrollFromSubject($userId, $subjectId) {
        $stmt = $this->pdo->prepare("DELETE FROM user_subjects WHERE user_id = ? AND subject_id = ?");
        return $stmt->execute([$userId, $subjectId]);
    }
    
    /**
     * Get user's upcoming sessions
     */
    public function getUpcomingSessions($userId, $role = 'student') {
        if ($role === 'tutor') {
            $stmt = $this->pdo->prepare("
                SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color
                FROM sessions s
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.tutor_id = ? AND s.date_time > NOW() AND s.status = 'scheduled'
                ORDER BY s.date_time ASC
            ");
        } else {
            $stmt = $this->pdo->prepare("
                SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color,
                       u.name as tutor_name
                FROM sessions s
                JOIN subjects sub ON s.subject_id = sub.id
                JOIN users u ON s.tutor_id = u.id
                JOIN session_students ss ON s.id = ss.session_id
                WHERE ss.student_id = ? AND s.date_time > NOW() AND s.status = 'scheduled'
                ORDER BY s.date_time ASC
            ");
        }
        
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user's session history
     */
    public function getSessionHistory($userId, $role = 'student') {
        if ($role === 'tutor') {
            $stmt = $this->pdo->prepare("
                SELECT s.*, sub.name as subject_name
                FROM sessions s
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE s.tutor_id = ? AND (s.status = 'completed' OR s.date_time < NOW())
                ORDER BY s.date_time DESC
            ");
        } else {
            $stmt = $this->pdo->prepare("
                SELECT s.*, sub.name as subject_name
                FROM sessions s
                JOIN session_students ss ON s.id = ss.session_id
                JOIN subjects sub ON s.subject_id = sub.id
                WHERE ss.student_id = ? AND (s.status = 'completed' OR s.date_time < NOW())
                ORDER BY s.date_time DESC
            ");
        }
        
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get user's attendance rate
     */
    public function getAttendanceRate($userId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
            FROM attendance
            WHERE student_id = ?
        ");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            return round(($result['present'] / $result['total']) * 100);
        }
        return 0;
    }
    
    /**
     * Get user's total learning hours
     */
    public function getTotalHours($userId) {
        $stmt = $this->pdo->prepare("SELECT SUM(duration) as total FROM attendance WHERE student_id = ? AND status = 'present'");
        $stmt->execute([$userId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return round(($result['total'] ?? 0) / 60, 1);
    }
    
    /**
     * Get statistics for admin dashboard
     */
    public function getStats() {
        $stats = [];
        
        // Total users
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users");
        $stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total students
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
        $stats['total_students'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Total tutors
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'tutor'");
        $stats['total_tutors'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Active users (last 30 days)
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM users WHERE created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stats['new_users_30_days'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return $stats;
    }
    
    /**
     * Log activity
     */
    public function logActivity($userId, $action, $description = '', $ipAddress = null) {
        $stmt = $this->pdo->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$userId, $action, $description, $ipAddress]);
    }
}

