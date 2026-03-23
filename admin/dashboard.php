<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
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

// Get statistics
$userStats = $userModel->getStats();
$sessionStats = $sessionModel->getStats();
$subjects = $subjectModel->getActive();
$allUsers = $userModel->getAll();
$allSessions = $sessionModel->getAll();

// Handle user actions
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['pass'] ?? 'password123';
    
    if ($userModel->getByEmail($email)) {
        $error = 'Email already exists';
    } else {
        $userId = $userModel->register($name, $email, $password, $role);
        if ($userId) {
            $success = 'User added successfully';
        } else {
            $error = 'Failed to add user';
        }
    }
}

if (isset($_POST['delete_user'])) {
    $userIdToDelete = $_POST['user_id'];
    if ($userModel->delete($userIdToDelete)) {
        $success = 'User deleted successfully';
    } else {
        $error = 'Failed to delete user';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                        <div class="w-10 h-10 bg-gradient-to-br from-red-500 to-orange-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-white"></i>
                        </div>
                        <span class="font-bold text-xl hidden sm:block">EduConnect</span>
                        <span class="ml-2 px-2 py-1 bg-red-100 text-red-600 text-xs rounded">Admin</span>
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
                <span class="inline-block mt-2 px-3 py-1 bg-red-100 text-red-600 text-xs rounded-full">Administrator</span>
            </div>
            <nav class="space-y-2">
                <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-red-50 text-red-600">
                    <i class="fas fa-chart-line w-5"></i><span>Dashboard</span>
                </a>
                <a href="users.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-users-cog w-5"></i><span>Users</span>
                </a>
                <a href="students.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-user-graduate w-5"></i><span>Students</span>
                </a>
                <a href="tutors.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-chalkboard-teacher w-5"></i><span>Tutors</span>
                </a>
                <a href="sessions.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-video w-5"></i><span>Sessions</span>
                </a>
                <a href="courses.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-book w-5"></i><span>Courses</span>
                </a>
                 <a href="tutors.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-book w-5"></i><span>Tutors</span>
                </a>
                <a href="reports.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-50 text-gray-600">
                    <i class="fas fa-file-alt w-5"></i><span>Reports</span>
                </a>
            </nav>
        </div>
    </aside>

    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="p-6 lg:p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Admin Dashboard</h1>
                <p class="text-gray-500 mt-1">System overview and analytics</p>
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

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-blue-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $userStats['total_users']; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Total Users</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-graduate text-green-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $userStats['total_students']; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Students</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-chalkboard-teacher text-purple-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $userStats['total_tutors']; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Tutors</h3>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-video text-orange-600 text-xl"></i>
                        </div>
                        <span class="text-2xl font-bold"><?php echo $sessionStats['total_sessions']; ?></span>
                    </div>
                    <h3 class="text-sm text-gray-500">Total Sessions</h3>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="text-xl font-semibold mb-4">Sessions Overview</h2>
                    <canvas id="sessionsChart" height="200"></canvas>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="text-xl font-semibold mb-4">User Distribution</h2>
                    <canvas id="userChart" height="200"></canvas>
                </div>
            </div>

            <!-- Recent Activity & Quick Actions -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm border p-6">
                    <h2 class="text-xl font-semibold mb-4">Recent Users</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Name</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Email</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <?php foreach (array_slice($allUsers, 0, 5) as $u): ?>
                                    <tr>
                                        <td class="px-4 py-3"><?php echo htmlspecialchars($u['name']); ?></td>
                                        <td class="px-4 py-3 text-gray-500"><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 text-xs rounded-full <?php echo $u['role'] === 'admin' ? 'bg-red-100 text-red-600' : ($u['role'] === 'tutor' ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600'); ?>">
                                                <?php echo ucfirst($u['role']); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-1 text-xs rounded-full <?php echo $u['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>">
                                                <?php echo ucfirst($u['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="space-y-6">
                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="font-semibold mb-4">Add New User</h3>
                        <form method="POST" class="space-y-3">
                            <input type="text" name="name" placeholder="Full Name" required class="w-full px-3 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                            <input type="email" name="email" placeholder="Email Address" required class="w-full px-3 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                            <select name="role" class="w-full px-3 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                                <option value="student">Student</option>
                                <option value="tutor">Tutor</option>
                                <option value="admin">Admin</option>
                            </select>
                            <input type="password" name="pass" placeholder="Password" class="w-full px-3 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                            <button type="submit" name="add_user" class="w-full px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                                <i class="fas fa-user-plus mr-2"></i>Add User
                            </button>
                        </form>
                    </div>

                    <div class="bg-white rounded-xl shadow-sm border p-6">
                        <h3 class="font-semibold mb-4">Quick Stats</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-500">Active Sessions</span>
                                <span class="font-semibold"><?php echo $sessionStats['upcoming_sessions']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Completed</span>
                                <span class="font-semibold"><?php echo $sessionStats['completed_sessions']; ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-500">Subjects</span>
                                <span class="font-semibold"><?php echo count($subjects); ?></span>
                            </div>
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
        
        // Responsive navbar
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                document.getElementById('sidebar').classList.remove('-translate-x-full');
            }
        });

        // Initialize Charts
        new Chart(document.getElementById('sessionsChart'), {
            type: 'bar',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [{
                    label: 'Sessions',
                    data: [12, 19, 15, 25, 22, 18, 10],
                    backgroundColor: 'rgba(239, 68, 68, 0.5)',
                    borderColor: 'rgb(239, 68, 68)',
                    borderWidth: 2
                }]
            },
            options: { responsive: true, plugins: { legend: { display: false } } }
        });

        new Chart(document.getElementById('userChart'), {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Tutors', 'Admins'],
                datasets: [{
                    data: [<?php echo $userStats['total_students']; ?>, <?php echo $userStats['total_tutors']; ?>, 1],
                    backgroundColor: ['rgba(59, 130, 246, 0.7)', 'rgba(16, 185, 129, 0.7)', 'rgba(239, 68, 68, 0.7)']
                }]
            },
            options: { responsive: true }
        });
    </script>
</body>
</html>

