<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Session.php';
require_once __DIR__ . '/../models/Subject.php';
$sessionModel = new Session($pdo);
$subjectModel = new Subject($pdo);
$subjects = $subjectModel->getActive();

    if (isset($_POST['create'])) {
$data = [
            'title' => $_POST['title'],
            'description' => $_POST['description'],
            'subject_id' => $_POST['subject_id'],
            'date_time' => $_POST['date_time'],
            'duration' => $_POST['duration'],
            'tutor_id' => $_SESSION['user_id'],
            'meeting_platform' => $_POST['platform'] ?? 'mirotalk'
        ];
        $id = $sessionModel->create($data);
        if ($id) {
            $link = $sessionModel->generateMeetingLink($id, $data['meeting_platform']);
            $sessionModel->update($id, ['meeting_link' => $link]);
            
            // Auto-enroll assigned students if checked
            if (isset($_POST['share_assigned']) && $_POST['share_assigned']) {
                require_once __DIR__ . '/../services/AssignmentService.php';
                require_once __DIR__ . '/../services/Database.php';
                $db = new Database("mysql:host=localhost;dbname=tutora", "root", "vikinganson");
                $assignmentService = new AssignmentService($db);
                $assignedStudents = $assignmentService->getStudentTutors($_SESSION['user_id']);
                foreach ($assignedStudents as $student) {
                    $sessionModel->enrollStudent($id, $student['id']);
                }
                $success = 'Session created & shared with ' . count($assignedStudents) . ' assigned students! Link: ' . $link;
            } else {
                $success = 'Session created! Meeting link: ' . $link;
            }
        } else {
            $error = 'Failed to create session';
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Session - EduConnect</title>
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
                    <div class="w-10 h-10 bg-gradient-to-br from-green-500 to-teal-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-green-600 hover:bg-green-50 px-3 py-2 rounded-lg"><i class="fas fa-home mr-2"></i>Dashboard</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>
    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Create New Session</h1>
                <p class="text-gray-500 mt-1">Schedule a live tutoring session</p>
            </div>
            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg"><?php echo $error; ?></div>
            <?php endif; ?>
            <div class="bg-white rounded-xl shadow-sm border p-8">
                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Session Title</label>
                        <input type="text" name="title" required class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                        <select name="subject_id" required class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500">
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date & Time</label>
                            <input type="datetime-local" name="date_time" required class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Duration (min)</label>
                            <input type="number" name="duration" value="60" min="15" max="180" required class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>
    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Meeting Platform</label>
                        <select name="platform" class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="jaas" selected>JaaS WebRTC (Recommended)</option>
                            <option value="jitsi">Jitsi Meet</option>
                            <option value="zoom">Zoom</option>
                            <option value="teams">Microsoft Teams</option>
                        </select>
                    </div>
                    <div class="pt-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="share_assigned" class="rounded border-gray-300 text-green-600 focus:ring-green-500">
                            <span class="ml-2 text-sm text-gray-700">Share with my assigned students (auto-enroll)</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="4" class="w-full px-4 py-3 rounded-lg border focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                    </div>
                    <button type="submit" name="create" class="w-full px-6 py-3 bg-gradient-to-r from-green-500 to-teal-600 text-white rounded-lg font-semibold hover:opacity-90 transition">
                        <i class="fas fa-plus-circle mr-2"></i>Create Session
                    </button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>

