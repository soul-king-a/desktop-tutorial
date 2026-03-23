<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User($pdo);
$tutorId = $_SESSION['user_id'];

// Get all students
$allStudents = $userModel->getStudents();

// Get students enrolled in tutor's sessions
require_once __DIR__ . '/../services/AssignmentService.php';
require_once __DIR__ . '/../services/Database.php';
$db = new Database("mysql:host=localhost;dbname=tutora", "root", "vikinganson");
$assignmentService = new AssignmentService($db);
$myStudents = $assignmentService->getStudentTutors($tutorId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Students - EduConnect Tutor</title>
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
                    <a href="sessions.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Sessions</a>
                    <a href="create-session.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Create</a>
                    <a href="students.php" class="text-green-600 bg-green-50 px-3 py-2 rounded-lg">Students</a>
                    <a href="recordings.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Recordings</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">My Students</h1>
                <p class="text-gray-500 mt-1">Students enrolled in your sessions</p>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-2xl font-bold"><?php echo count($myStudents); ?></div>
                            <div class="text-gray-500">My Students</div>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-users text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-2xl font-bold"><?php echo count($allStudents); ?></div>
                            <div class="text-gray-500">Total Students</div>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-user-graduate text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-2xl font-bold">
                                <?php 
                                $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM sessions WHERE tutor_id = ?");
                                $stmt->execute([$tutorId]);
                                echo $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
                                ?>
                            </div>
                            <div class="text-gray-500">Total Sessions</div>
                        </div>
                        <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-video text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students List -->
            <?php if (!empty($myStudents)): ?>
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Subject</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($myStudents as $student): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <img src="<?php echo $student['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($student['name']); ?>" class="w-10 h-10 rounded-full">
                                        <span class="font-medium"><?php echo htmlspecialchars($student['name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($student['email']); ?></td>
                                <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($student['subject_name']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full <?php echo $student['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>">
                                        <?php echo ucfirst($student['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                    <i class="fas fa-users text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No students enrolled in your sessions yet</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

