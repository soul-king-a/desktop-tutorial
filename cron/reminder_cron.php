<<?php
/**
 * Session Reminder Cron Job
 * Run every 5 minutes: php cron/reminder_cron.php
 * Or crontab: 5 * * * * cd /path/to/tutora && php cron/reminder_cron.php >> /var/log/tutora_reminders.log 2>&1
 */

require_once '../includes/config.php';
require_once '../services/Database.php';
require_once '../models/User.php';
require_once '../services/MailService.php';
require_once '../services/ReminderService.php';

try {
    $db = new Database("mysql:host=$host;dbname=$dbname", $user, $pass);
    $userModel = new User($db->getPdo());
    $mailService = new MailService();
    $reminderService = new ReminderService($db, $mailService, $userModel);
    
    $count = $reminderService->processReminders();
    
    echo date('Y-m-d H:i:s') . " - Processed $count session reminders\n";
    
} catch (Exception $e) {
    error_log("Reminder cron error: " . $e->getMessage());
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}

