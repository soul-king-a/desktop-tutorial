<?php
/**
 * Session Model - Handles all session-related database operations
 */

class Session {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Create a new session
     */
    public function create($data) {
    if (empty($data['tutor_id'])) {
        throw new Exception("Tutor ID is required.");
    }

    $sql = "INSERT INTO sessions (title, description, subject_id, tutor_id, meeting_link, meeting_platform, date_time, duration, max_students) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $this->pdo->prepare($sql);
    $result = $stmt->execute([
        $data['title'],
        $data['description'] ?? null,
        $data['subject_id'],
        $data['tutor_id'], // now guaranteed not null
        $data['meeting_link'] ?? null,
        $data['meeting_platform'] ?? 'mirotalk',
        $data['date_time'],
        $data['duration'] ?? 60,
        $data['max_students'] ?? 30
    ]);
    
    if ($result) {
        return $this->pdo->lastInsertId();
    }
    return false;
}
    
    /**
     * Get session by ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color,
                   u.name as tutor_name, u.avatar as tutor_avatar
            FROM sessions s
            JOIN subjects sub ON s.subject_id = sub.id
            JOIN users u ON s.tutor_id = u.id
            WHERE s.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get all sessions with filters
     */
    public function getAll($filters = []) {
        $sql = "SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color,
                       u.name as tutor_name
                FROM sessions s
                JOIN subjects sub ON s.subject_id = sub.id
                JOIN users u ON s.tutor_id = u.id
                WHERE 1=1";
        
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND s.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['subject_id'])) {
            $sql .= " AND s.subject_id = ?";
            $params[] = $filters['subject_id'];
        }
        
        if (!empty($filters['tutor_id'])) {
            $sql .= " AND s.tutor_id = ?";
            $params[] = $filters['tutor_id'];
        }
        
        if (!empty($filters['date_from'])) {
            $sql .= " AND s.date_time >= ?";
            $params[] = $filters['date_from'];
        }
        
        if (!empty($filters['date_to'])) {
            $sql .= " AND s.date_time <= ?";
            $params[] = $filters['date_to'];
        }
        
        $sql .= " ORDER BY s.date_time ASC";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get upcoming sessions (for students)
     */
    public function getUpcomingForStudent($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color,
                   u.name as tutor_name
            FROM sessions s
            JOIN subjects sub ON s.subject_id = sub.id
            JOIN users u ON s.tutor_id = u.id
            JOIN session_students ss ON s.id = ss.session_id
            WHERE ss.student_id = ? AND s.date_time > NOW() AND s.status IN ('scheduled', 'live')
            ORDER BY s.date_time ASC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get upcoming sessions (for tutors)
     */
    public function getUpcomingForTutor($tutorId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color
            FROM sessions s
            JOIN subjects sub ON s.subject_id = sub.id
            WHERE s.tutor_id = ? AND s.date_time > NOW() AND s.status IN ('scheduled', 'live')
            ORDER BY s.date_time ASC
        ");
        $stmt->execute([$tutorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get session history (completed sessions)
     */
    public function getHistory($userId, $role = 'student') {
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
     * Update session
     */
    public function update($id, $data) {
        $fields = [];
        $params = [];
        
        $allowedFields = ['title', 'description', 'subject_id', 'meeting_link', 'meeting_platform', 
                         'date_time', 'duration', 'status', 'max_students', 'recording_url'];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $fields[] = "$key = ?";
                $params[] = $value;
            }
        }
        
        if (empty($fields)) return false;
        
        $params[] = $id;
        $sql = "UPDATE sessions SET " . implode(', ', $fields) . " WHERE id = ?";
        
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Delete session
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM sessions WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    /**
     * Enroll student in session
     */
    public function enrollStudent($sessionId, $studentId) {
        try {
            // Check if already enrolled
            $stmt = $this->pdo->prepare("SELECT id FROM session_students WHERE session_id = ? AND student_id = ?");
            $stmt->execute([$sessionId, $studentId]);
            if ($stmt->fetch()) {
                return false;
            }
            
            // Check capacity
            $session = $this->getById($sessionId);
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM session_students WHERE session_id = ?");
            $stmt->execute([$sessionId]);
            $enrolled = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            if ($enrolled >= $session['max_students']) {
                return false;
            }
            
            // Enroll
            $stmt = $this->pdo->prepare("INSERT INTO session_students (session_id, student_id) VALUES (?, ?)");
            return $stmt->execute([$sessionId, $studentId]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Unenroll student from session
     */
    public function unenrollStudent($sessionId, $studentId) {
        $stmt = $this->pdo->prepare("DELETE FROM session_students WHERE session_id = ? AND student_id = ?");
        return $stmt->execute([$sessionId, $studentId]);
    }
    
    /**
     * Get enrolled students for a session
     */
    public function getEnrolledStudents($sessionId) {
        $stmt = $this->pdo->prepare("
            SELECT u.* FROM users u
            JOIN session_students ss ON u.id = ss.student_id
            WHERE ss.session_id = ?
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get student's enrolled sessions
     */
    public function getStudentEnrolledSessions($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color
            FROM sessions s
            JOIN session_students ss ON s.id = ss.session_id
            JOIN subjects sub ON s.subject_id = sub.id
            WHERE ss.student_id = ?
            ORDER BY s.date_time DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Check if student is enrolled in session
     */
    public function isEnrolled($sessionId, $studentId) {
        $stmt = $this->pdo->prepare("SELECT id FROM session_students WHERE session_id = ? AND student_id = ?");
        $stmt->execute([$sessionId, $studentId]);
        return (bool) $stmt->fetch();
    }
    
    /**
     * Generate meeting link
     */
    public function generateMeetingLink($sessionId, $platform = 'jaas') {
        $session = $this->getById($sessionId);
        
        switch ($platform) {
            case 'jaas':
                return 'meeting.php?session_id=' . $sessionId;
            case 'mirotalk':
                return 'https://meet.jit.si/tutora-' . $sessionId . '-' . time();
            case 'jitsi':
                return 'https://meet.jit.si/tutora-' . $sessionId . '-' . time();
            case 'zoom':
                return 'https://zoom.us/j/' . rand(1000000000, 9999999999);
            case 'teams':
                return 'https://teams.microsoft.com/l/meetup-join/tutora-' . $sessionId;
            default:
                return 'meeting.php?session_id=' . $sessionId;
        }
    }
    
    /**
     * Start session (go live)
     */
    public function startSession($id) {
        return $this->update($id, ['status' => 'live']);
    }
    
    /**
     * End session (mark completed)
     */
    public function endSession($id) {
        return $this->update($id, ['status' => 'completed']);
    }
    
    /**
     * Cancel session
     */
    public function cancelSession($id) {
        return $this->update($id, ['status' => 'cancelled']);
    }
    
    /**
     * Get statistics
     */
    public function getStats() {
        $stats = [];
        
        // Total sessions
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM sessions");
        $stats['total_sessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Upcoming sessions
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM sessions WHERE date_time > NOW() AND status = 'scheduled'");
        $stats['upcoming_sessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Completed sessions
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM sessions WHERE status = 'completed'");
        $stats['completed_sessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Live sessions
        $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM sessions WHERE status = 'live'");
        $stats['live_sessions'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        return $stats;
    }
    
    /**
     * Get sessions by date range (for calendar)
     */
    public function getByDateRange($startDate, $endDate) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, sub.name as subject_name, u.name as tutor_name
            FROM sessions s
            JOIN subjects sub ON s.subject_id = sub.id
            JOIN users u ON s.tutor_id = u.id
            WHERE s.date_time BETWEEN ? AND ?
            ORDER BY s.date_time ASC
        ");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

