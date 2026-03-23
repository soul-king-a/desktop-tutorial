<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Session.php';
require_once __DIR__ . '/models/Attendance.php';

$userModel = new User($pdo);
$sessionModel = new Session($pdo);
$attendanceModel = new Attendance($pdo);

$JAAS_APP_ID = "YOUR_JAAS_APP_ID"; // Get from https://jaas.8x8.vc/
$JAAS_TOKEN = ""; // Generated token or use JWT

$userId = $_SESSION['user_id'];
$user = $userModel->getById($userId);
$userRole = $_SESSION['user_role'];

// Get session ID from URL
$sessionId = isset($_GET['session_id']) ? intval($_GET['session_id']) : 0;

if (!$sessionId) {
    die("Invalid session");
}

$session = $sessionModel->getById($sessionId);

if (!$session) {
    die("Session not found");
}

// Check if user has access to this session
$hasAccess = false;
if ($userRole === 'tutor' && $session['tutor_id'] == $userId) {
    $hasAccess = true;
} elseif ($userRole === 'student') {
    $isEnrolled = $sessionModel->isEnrolled($sessionId, $userId);
    if ($isEnrolled) {
        $hasAccess = true;
        
        // Auto-record attendance when student joins
        $existingAttendance = $attendanceModel->getBySessionAndStudent($sessionId, $userId);
        if (!$existingAttendance) {
            $attendanceModel->markPresent($sessionId, $userId);
        }
    }
} elseif ($userRole === 'admin') {
    $hasAccess = true;
}

if (!$hasAccess) {
    die("You don't have access to this session");
}

$isTutor = ($userRole === 'tutor' && $session['tutor_id'] == $userId);

$roomName = 'tutora-' . $sessionId;
$userDisplayName = $user['name'];
$moderator = $isTutor ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($session['title']); ?> - Tutora</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { font-family: 'Inter', sans-serif; }
        #jaas-container { height: calc(100vh - 80px); }
    </style>
</head>
<body class="bg-gray-900">
    <!-- Header -->
    <div class="bg-gray-800 border-b border-gray-700 px-4 py-3 flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="<?php 
                if ($userRole === 'tutor') echo 'tutor/dashboard.php';
                elseif ($userRole === 'student') echo 'student/dashboard.php';
                else echo 'admin/dashboard.php';
            ?>" class="text-gray-300 hover:text-white p-2 rounded-lg">
                <i class="fas fa-arrow-left"></i> Back
            </a>
            <div>
                <h1 class="text-white font-semibold"><?php echo htmlspecialchars($session['title']); ?></h1>
                <p class="text-gray-400 text-sm">
                    <?php if ($isTutor): ?>
                        <span class="text-green-400"><i class="fas fa-crown"></i> Host/Moderator</span>
                    <?php else: ?>
                        <span class="text-blue-400"><i class="fas fa-user"></i> Participant</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <div class="flex items-center space-x-4">
            <?php if ($isTutor): ?>
                <button onclick="toggleRecording()" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition flex items-center">
                    <i class="fas fa-video mr-2"></i> Record
                </button>
            <?php endif; ?>
            <div class="text-gray-400 text-sm">
                <i class="fas fa-users mr-1"></i> Participants
            </div>
        </div>
    </div>

    <!-- JaaS / 8x8 WebRTC Container -->
    <div id="jaas-container"></div>

    <!-- Attendance Notice -->
    <?php if (!$isTutor): ?>
        <div class="fixed bottom-4 right-4 bg-green-600 text-white px-6 py-3 rounded-xl shadow-2xl">
            <i class="fas fa-check-circle mr-2"></i> Attendance Marked ✓
        </div>
    <?php endif; ?>

    <!-- JaaS SDK -->
    <script src="https://8x8.github.io/playground/jaas/8x8-v1.js"></script>
    <script>
        JaaS.meetings.init({
            appId: '<?php echo $JAAS_APP_ID; ?>',
            token: '<?php echo $JAAS_TOKEN; ?>',
            roomName: '<?php echo $roomName; ?>',
            displayName: '<?php echo addslashes($userDisplayName); ?>',
            moderator: <?php echo $moderator; ?>,
            containerId: 'jaas-container',
            parentUrl: window.location.origin,
            lang: 'en'
        });
        
        function toggleRecording() {
            alert('Recording toggle - Implement JaaS recording API');
        }
    </script>
</body>
</html>
