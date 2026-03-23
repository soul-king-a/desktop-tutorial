<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Session.php';

$sessionModel = new Session($pdo);
$userId = $_SESSION['user_id'];
$sessions = $sessionModel->getAll(['tutor_id' => $userId]);

// Handle start session
if (isset($_POST['start_session'])) {
    $sessionId = $_POST['session_id'];
    $sessionModel->startSession($sessionId);
    $session = $sessionModel->getById($sessionId);
    header('Location: ' . $session['meeting_link']);
    exit;
}

// Handle end session
if (isset($_POST['end_session'])) {
    $sessionModel->endSession($_POST['session_id']);
    $success = 'Session ended successfully';
    $sessions = $sessionModel->getAll(['tutor_id' => $userId]);
}

// Handle cancel session
if (isset($_POST['cancel_session'])) {
    $sessionModel->cancelSession($_POST['session_id']);
    $sessions = $sessionModel->getAll(['tutor_id' => $userId]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sessions - EduConnect Tutor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-green-500 to-teal-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Dashboard</a>
                    <a href="sessions.php" class="text-green-600 bg-green-50 px-3 py-2 rounded-lg">Sessions</a>
                    <a href="create-session.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Create</a>
                    <a href="students.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Students</a>
                    <a href="recordings.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Recordings</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">My Sessions</h1>
                <p class="text-gray-500 mt-1">Manage and start your tutoring sessions</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Session Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-4">
                    <div class="text-2xl font-bold text-blue-600"><?php echo count(array_filter($sessions, function($s) { return $s['status'] === 'scheduled'; })); ?></div>
                    <div class="text-gray-500">Scheduled</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-4">
                    <div class="text-2xl font-bold text-green-600"><?php echo count(array_filter($sessions, function($s) { return $s['status'] === 'live'; })); ?></div>
                    <div class="text-gray-500">Live Now</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-4">
                    <div class="text-2xl font-bold text-purple-600"><?php echo count(array_filter($sessions, function($s) { return $s['status'] === 'completed'; })); ?></div>
                    <div class="text-gray-500">Completed</div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-4">
                    <div class="text-2xl font-bold text-red-600"><?php echo count(array_filter($sessions, function($s) { return $s['status'] === 'cancelled'; })); ?></div>
                    <div class="text-gray-500">Cancelled</div>
                </div>
            </div>

            <!-- Sessions List -->
            <div class="space-y-4">
                <?php foreach ($sessions as $session): ?>
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <div class="flex items-start justify-between">
                            <div class="flex items-start space-x-4">
                                <div class="w-14 h-14 bg-<?php echo $session['subject_color']; ?>-100 rounded-xl flex items-center justify-center">
                                    <i class="fas <?php echo $session['subject_icon']; ?> text-<?php echo $session['subject_color']; ?>-600 text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-lg"><?php echo htmlspecialchars($session['title']); ?></h3>
                                    <p class="text-gray-500"><?php echo htmlspecialchars($session['subject_name']); ?></p>
                                    <div class="flex items-center space-x-4 mt-2 text-sm text-gray-500">
                                        <span><i class="fas fa-calendar mr-1"></i><?php echo date('M d, Y h:i A', strtotime($session['date_time'])); ?></span>
                                        <span><i class="fas fa-clock mr-1"></i><?php echo $session['duration']; ?> min</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-3 py-1 text-xs rounded-full <?php echo $session['status'] === 'live' ? 'bg-green-100 text-green-600' : ($session['status'] === 'scheduled' ? 'bg-blue-100 text-blue-600' : ($session['status'] === 'completed' ? 'bg-purple-100 text-purple-600' : 'bg-red-100 text-red-600')); ?>">
                                    <?php echo ucfirst($session['status']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t flex items-center justify-between">
                            <?php if ($session['status'] === 'scheduled'): ?>
                                <form method="POST">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" name="start_session" class="px-6 py-2 bg-green-500 text-white rounded-lg font-semibold hover:bg-green-600 transition">
                                        <i class="fas fa-video mr-2"></i>Start Session
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('Cancel this session?');">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" name="cancel_session" class="px-4 py-2 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 transition">
                                        <i class="fas fa-times mr-2"></i>Cancel
                                    </button>
                                </form>
                            <?php elseif ($session['status'] === 'live'): ?>
                                <a href="<?php echo htmlspecialchars($session['meeting_link']); ?>" target="_blank" class="px-6 py-2 bg-green-500 text-white rounded-lg font-semibold hover:bg-green-600 transition">
                                    <i class="fas fa-external-link-alt mr-2"></i>Open Meeting
                                </a>
                                <form method="POST">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" name="end_session" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                                        <i class="fas fa-stop mr-2"></i>End Session
                                    </button>
                                </form>
                            <?php elseif ($session['status'] === 'completed'): ?>
                                <a href="recordings.php?session_id=<?php echo $session['id']; ?>" class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition">
                                    <i class="fas fa-upload mr-2"></i>Upload Recording
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($sessions)): ?>
                    <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                        <i class="fas fa-video-slash text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">No sessions created yet</p>
                        <a href="create-session.php" class="inline-block mt-4 text-green-600 hover:underline">Create your first session</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>

