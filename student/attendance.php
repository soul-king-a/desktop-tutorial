<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Attendance.php';
$attendanceModel = new Attendance($pdo);
$history = $attendanceModel->getStudentHistory($_SESSION['user_id']);
$rate = $attendanceModel->getAttendanceRate($_SESSION['user_id']);
$hours = $attendanceModel->getTotalHours($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - EduConnect</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-purple-600 hover:bg-purple-50 px-3 py-2 rounded-lg"><i class="fas fa-home mr-2"></i>Dashboard</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>
    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Attendance Record</h1>
                <p class="text-gray-500 mt-1">Track your class attendance history</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="text-3xl font-bold text-purple-600"><?php echo $rate; ?>%</div>
                    <p class="text-gray-500">Attendance Rate</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="text-3xl font-bold text-green-600"><?php echo count($history); ?></div>
                    <p class="text-gray-500">Total Classes</p>
                </div>
                <div class="bg-white rounded-xl shadow-sm border p-6">
                    <div class="text-3xl font-bold text-blue-600"><?php echo $hours; ?>h</div>
                    <p class="text-gray-500">Hours Learned</p>
                </div>
            </div>
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Session</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Subject</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($history as $record): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 font-medium"><?php echo htmlspecialchars($record['session_title']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($record['subject_name']); ?></td>
                            <td class="px-6 py-4 text-gray-500"><?php echo date('M d, Y', strtotime($record['session_title'])); ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php echo $record['status'] === 'present' ? 'bg-green-100 text-green-600' : ($record['status'] === 'absent' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600'); ?>">
                                    <?php echo ucfirst($record['status']); ?>
                                </span>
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

