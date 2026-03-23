<?php
/**
 * Mail Service using PHPMailer
 */
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

class MailService {
    private $mailer;
    
    public function __construct() {
        $this->mailer = new PHPMailer(true);
        $this->configure();
    }
    
    private function configure() {
        // Server settings
        $this->mailer->isSMTP();
        $this->mailer->Host       = 'smtp.gmail.com'; // Change for production
        $this->mailer->SMTPAuth   = true;
        $this->mailer->Username   = 'your-app@gmail.com'; // Set your email
        $this->mailer->Password   = 'your-app-password'; // App password
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port       = 587;
        
        $this->mailer->setFrom('noreply@tutora.com', 'EduConnect');
        $this->mailer->CharSet = 'UTF-8';
    }
    
    public function sendSessionReminder($tutor, $student, $session) {
        $subject = "Session Reminder: {$session['title']} starts soon";
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #4F46E5;'>🔔 Session Reminder</h2>
            <p>Hi " . htmlspecialchars($tutor['name']) . ",</p>
            <p>Your session <strong>{$session['title']}</strong> is starting in <strong>30 minutes</strong>!</p>
            
            <div style='background: #F8FAFC; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Session Details:</h3>
                <p><strong>Subject:</strong> " . htmlspecialchars($session['subject_name']) . "</p>
                <p><strong>Date:</strong> " . date('M d, Y', strtotime($session['date_time'])) . "</p>
                <p><strong>Time:</strong> " . date('h:i A', strtotime($session['date_time'])) . "</p>
                <p><strong>Duration:</strong> {$session['duration']} minutes</p>
                <p><strong>Student:</strong> " . htmlspecialchars($student['name']) . "</p>
            </div>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='{$session['meeting_link']}' style='background: #4F46E5; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: bold;'>Join Meeting</a>
            </div>
            
            <p>Need help? <a href='mailto:support@tutora.com'>Contact support</a></p>
            <hr style='margin: 30px 0; border: none; border-top: 1px solid #E5E7EB;'>
            <p style='color: #6B7280; font-size: 12px;'>EduConnect &copy; " . date('Y') . " All rights reserved.</p>
        </div>
        ";
        
        $this->mailer->clearAddresses();
        $this->mailer->addAddress($tutor['email'], $tutor['name']);
        $this->mailer->Subject = $subject;
        $this->mailer->isHTML(true);
        $this->mailer->Body = $body;
        
        try {
            $this->mailer->send();
            return true;
        } catch (Exception $e) {
            error_log("Tutor reminder failed: {$this->mailer->ErrorInfo}");
            return false;
        }
    }
    
    public function sendStudentReminder($student, $session, $tutor) {
        $subject = "Session Reminder: {$session['title']} with " . htmlspecialchars($tutor['name']);
        
        $body = "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
            <h2 style='color: #10B981;'>📚 Session Reminder</h2>
            <p>Hi " . htmlspecialchars($student['name']) . ",</p>
            <p>Your session <strong>{$session['title']}</strong> with <strong>" . htmlspecialchars($tutor['name']) . "</strong> starts in <strong>30 minutes</strong>!</p>
            
            <div style='background: #F0FDF4; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                <h3>Session Details:</h3>
                <p><strong>Subject:</strong> " . htmlspecialchars($session['subject_name']) . "</p>
                <p><strong>Tutor:</strong> " . htmlspecialchars($tutor['name']) . "</p>
                <p><strong>Date:</strong> " . date('M d, Y', strtotime($session['date_time'])) . "</p>
                <p><strong>Time:</strong> " . date('h:i A', strtotime($session['date_time'])) . "</p>
                <p><strong>Duration:</strong> {$session['duration']} minutes</p>
            </div>
            
            <div style='text-align: center; margin: 30px 0;'>
                <a href='{$session['meeting_link']}' style='background: #10B981; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: bold;'>Join Session Now</a>
            </div>
            
            <p>Prepare your materials and join on time! Attendance will be recorded automatically.</p>
            <p>Need help? <a href='mailto:support@tutora.com'>Contact support</a></p>
            <hr style='margin: 30px 0; border: none; border-top: 1px solid #E5E7EB;'>
            <p style='color: #6B7280; font-size: 12px;'>EduConnect &copy; " . date('Y') . " All rights reserved.</p>
        </div>
        ";
        
        $this->mailer->clearAddresses();
        $this->mailer->addAddress($student['email'], $student['name']);
        $this->mailer->Subject = $subject;
        $this->mailer->isHTML(true);
        $this->mailer->Body = $body;
        
        try {
            $this->mailer->send();
            return true;
        } catch (Exception $e) {
            error_log("Student reminder failed: {$this->mailer->ErrorInfo}");
            return false;
        }
    }
}

