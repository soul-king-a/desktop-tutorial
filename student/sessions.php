<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Subject.php';

$sessionModel = new Session($pdo);
$subjectModel = new Subject($pdo);

$userId = $_SESSION['user_id'];

// Get all available sessions
// Get sessions from assigned tutors + enrolled sessions
require_once __DIR__ . '/../services/AssignmentService.php';
require_once __DIR__ . '/../services/Database.php';
$db = new Database("mysql:host=localhost;dbname=tutora", "root", "vikinganson");
$assignmentService = new AssignmentService($db);
$assignedTutors = $assignmentService->getStudentTutors($userId);
$tutorIds = array_column($assignedTutors, 'id');

$allSessions = $sessionModel->getAll(['status' => 'scheduled']); // All teachers' live sessions visible to all students
$upcomingSessions = $sessionModel->getUpcomingForStudent($userId);
$upcomingSessions = $sessionModel->getUpcomingForStudent($userId);
$subjects = $subjectModel->getActive();

// Filter by subject
$filterSubject = $_GET['subject'] ?? '';
if ($filterSubject) {
    $allSessions = array_filter($allSessions, function($s) use ($filterSubject) {
        return $s['subject_id'] == $filterSubject;
    });
}

// Handle enrollment
if (isset($_POST['enroll'])) {
    $sessionId = $_POST['session_id'];
    $result = $sessionModel->enrollStudent($sessionId, $userId);
    if ($result) {
        $success = 'Successfully enrolled in session!';
    } else {
        $error = 'Failed to enroll. You may already be enrolled or session is full.';
    }
}

// Handle unenrollment
if (isset($_POST['unenroll'])) {
    $sessionId = $_POST['session_id'];
    $result = $sessionModel->unenrollStudent($sessionId, $userId);
    if ($result) {
        $success = 'Successfully unenrolled from session.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Sessions - EduConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">

    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <a href="dashboard.php" class="lg:hidden mr-3 p-2 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <span class="font-bold text-xl">EduConnect</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-purple-600 hover:bg-purple-50 px-3 py-2 rounded-lg">
                        <i class="fas fa-home mr-2"></i>Dashboard
                    </a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Live Sessions</h1>
                <p class="text-gray-500 mt-1">Browse and enroll in available tutoring sessions</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <div class="bg-white rounded-xl shadow-sm border p-4 mb-6">
                <form method="GET" class="flex flex-wrap gap-4">
                    <select name="subject" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo $subject['id']; ?>" <?php echo $filterSubject == $subject['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition">
                        <i class="fas fa-filter mr-2"></i>Filter
                    </button>
                </form>
            </div>

            <!-- Sessions Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($allSessions as $session): 
                    $sessionTime = strtotime($session['date_time']);
                    $sessionEndTime = $sessionTime + ($session['duration'] * 60);
                    $now = time();
                    $isLive = ($now >= $sessionTime && $now <= $sessionEndTime);
                    $hasStarted = ($now >= $sessionTime);
                    $isExpired = ($now > $sessionEndTime);
                    
                    // Calculate time until start
                    $timeUntil = $sessionTime - $now;
                    $timeDisplay = '';
                    if ($timeUntil > 0) {
                        if ($timeUntil > 86400) {
                            $days = floor($timeUntil / 86400);
                            $timeDisplay = "Starts in $days day(s)";
                        } elseif ($timeUntil > 3600) {
                            $hours = floor($timeUntil / 3600);
                            $mins = floor(($timeUntil % 3600) / 60);
                            $timeDisplay = "Starts in {$hours}h {$mins}m";
                        } else {
                            $mins = floor($timeUntil / 60);
                            $timeDisplay = "Starts in {$mins} min";
                        }
                    }
                ?>
                    <div class="bg-white rounded-xl shadow-sm border overflow-hidden hover:shadow-md transition">
                        <div class="h-2 bg-gradient-to-r from-<?php echo $session['subject_color']; ?>-400 to-<?php echo $session['subject_color']; ?>-600"></div>
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-2">
                                    <div class="w-8 h-8 bg-<?php echo $session['subject_color']; ?>-100 rounded-lg flex items-center justify-center">
                                        <i class="fas <?php echo $session['subject_icon']; ?> text-<?php echo $session['subject_color']; ?>-600 text-sm"></i>
                                    </div>
                                    <span class="text-sm text-gray-500"><?php echo htmlspecialchars($session['subject_name']); ?></span>
                                </div>
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $isLive ? 'bg-red-100 text-red-600 animate-pulse' : ($hasStarted ? 'bg-yellow-100 text-yellow-600' : 'bg-blue-100 text-blue-600'); ?>">
                                    <?php echo $isLive ? 'LIVE NOW' : ($isExpired ? 'ENDED' : 'UPCOMING'); ?>
                                </span>
                            </div>
                            
                            <h3 class="font-semibold text-lg mb-2"><?php echo htmlspecialchars($session['title']); ?></h3>
                            <p class="text-sm text-gray-500 mb-4"><?php echo htmlspecialchars($session['tutor_name']); ?></p>
                            
                            <div class="space-y-2 text-sm text-gray-500 mb-4">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar mr-2"></i>
                                    <?php echo date('M d, Y - h:i A', $sessionTime); ?>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-clock mr-2"></i>
                                    <?php echo $session['duration']; ?> minutes
                                </div>
                                <?php if (!$isExpired && !$isLive): ?>
                                <div class="flex items-center text-purple-600">
                                    <i class="fas fa-hourglass-half mr-2"></i>
                                    <?php echo $timeDisplay; ?>
                                </div>
                                <?php endif; ?>
                            </div>

<?php if ($isLive): ?>
                                <a href="../meeting.php?session_id=<?php echo $session['id']; ?>" class="w-full px-4 py-3 bg-gradient-to-r from-green-500 to-teal-600 text-white rounded-lg font-semibold hover:opacity-90 transition text-center block">
                                    <i class="fas fa-video mr-2"></i>Join Class Now
                                </a>
                            <?php elseif ($hasStarted && !$isExpired): ?>
                                <a href="../meeting.php?session_id=<?php echo $session['id']; ?>" class="w-full px-4 py-3 bg-gradient-to-r from-yellow-500 to-orange-600 text-white rounded-lg font-semibold hover:opacity-90 transition text-center block">
                                    <i class="fas fa-play mr-2"></i>Join Class (In Progress)
                                </a>
                            <?php elseif ($isExpired): ?>
                                <div class="w-full px-4 py-3 bg-gray-100 text-gray-500 rounded-lg text-center">
                                    <i class="fas fa-calendar-times mr-2"></i>Session Ended
                                </div>
                            <?php else: ?>
                                <div class="w-full px-4 py-3 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg font-semibold text-center">
                                    <i class="fas fa-bell mr-2"></i><?php echo $timeDisplay; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($allSessions)): ?>
                <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                    <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No sessions available at the moment</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

