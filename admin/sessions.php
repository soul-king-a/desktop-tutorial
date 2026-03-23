<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Session.php';

$sessionModel = new Session($pdo);
$sessions = $sessionModel->getAll();

// Handle session actions
if (isset($_POST['cancel_session'])) {
    $sessionModel->cancelSession($_POST['session_id']);
    $sessions = $sessionModel->getAll();
}
if (isset($_POST['delete_session'])) {
    $sessionModel->delete($_POST['session_id']);
    $sessions = $sessionModel->getAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sessions - EduConnect Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-red-500 to-orange-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Dashboard</a>
                    <a href="users.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Users</a>
                    <a href="sessions.php" class="text-red-600 bg-red-50 px-3 py-2 rounded-lg">Sessions</a>
                    <a href="courses.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Courses</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>
    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Session Management</h1>
                <p class="text-gray-500 mt-1">Monitor all sessions and their status</p>
            </div>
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
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Session</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Tutor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Subject</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($sessions as $session): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium"><?php echo htmlspecialchars($session['title']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($session['tutor_name']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($session['subject_name']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo date('M d, Y h:i A', strtotime($session['date_time'])); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $session['status'] === 'live' ? 'bg-green-100 text-green-600' : ($session['status'] === 'scheduled' ? 'bg-blue-100 text-blue-600' : ($session['status'] === 'completed' ? 'bg-purple-100 text-purple-600' : 'bg-red-100 text-red-600')); ?>">
                                    <?php echo ucfirst($session['status']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <?php if ($session['status'] === 'scheduled'): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" name="cancel_session" class="p-2 text-yellow-600 hover:bg-yellow-50 rounded" title="Cancel">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this session?');">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" name="delete_session" class="p-2 text-red-600 hover:bg-red-50 rounded" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>

