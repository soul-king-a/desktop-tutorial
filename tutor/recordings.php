<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'tutor') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$tutorId = $_SESSION['user_id'];

// Handle upload recording with permissions
if (isset($_POST['upload_recording'])) {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $sessionId = $_POST['session_id'];
    $subjectId = $_POST['subject_id'];
    $fileUrl = $_POST['file_url'];
    $duration = $_POST['duration'];
    
    // Permission settings
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    $canDownload = isset($_POST['can_download']) ? 1 : 0;
    $allowedStudents = $_POST['allowed_students'] ?? [];
    $allowedStudentsJson = json_encode($allowedStudents);
    
    $thumbnailUrl = 'https://images.unsplash.com/photo-1509228627152-72ae9ae6848d?w=400';
    
    $sql = "INSERT INTO recordings (title, description, session_id, tutor_id, subject_id, file_url, thumbnail_url, duration, status, is_public, allowed_students, can_download) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'published', ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$title, $description, $sessionId, $tutorId, $subjectId, $fileUrl, $thumbnailUrl, $duration, $isPublic, $allowedStudentsJson, $canDownload]);
    
    $success = 'Recording uploaded successfully with permissions set!';
}

// Handle update permissions
if (isset($_POST['update_permissions'])) {
    $recordingId = $_POST['recording_id'];
    $isPublic = isset($_POST['is_public']) ? 1 : 0;
    $canDownload = isset($_POST['can_download']) ? 1 : 0;
    $allowedStudents = $_POST['allowed_students'] ?? [];
    $allowedStudentsJson = json_encode($allowedStudents);
    
    $stmt = $pdo->prepare("UPDATE recordings SET is_public = ?, allowed_students = ?, can_download = ? WHERE id = ? AND tutor_id = ?");
    $stmt->execute([$isPublic, $allowedStudentsJson, $canDownload, $recordingId, $tutorId]);
    
    $success = 'Recording permissions updated!';
}

// Handle delete recording
if (isset($_POST['delete_recording'])) {
    $stmt = $pdo->prepare("DELETE FROM recordings WHERE id = ? AND tutor_id = ?");
    $stmt->execute([$_POST['recording_id'], $tutorId]);
    $success = 'Recording deleted!';
}

// Get my recordings
$stmt = $pdo->prepare("
    SELECT r.*, s.title as session_title, sub.name as subject_name
    FROM recordings r
    LEFT JOIN sessions s ON r.session_id = s.id
    LEFT JOIN subjects sub ON r.subject_id = sub.id
    WHERE r.tutor_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$tutorId]);
$recordings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get my completed sessions
$stmt = $pdo->prepare("
    SELECT s.*, sub.name as subject_name
    FROM sessions s
    JOIN subjects sub ON s.subject_id = sub.id
    WHERE s.tutor_id = ? AND s.status = 'completed'
    ORDER BY s.date_time DESC
");
$stmt->execute([$tutorId]);
$completedSessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get subjects
$stmt = $pdo->query("SELECT * FROM subjects WHERE status = 'active'");
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get my students for permission selection
$stmt = $pdo->prepare("
    SELECT DISTINCT u.id, u.name, u.email
    FROM users u
    JOIN session_students ss ON u.id = ss.student_id
    JOIN sessions s ON ss.session_id = s.id
    WHERE s.tutor_id = ?
    ORDER BY u.name
");
$stmt->execute([$tutorId]);
$myStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Recordings - EduConnect Tutor</title>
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
                    <a href="students.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Students</a>
                    <a href="recordings.php" class="text-green-600 bg-green-50 px-3 py-2 rounded-lg">Recordings</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">My Recordings</h1>
                <p class="text-gray-500 mt-1">Manage and upload session recordings</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Upload Section -->
            <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4">Upload New Recording</h2>
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Recording Title</label>
                            <input type="text" name="title" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Session (optional)</label>
                            <select name="session_id" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                <option value="">Select session</option>
                                <?php foreach ($completedSessions as $session): ?>
                                    <option value="<?php echo $session['id']; ?>"><?php echo htmlspecialchars($session['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Subject</label>
                            <select name="subject_id" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                <option value="">Select subject</option>
                                <?php foreach ($subjects as $subject): ?>
                                    <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Duration (minutes)</label>
                            <input type="number" name="duration" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Video URL</label>
                        <input type="url" name="file_url" required placeholder="https://example.com/video.mp4" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" rows="3" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"></textarea>
                    </div>
                    
                    <!-- Permission Settings -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="font-semibold mb-3">Access Permissions</h3>
                        <div class="space-y-3">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_public" class="mr-2">
                                <span class="text-sm">Make recording public (all students can view)</span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="can_download" class="mr-2">
                                <span class="text-sm">Allow students to download</span>
                            </label>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Specific Students (if not public)</label>
                                <select name="allowed_students[]" multiple class="w-full px-3 py-2 border rounded-lg text-sm">
                                    <option value="">Select specific students...</option>
                                    <?php foreach ($myStudents as $student): ?>
                                        <option value="<?php echo $student['id']; ?>"><?php echo htmlspecialchars($student['name'] . ' (' . $student['email'] . ')'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple students</p>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="upload_recording" class="px-6 py-2 bg-green-500 text-white rounded-lg font-semibold hover:bg-green-600 transition">
                        <i class="fas fa-upload mr-2"></i>Upload Recording
                    </button>
                </form>
            </div>

            <!-- Recordings Grid -->
            <h2 class="text-xl font-semibold mb-4">My Uploaded Recordings</h2>
            <?php if (!empty($recordings)): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($recordings as $recording): ?>
                        <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                            <div class="relative">
                                <img src="<?php echo htmlspecialchars($recording['thumbnail_url']); ?>" class="w-full h-40 object-cover">
                                <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 hover:opacity-100 transition">
                                    <a href="<?php echo htmlspecialchars($recording['file_url']); ?>" target="_blank" class="w-14 h-14 bg-white rounded-full flex items-center justify-center">
                                        <i class="fas fa-play text-green-600 text-xl ml-1"></i>
                                    </a>
                                </div>
                                <span class="absolute top-2 right-2 px-2 py-1 bg-black bg-opacity-70 text-white text-xs rounded">
                                    <?php echo $recording['duration']; ?> min
                                </span>
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold mb-1"><?php echo htmlspecialchars($recording['title']); ?></h3>
                                <p class="text-sm text-gray-500 mb-2"><?php echo htmlspecialchars($recording['subject_name'] ?? 'General'); ?></p>
                                <div class="flex items-center justify-between text-xs text-gray-500">
                                    <span><?php echo date('M d, Y', strtotime($recording['created_at'])); ?></span>
                                    <span><i class="fas fa-eye mr-1"></i><?php echo $recording['views']; ?> views</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                    <i class="fas fa-video-slash text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No recordings uploaded yet</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

