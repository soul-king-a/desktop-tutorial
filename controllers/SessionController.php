<?php
/**
 * Session Controller - Handles session operations
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Attendance.php';

class SessionController {
    private $sessionModel;
    private $userModel;
    private $attendanceModel;
    
    public function __construct() {
        global $pdo;
        $this->sessionModel = new Session($pdo);
        $this->userModel = new User($pdo);
        $this->attendanceModel = new Attendance($pdo);
    }
    
    /**
     * Create a new session
     */
    public function create($data, $tutorId) {
        $data['tutor_id'] = $tutorId;
        
        // Generate meeting link if not provided
        if (empty($data['meeting_link'])) {
            $platform = $data['meeting_platform'] ?? 'jitsi';
        }
        
        $sessionId = $this->sessionModel->create($data);
        
        if ($sessionId) {
            // Create notification for enrolled students (if any)
            return ['success' => true, 'session_id' => $sessionId];
        }
        
        return ['success' => false, 'message' => 'Failed to create session'];
    }
    
    /**
     * Get session by ID
     */
    public function getSession($id) {
        return $this->sessionModel->getById($id);
    }
    
    /**
     * Get upcoming sessions for student
     */
    public function getUpcomingForStudent($studentId) {
        return $this->sessionModel->getUpcomingForStudent($studentId);
    }
    
    /**
     * Get upcoming sessions for tutor
     */
    public function getUpcomingForTutor($tutorId) {
        return $this->sessionModel->getUpcomingForTutor($tutorId);
    }
    
    /**
     * Get session history
     */
    public function getHistory($userId, $role) {
        return $this->sessionModel->getHistory($userId, $role);
    }
    
    /**
     * Enroll student in session
     */
    public function enrollStudent($sessionId, $studentId) {
        // Check if already enrolled
        if ($this->sessionModel->isEnrolled($sessionId, $studentId)) {
            return ['success' => false, 'message' => 'Already enrolled in this session'];
        }
        
        $result = $this->sessionModel->enrollStudent($sessionId, $studentId);
        
        if ($result) {
            return ['success' => true, 'message' => 'Successfully enrolled in session'];
        }
        
        return ['success' => false, 'message' => 'Failed to enroll. Session may be full.'];
    }
    
    /**
     * Unenroll student from session
     */
    public function unenrollStudent($sessionId, $studentId) {
        $result = $this->sessionModel->unenrollStudent($sessionId, $studentId);
        
        if ($result) {
            return ['success' => true, 'message' => 'Successfully unenrolled from session'];
        }
        
        return ['success' => false, 'message' => 'Failed to unenroll'];
    }
    
    /**
     * Get enrolled students
     */
    public function getEnrolledStudents($sessionId) {
        return $this->sessionModel->getEnrolledStudents($sessionId);
    }
    
    /**
     * Join session (record attendance)
     */
    public function joinSession($sessionId, $studentId) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session) {
            return ['success' => false, 'message' => 'Session not found'];
        }
        
        if (!in_array($session['status'], ['scheduled', 'live'])) {
            return ['success' => false, 'message' => 'Session is not available'];
        }
        
        // Check if enrolled
        if (!$this->sessionModel->isEnrolled($sessionId, $studentId)) {
            return ['success' => false, 'message' => 'Not enrolled in this session'];
        }
        
        // Record attendance
        $this->attendanceModel->markPresent($sessionId, $studentId);
        
        return ['success' => true, 'meeting_link' => $session['meeting_link']];
    }
    
    /**
     * Start session (tutor)
     */
    public function startSession($sessionId, $tutorId) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session || $session['tutor_id'] != $tutorId) {
            return ['success' => false, 'message' => 'Unauthorized or session not found'];
        }
        
        // Generate MiroTalk meeting link if not exists
        if (empty($session['meeting_link'])) {
            $meetingLink = $this->sessionModel->generateMeetingLink($sessionId, 'mirotalk');
            $this->sessionModel->update($sessionId, ['meeting_link' => $meetingLink]);
            $session['meeting_link'] = $meetingLink;
        }
        
        $this->sessionModel->startSession($sessionId);
        
        return ['success' => true, 'meeting_link' => $session['meeting_link']];
    }
    
    /**
     * End session (tutor)
     */
    public function endSession($sessionId, $tutorId) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session || $session['tutor_id'] != $tutorId) {
            return ['success' => false, 'message' => 'Unauthorized or session not found'];
        }
        
        $this->sessionModel->endSession($sessionId);
        
        return ['success' => true, 'message' => 'Session ended successfully'];
    }
    
    /**
     * Cancel session
     */
    public function cancelSession($sessionId, $tutorId) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session || $session['tutor_id'] != $tutorId) {
            return ['success' => false, 'message' => 'Unauthorized or session not found'];
        }
        
        $this->sessionModel->cancelSession($sessionId);
        
        return ['success' => true, 'message' => 'Session cancelled'];
    }
    
    /**
     * Get all sessions (admin)
     */
    public function getAllSessions($filters = []) {
        return $this->sessionModel->getAll($filters);
    }
    
    /**
     * Update session
     */
    public function updateSession($sessionId, $tutorId, $data) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session || $session['tutor_id'] != $tutorId) {
            return ['success' => false, 'message' => 'Unauthorized or session not found'];
        }
        
        $result = $this->sessionModel->update($sessionId, $data);
        
        if ($result) {
            return ['success' => true, 'message' => 'Session updated'];
        }
        
        return ['success' => false, 'message' => 'Failed to update session'];
    }
    
    /**
     * Delete session
     */
    public function deleteSession($sessionId, $tutorId) {
        $session = $this->sessionModel->getById($sessionId);
        
        if (!$session || $session['tutor_id'] != $tutorId) {
            return ['success' => false, 'message' => 'Unauthorized or session not found'];
        }
        
        $result = $this->sessionModel->delete($sessionId);
        
        if ($result) {
            return ['success' => true, 'message' => 'Session deleted'];
        }
        
        return ['success' => false, 'message' => 'Failed to delete session'];
    }
    
    /**
     * Get statistics
     */
    public function getStats() {
        return $this->sessionModel->getStats();
    }
}

// Handle AJAX requests
if (isset($_POST['action'])) {
    session_start();
    $controller = new SessionController();
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'create':
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                break;
            }
            $result = $controller->create($_POST, $_SESSION['user_id']);
            echo json_encode($result);
            break;
            
        case 'enroll':
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                break;
            }
            $result = $controller->enrollStudent($_POST['session_id'], $_SESSION['user_id']);
            echo json_encode($result);
            break;
            
        case 'join':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                break;
            }
            $result = $controller->joinSession($_POST['session_id'], $_SESSION['user_id']);
            echo json_encode($result);
            break;
            
        case 'start':
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                break;
            }
            $result = $controller->startSession($_POST['session_id'], $_SESSION['user_id']);
            echo json_encode($result);
            break;
            
        case 'end':
            if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                break;
            }
            $result = $controller->endSession($_POST['session_id'], $_SESSION['user_id']);
            echo json_encode($result);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    
    exit;
}

