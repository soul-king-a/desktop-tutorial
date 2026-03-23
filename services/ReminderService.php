<?php
/**
 * Reminder Service - Handles session reminder logic
 */
class ReminderService {
    private $db;
    private $mailService;
    private $userModel;
    
    public function __construct(Database $db, MailService $mailService, $userModel) {
        $this->db = $db;
        $this->mailService = $mailService;
        $this->userModel = $userModel;
    }
    
    /**
     * Find and send reminders for sessions starting in next 30 minutes
     */
    public function processReminders() {
        $now = date('Y-m-d H:i:s');
        $thirtyMinLater = date('Y-m-d H:i:s', strtotime('+30 minutes'));
        
        // Find eligible sessions
        $sessions = $this->db->getAll("
            SELECT s.*, 
                   sub.name as subject_name,
                   t.name as tutor_name, t.email as tutor_email
            FROM sessions s
            JOIN subjects sub ON s.subject_id = sub.id
            JOIN users t ON s.tutor_id = t.id
            LEFT JOIN session_students ss ON s.id = ss.session_id
            LEFT JOIN users stu ON ss.student_id = stu.id
            WHERE s.date_time BETWEEN ? AND ?
            AND s.status = 'scheduled'
            AND (s.reminder_sent = 0 OR s.reminder_sent IS NULL)
            GROUP BY s.id
            ORDER BY s.date_time ASC
        ", [$now, $thirtyMinLater]);
        
        $processed = 0;
        
        foreach ($sessions as $session) {
            $success = $this->sendReminderForSession($session);
            if ($success) {
                $processed++;
            }
        }
        
        return $processed;
    }
    
    /**
     * Send reminder for specific session
     */
    private function sendReminderForSession($session) {
        $sessionId = $session['id'];
        
        // Get tutor
        $tutor = [
            'id' => $session['tutor_id'],
            'name' => $session['tutor_name'],
            'email' => $session['tutor_email']
        ];
        
        // Get enrolled students
        $students = $this->db->getAll("
            SELECT u.id, u.name, u.email 
            FROM users u
            JOIN session_students ss ON u.id = ss.student_id
            WHERE ss.session_id = ? AND u.role = 'student'
        ", [$sessionId]);
        
        if (empty($students)) {
            return false;
        }
        
        $sent = true;
        
        // Send to tutor
        $this->mailService->sendSessionReminder($tutor, $students[0], $session);
        
        // Send to each student
        foreach ($students as $student) {
            if (!$this->mailService->sendStudentReminder($student, $session, $tutor)) {
                $sent = false;
            }
        }
        
        // Log notification entries
        if ($sent) {
            $this->logNotifications($sessionId, $tutor['id'], $students);
            // Mark as sent
            $this->db->execute(
                "UPDATE sessions SET reminder_sent = 1 WHERE id = ?",
                [$sessionId]
            );
        }
        
        return $sent;
    }
    
    private function logNotifications($sessionId, $tutorId, $students) {
        $now = date('Y-m-d H:i:s');
        
        // Tutor notification
        $this->db->insert("
            INSERT INTO notifications (user_id, type, title, message, link, created_at) 
            VALUES (?, 'reminder', ?, ?, ?, ?)
        ", [
            $tutorId,
            'Session Reminder Sent',
            'Reminder sent for session ID ' . $sessionId,
            'meeting.php?session_id=' . $sessionId,
            $now
        ]);
        
        // Student notifications
        foreach ($students as $student) {
            $this->db->insert("
                INSERT INTO notifications (user_id, type, title, message, link, created_at) 
                VALUES (?, 'reminder', ?, ?, ?, ?)
            ", [
                $student['id'],
                'Session Reminder',
                'Your session "' . $session['title'] . '" starts soon',
                'meeting.php?session_id=' . $sessionId,
                $now
            ]);
        }
    }
}

