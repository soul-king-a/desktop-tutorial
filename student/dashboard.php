<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Subject.php';
require_once __DIR__ . '/../models/Attendance.php';

$userModel = new User($pdo);
$sessionModel = new Session($pdo);
$subjectModel = new Subject($pdo);
$attendanceModel = new Attendance($pdo);

$userId = $_SESSION['user_id'];
$user = $userModel->getById($userId);
$upcomingSessions = $sessionModel->getUpcomingForStudent($userId);
$enrolledSubjects = $userModel->getEnrolledSubjects($userId);
$attendanceRate = $attendanceModel->getAttendanceRate($userId);
$totalHours = $attendanceModel->getTotalHours($userId);

$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
$unreadCount = count(array_filter($notifications, function($n) { return !$n['is_read']; }));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EduConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Sidebar -->
    <aside id="sidebar" class="fixed left-0 top-16 h-[calc(100vh-4rem)] w-64 bg-white border-r transform -translate-x-full lg:translate-x-0 z-30">
        <div class="p-6">
            <div class="text-center mb-6">
                <img src="<?php echo $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name']); ?>" class="w-16 h-16 rounded-full mx-auto mb-2">
                <h3 class="font-semibold"><?php echo htmlspecialchars($user['name']); ?></h3>
                <p class="text-sm text-gray-500"><?php echo htmlspecialchars($user['email']); ?></p>
                <span class="inline-block mt-2 px-3 py-1 bg-blue-100 text-blue-600 text-xs rounded-full">Student</span>
            </div>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-purple-50 text-purple-600">
                    <i class="fas fa-home w-5"></i><span>Dashboard</span>
                </a>
                <a href="sessions.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-video w-5"></i><span>Live Sessions</span>
                </a>
                <a href="subjects.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-book w-5"></i><span>My Subjects</span>
                </a>
                <a href="recordings.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-play-circle w-5"></i><span>Recordings</span>
                </a>
                <a href="attendance.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-calendar-check w-5"></i><span>Attendance</span>
                </a>
                <a href="profile.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-user w-5"></i><span>Profile</span>
                </a>
            </nav>
        </div>
    </aside>

    <!-- Mobile Overlay -->
    <div id="sidebarOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-black bg-opacity-50 z-20 lg:hidden hidden"></div>

    <!-- Navbar -->
    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center">
                    <button onclick="toggleSidebar()" class="lg:hidden mr-3 p-2 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <span class="font-bold text-xl hidden sm:block">EduConnect</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <button onclick="toggleNotifications()" class="relative p-2 rounded-lg hover:bg-gray-100">
                        <i class="fas fa-bell text-gray-600"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="absolute top-0 right-0 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unreadCount; ?></span>
                        <?php endif; ?>
                    </button>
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

    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Welcome back, <?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>! 👋</h1>
                <p class="text-gray-500 mt-1">Here's your learning overview</p>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-book-reader text-blue-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo count($enrolledSubjects); ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Enrolled Subjects</h3>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-calendar-check text-green-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $attendanceRate; ?>%</span>
                    </div>
                    <h3 class="text-sm text-gray-500">Attendance Rate</h3>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-clock text-purple-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $totalHours; ?>h</span>
                    </div>
                    <h3 class="text-sm text-gray-500">Hours Learned</h3>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-video text-orange-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo count($upcomingSessions); ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Upcoming Sessions</h3>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Next Session -->
                <div class="lg:col-span-2">
                    <h2 class="text-xl font-semibold mb-4">Next Live Session</h2>
                    <?php if (!empty($upcomingSessions)): 
                        $nextSession = $upcomingSessions[0];
                        $sessionTime = strtotime($nextSession['date_time']);
                        $sessionEndTime = $sessionTime + ($nextSession['duration'] * 60);
                        $now = time();
                        $isLive = ($now >= $sessionTime && $now <= $sessionEndTime);
                        $hasStarted = ($now >= $sessionTime);
                        
                        $timeUntil = $sessionTime - $now;
                        $timeDisplay = 'Upcoming';
                        if ($timeUntil > 0) {
                            if ($timeUntil > 86400) {
                                $days = floor($timeUntil / 86400);
                                $timeDisplay = "In $days day(s)";
                            } elseif ($timeUntil > 3600) {
                                $hours = floor($timeUntil / 3600);
                                $mins = floor(($timeUntil % 3600) / 60);
                                $timeDisplay = "In {$hours}h {$mins}m";
                            } else {
                                $mins = floor($timeUntil / 60);
                                $timeDisplay = "In {$mins} min";
                            }
                        }
                    ?>
                        <div class="bg-white rounded-xl shadow-sm border p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex items-center space-x-4">
                                    <div class="w-16 h-16 bg-gradient-to-br from-<?php echo $nextSession['subject_color']; ?>-400 to-<?php echo $nextSession['subject_color']; ?>-600 rounded-xl flex items-center justify-center">
                                        <i class="fas <?php echo $nextSession['subject_icon']; ?> text-white text-2xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($nextSession['title']); ?></h3>
                                        <p class="text-gray-500"><?php echo htmlspecialchars($nextSession['tutor_name']); ?></p>
                                        <p class="text-sm text-gray-400 mt-1">
                                            <i class="fas fa-calendar mr-1"></i><?php echo date('M d, h:i A', strtotime($nextSession['date_time'])); ?>
                                        </p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 text-sm rounded-full <?php echo $isLive ? 'bg-red-100 text-red-600 animate-pulse' : 'bg-yellow-100 text-yellow-700'; ?>">
                                    <?php echo $isLive ? 'LIVE NOW' : $timeDisplay; ?>
                                </span>
                            </div>
                            
                            <div class="flex items-center justify-between pt-4 border-t">
                                <div class="flex items-center space-x-4 text-sm text-gray-500">
                                    <span><i class="fas fa-clock mr-1"></i><?php echo $nextSession['duration']; ?> min</span>
                                    <span><i class="fas fa-book mr-1"></i><?php echo htmlspecialchars($nextSession['subject_name']); ?></span>
                                </div>
                                <?php if ($isLive || $hasStarted): ?>
                                    <a href="<?php echo htmlspecialchars($nextSession['meeting_link']); ?>" target="_blank" class="px-6 py-2 bg-green-500 text-white rounded-lg font-semibold hover:bg-green-600 transition">
                                        <i class="fas fa-video mr-2"></i>Join Now
                                    </a>
                                <?php else: ?>
                                    <div class="px-6 py-2 bg-gray-100 text-gray-500 rounded-lg font-semibold">
                                        <i class="fas fa-hourglass-half mr-2"></i><?php echo $timeDisplay; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                            <i class="fas fa-calendar-times text-4xl text-gray-300 mb-4"></i>
                            <p class="text-gray-500">No upcoming sessions</p>
                            <a href="sessions.php" class="inline-block mt-4 text-purple-600 hover:underline">Browse sessions</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="font-semibold mb-4">Quick Actions</h3>
                        <div class="space-y-2">
                            <a href="sessions.php" class="block w-full px-4 py-3 bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-100 transition text-left">
                                <i class="fas fa-video mr-2"></i>View All Sessions
                            </a>
                            <a href="recordings.php" class="block w-full px-4 py-3 bg-purple-50 text-purple-600 rounded-lg hover:bg-purple-100 transition text-left">
                                <i class="fas fa-play-circle mr-2"></i>Browse Recordings
                            </a>
                            <a href="attendance.php" class="block w-full px-4 py-3 bg-green-50 text-green-600 rounded-lg hover:bg-green-100 transition text-left">
                                <i class="fas fa-calendar-check mr-2"></i>Check Attendance
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Notifications Panel -->
    <div id="notificationsPanel" class="fixed right-0 top-16 h-[calc(100vh-4rem)] w-80 bg-white border-l shadow-2xl transform translate-x-full transition-transform z-50 overflow-y-auto">
        <div class="p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold">Notifications</h3>
                <button onclick="toggleNotifications()" class="p-1 hover:bg-gray-100 rounded">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="space-y-3">
                <?php foreach ($notifications as $notif): ?>
                    <div class="p-4 rounded-lg <?php echo $notif['is_read'] ? 'bg-gray-50' : 'bg-purple-50'; ?>">
                        <div class="flex items-start space-x-3">
                            <i class="fas <?php echo $notif['type'] === 'session' ? 'fa-video' : ($notif['type'] === 'recording' ? 'fa-play-circle' : 'fa-bell'); ?> text-purple-600 mt-1"></i>
                            <div class="flex-1">
                                <h4 class="font-medium text-sm"><?php echo htmlspecialchars($notif['title']); ?></h4>
                                <p class="text-xs text-gray-500 mt-1"><?php echo htmlspecialchars($notif['message']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('-translate-x-full');
            if (overlay) {
                overlay.classList.toggle('hidden');
            }
        }
        
        function toggleNotifications() {
            document.getElementById('notificationsPanel').classList.toggle('translate-x-full');
        }
    </script>
</body>
</html>

