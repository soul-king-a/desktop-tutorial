<?php
/**
 * Attendance Model - Handles all attendance-related database operations
 */

class Attendance {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Record attendance
     */
    public function record($sessionId, $studentId, $status = 'present') {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO attendance (session_id, student_id, status, join_time) 
                VALUES (?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE status = ?, join_time = NOW()
            ");
            return $stmt->execute([$sessionId, $studentId, $status, $status]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Mark student as present
     */
    public function markPresent($sessionId, $studentId) {
        return $this->record($sessionId, $studentId, 'present');
    }
    
    /**
     * Mark student as absent
     */
    public function markAbsent($sessionId, $studentId) {
        return $this->record($sessionId, $studentId, 'absent');
    }
    
    /**
     * Mark student as late
     */
    public function markLate($sessionId, $studentId) {
        return $this->record($sessionId, $studentId, 'late');
    }
    
    /**
     * Update leave time and duration
     */
    public function recordLeave($sessionId, $studentId, $duration) {
        $stmt = $this->pdo->prepare("
            UPDATE attendance 
            SET leave_time = NOW(), duration = ? 
            WHERE session_id = ? AND student_id = ?
        ");
        return $stmt->execute([$duration, $sessionId, $studentId]);
    }
    
    /**
     * Get attendance for a session
     */
    public function getBySession($sessionId) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, u.name as student_name, u.email as student_email
            FROM attendance a
            JOIN users u ON a.student_id = u.id
            WHERE a.session_id = ?
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get student's attendance for a session
     */
    public function getBySessionAndStudent($sessionId, $studentId) {
        $stmt = $this->pdo->prepare("SELECT * FROM attendance WHERE session_id = ? AND student_id = ?");
        $stmt->execute([$sessionId, $studentId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get student's attendance history
     */
    public function getStudentHistory($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, s.title as session_title, sub.name as subject_name
            FROM attendance a
            JOIN sessions s ON a.session_id = s.id
            JOIN subjects sub ON s.subject_id = sub.id
            WHERE a.student_id = ?
            ORDER BY s.date_time DESC
        ");
        $stmt->execute([$studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    /**
     * Get student's attendance rate
     */
    public function getAttendanceRate($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present
            FROM attendance
            WHERE student_id = ?
        ");
        $stmt->execute([$studentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['total'] > 0) {
            return round(($result['present'] / $result['total']) * 100);
        }
        return 0;
    }
    
    /**
     * Get total hours attended
     */
    public function getTotalHours($studentId) {
        $stmt = $this->pdo->prepare("
            SELECT SUM(duration) as total 
            FROM attendance 
            WHERE student_id = ? AND status = 'present'
        ");
        $stmt->execute([$studentId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return round(($result['total'] ?? 0) / 60, 1);
    }
    
    /**
     * Get attendance statistics for a session
     */
    public function getSessionStats($sessionId) {
        $stmt = $this->pdo->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                AVG(duration) as avg_duration
            FROM attendance
            WHERE session_id = ?
        ");
        $stmt->execute([$sessionId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

