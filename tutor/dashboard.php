<?php
session_start();

 if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Subject.php';

$userModel = new User($pdo);
$sessionModel = new Session($pdo);
$subjectModel = new Subject($pdo);

$userId = $_SESSION['user_id'];
$user = $userModel->getById($userId);
$upcomingSessions = $sessionModel->getUpcomingForTutor($userId);
$mySessions = $sessionModel->getAll(['tutor_id' => $userId]);
$subjects = $subjectModel->getActive();

// Get stats
$totalSessions = count($mySessions);
$completedSessions = count(array_filter($mySessions, function($s) { return $s['status'] === 'completed'; }));
$totalStudents = 0;
foreach ($mySessions as $session) {
    $students = $sessionModel->getEnrolledStudents($session['id']);
    $totalStudents += count($students);
}

if (isset($_POST['create_session'])) {
    $data = [
        'title' => $_POST['title'],
        'description' => $_POST['description'],
        'subject_id' => $_POST['subject_id'],
        'date_time' => $_POST['date_time'],
        'duration' => $_POST['duration'],
        'meeting_platform' => $_POST['meeting_platform'] ?? 'jitsi'
    ];
    
    $sessionId = $sessionModel->create($data);
    if ($sessionId) {
        $meetingLink = $sessionModel->generateMeetingLink($sessionId, $data['meeting_platform']);
        $sessionModel->update($sessionId, ['meeting_link' => $meetingLink]);
        $success = 'Session created successfully!';
    } else {
        $error = 'Failed to create session';
    }
}

if (isset($_POST['start_session'])) {
    $sessionId = $_POST['session_id'];
    $result = $sessionModel->startSession($sessionId);
    if ($result) {
        // Redirect to internal meeting page with moderator controls
        header('Location: ../meeting.php?session_id=' . $sessionId);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutor Dashboard - EduConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden mr-3 p-2 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-green-500 to-teal-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <span class="font-bold text-xl hidden sm:block">EduConnect</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="flex items-center space-x-2">
                        <img src="<?php echo $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name']); ?>" class="w-8 h-8 rounded-full">
                        <span class="hidden sm:block font-medium"><?php echo htmlspecialchars($user['name']); ?></span>
                    </div>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg">
                        <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <aside id="sidebar" class="fixed left-0 top-16 h-[calc(100vh-4rem)] w-64 bg-white border-r transform -translate-x-full lg:translate-x-0 z-30">
        <div class="p-6">
            <div class="text-center mb-6">
                <img src="<?php echo $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name']); ?>" class="w-16 h-16 rounded-full mx-auto mb-2">
                <h3 class="font-semibold"><?php echo htmlspecialchars($user['name']); ?></h3>
                <span class="inline-block mt-2 px-3 py-1 bg-green-100 text-green-600 text-xs rounded-full">Tutor</span>
            </div>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-green-50 text-green-600">
                    <i class="fas fa-home w-5"></i><span>Dashboard</span>
                </a>
                <a href="sessions.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-video w-5"></i><span>My Sessions</span>
                </a>
                <a href="create-session.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-plus-circle w-5"></i><span>Create Session</span>
                </a>
                <a href="students.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-users w-5"></i><span>Students</span>
                </a>
                <a href="recordings.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-users w-5"></i><span>Recordings</span>
                </a>
            </nav>
        </div>
    </aside>

    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Tutor Dashboard</h1>
                <p class="text-gray-500 mt-1">Manage your sessions and students</p>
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

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-video text-blue-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $totalSessions; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Total Sessions</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-green-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $totalStudents; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Total Students</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-calendar-alt text-purple-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo count($upcomingSessions); ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Upcoming Sessions</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-star text-orange-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold">4.8</span>
                    </div>
                    <h3 class="text-sm text-gray-500">Average Rating</h3>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2">
                    <h2 class="text-xl font-semibold mb-4">Upcoming Sessions</h2>
                    <?php if (!empty($upcomingSessions)): ?>
                        <div class="space-y-4">
                            <?php foreach ($upcomingSessions as $session): ?>
                                <div class="bg-white rounded-xl shadow-sm border p-6">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-16 h-16 bg-gradient-to-br from-<?php echo $session['subject_color']; ?>-400 to-<?php echo $session['subject_color']; ?>-600 rounded-xl flex items-center justify-center">
                                                <i class="fas <?php echo $session['subject_icon']; ?> text-white text-2xl"></i>
                                            </div>
                                            <div>
                                                <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($session['title']); ?></h3>
                                                <p class="text-gray-500"><?php echo date('M d, h:i A', strtotime($session['date_time'])); ?></p>
                                                <p class="text-sm text-gray-400"><i class="fas fa-clock mr-1"></i><?php echo $session['duration']; ?> min</p>
                                            </div>
                                        </div>
                                        <form method="POST">
                                            <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                            <button type="submit" name="start_session" class="px-6 py-2 bg-green-500 text-white rounded-lg font-semibold hover:bg-green-600 transition">
                                                <i class="fas fa-video mr-2"></i>Start
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                            <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">No upcoming sessions</p>
                            <a href="create-session.php" class="inline-block mt-4 text-green-600 hover:underline">Create a session</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="font-semibold mb-4">Quick Actions</h3>
                        <div class="space-y-2">
                            <a href="create-session.php" class="block w-full px-4 py-3 bg-green-50 text-green-600 rounded-lg hover:bg-green-100 transition text-left">
                                <i class="fas fa-plus-circle mr-2"></i>Create New Session
                            </a>
                            <a href="sessions.php" class="block w-full px-4 py-3 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition text-left">
                                <i class="fas fa-list mr-2"></i>View All Sessions
                            </a>
                        </div>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="font-semibold mb-4">My Subjects</h3>
                        <div class="space-y-3">
                            <?php foreach ($subjects as $subject): ?>
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-<?php echo $subject['color']; ?>-100 rounded-lg flex items-center justify-center">
                                        <i class="fas <?php echo $subject['icon']; ?> text-<?php echo $subject['color']; ?>-600"></i>
                                    </div>
                                    <span class="font-medium"><?php echo htmlspecialchars($subject['name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
        }
    </script>
</body>
</html>

