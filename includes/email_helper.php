<?php
/**
 * Email Helper - Simple email notification system
 * In production, use PHPMailer or similar library
 */

class EmailHelper {
    
    /**
     * Send session reminder email to tutor and students
     */
    public static function sendSessionReminder($session, $tutor, $students) {
        $subject = "Reminder: Your session '" . $session['title'] . "' is scheduled";
        
        // Email to tutor
        $tutorMessage = "
        Dear " . $tutor['name'] . ",
        
        This is a reminder that your session is scheduled:
        
        Session: " . $session['title'] . "
        Date/Time: " . date('M d, Y h:i A', strtotime($session['date_time'])) . "
        Duration: " . $session['duration'] . " minutes
        
        Please make sure to start the session on time.
        
        Best regards,
        EduConnect Team
        ";
        
        self::send($tutor['email'], $subject, $tutorMessage);
        
        // Email to students
        foreach ($students as $student) {
            $studentMessage = "
            Dear " . $student['name'] . ",
            
            This is a reminder that you have an upcoming session:
            
            Session: " . $session['title'] . "
            Tutor: " . $tutor['name'] . "
            Date/Time: " . date('M d, Y h:i A', strtotime($session['date_time'])) . "
            Duration: " . $session['duration'] . " minutes
            
            Please join on time.
            
            Best regards,
            EduConnect Team
            ";
            
            self::send($student['email'], $subject, $studentMessage);
        }
        
        return true;
    }
    
    /**
     * Send session started notification
     */
    public static function sendSessionStarted($session, $tutor, $students) {
        $subject = "Live Now: " . $session['title'] . " has started!";
        
        foreach ($students as $student) {
            $message = "
            Dear " . $student['name'] . ",
            
            Your session is now live!
            
            Session: " . $session['title'] . "
            Tutor: " . $tutor['name'] . "
            Join Link: " . $session['meeting_link'] . "
            
            Click the link above to join now.
            
            Best regards,
            EduConnect Team
            ";
            
            self::send($student['email'], $subject, $message);
        }
        
        return true;
    }
    
    /**
     * Send enrollment confirmation
     */
    public static function sendEnrollmentConfirmation($student, $session, $tutor) {
        $subject = "Enrollment Confirmed: " . $session['title'];
        
        $message = "
        Dear " . $student['name'] . ",
        
        Your enrollment has been confirmed!
        
        Session: " . $session['title'] . "
        Tutor: " . $tutor['name'] . "
        Date/Time: " . date('M d, Y h:i A', strtotime($session['date_time'])) . "
        Duration: " . $session['duration'] . " minutes
        
        You will receive a reminder before the session starts.
        
        Best regards,
        EduConnect Team
        ";
        
        return self::send($student['email'], $subject, $message);
    }
    
    /**
     * Simple email send function
     * In production, replace with PHPMailer or similar
     */
    public static function send($to, $subject, $message) {
        // For demo purposes, we'll just log the email
        // In production, use a proper mail library
        $headers = "From: noreply@tutora.com\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        
        // Uncomment below for actual email sending
        // return mail($to, $subject, $message, $headers);
        
        // For demo, we'll store in a log file
        $log = date('Y-m-d H:i:s') . " - To: $to - Subject: $subject\n";
        @file_put_contents(__DIR__ . '/email_log.txt', $log, FILE_APPEND);
        
        return true;
    }
}

/**
 * Check and send session reminders
 * Call this from a cron job or on each page load (for demo)
 */
function checkSessionReminders($pdo) {
    require_once __DIR__ . '/models/Session.php';
    require_once __DIR__ . '/models/User.php';
    
    $sessionModel = new Session($pdo);
    $userModel = new User($pdo);
    
    // Get sessions starting in 1 hour
    $stmt = $pdo->prepare("
        SELECT s.*, sub.name as subject_name, u.name as tutor_name, u.email as tutor_email
        FROM sessions s
        JOIN subjects sub ON s.subject_id = sub.id
        JOIN users u ON s.tutor_id = u.id
        WHERE s.status = 'scheduled'
        AND s.date_time BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 HOUR)
        AND s.reminder_sent = 0
    ");
    $stmt->execute();
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($sessions as $session) {
        // Get enrolled students
        $stmt = $pdo->prepare("
            SELECT u.* FROM users u
            JOIN session_students ss ON u.id = ss.student_id
            WHERE ss.session_id = ?
        ");
        $stmt->execute([$session['id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $tutor = [
            'name' => $session['tutor_name'],
            'email' => $session['tutor_email']
        ];
        
        // Send reminder emails
        EmailHelper::sendSessionReminder($session, $tutor, $students);
        
        // Mark reminder as sent
        $pdo->prepare("UPDATE sessions SET reminder_sent = 1 WHERE id = ?")->execute([$session['id']]);
    }
    
    // Check for sessions that just went live
    $stmt = $pdo->query("
        SELECT s.*, sub.name as subject_name, u.name as tutor_name, u.email as tutor_email
        FROM sessions s
        JOIN subjects sub ON s.subject_id = sub.id
        JOIN users u ON s.tutor_id = u.id
        WHERE s.status = 'scheduled'
        AND s.date_time <= NOW()
    ");
    $liveSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($liveSessions as $session) {
        // Get enrolled students
        $stmt = $pdo->prepare("
            SELECT u.* FROM users u
            JOIN session_students ss ON u.id = ss.student_id
            WHERE ss.session_id = ?
        ");
        $stmt->execute([$session['id']]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $tutor = [
            'name' => $session['tutor_name'],
            'email' => $session['tutor_email']
        ];
        
        // Send "session started" emails
        EmailHelper::sendSessionStarted($session, $tutor, $students);
        
        // Update status to live
        $pdo->prepare("UPDATE sessions SET status = 'live' WHERE id = ?")->execute([$session['id']]);
    }
}

