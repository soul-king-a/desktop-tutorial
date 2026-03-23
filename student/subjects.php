<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Subject.php';
require_once __DIR__ . '/../models/User.php';

$subjectModel = new Subject($pdo);
$userModel = new User($pdo);

$subjects = $subjectModel->getActive();
$enrolledSubjects = $userModel->getEnrolledSubjects($_SESSION['user_id']);
$enrolledIds = array_column($enrolledSubjects, 'id');

// Handle enrollment
if (isset($_POST['enroll'])) {
    $subjectId = $_POST['subject_id'];
    $userModel->enrollInSubject($_SESSION['user_id'], $subjectId);
    $success = 'Successfully enrolled in subject!';
    // Refresh enrolled subjects
    $enrolledSubjects = $userModel->getEnrolledSubjects($_SESSION['user_id']);
    $enrolledIds = array_column($enrolledSubjects, 'id');
}

// Handle unenrollment
if (isset($_POST['unenroll'])) {
    $subjectId = $_POST['subject_id'];
    $userModel->unenrollFromSubject($_SESSION['user_id'], $subjectId);
    $success = 'Successfully unenrolled from subject.';
    $enrolledSubjects = $userModel->getEnrolledSubjects($_SESSION['user_id']);
    $enrolledIds = array_column($enrolledSubjects, 'id');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subjects - EduConnect</title>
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
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg"><i class="fas fa-home mr-2"></i>Dashboard</a>
                    <a href="sessions.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg"><i class="fas fa-video mr-2"></i>Sessions</a>
                    <a href="attendance.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg"><i class="fas fa-calendar-check mr-2"></i>Attendance</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">My Subjects</h1>
                <p class="text-gray-500 mt-1">Browse and manage your enrolled subjects</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                </div>
            <?php endif; ?>

            <!-- Enrolled Subjects -->
            <div class="mb-8">
                <h2 class="text-xl font-semibold mb-4">Enrolled Subjects (<?php echo count($enrolledSubjects); ?>)</h2>
                <?php if (!empty($enrolledSubjects)): ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($enrolledSubjects as $subject): ?>
                            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                                <div class="h-2 bg-gradient-to-r from-<?php echo $subject['color']; ?>-400 to-<?php echo $subject['color']; ?>-600"></div>
                                <div class="p-6">
                                    <div class="flex items-center justify-between mb-4">
                                        <div class="w-14 h-14 bg-<?php echo $subject['color']; ?>-100 rounded-xl flex items-center justify-center">
                                            <i class="fas <?php echo $subject['icon']; ?> text-<?php echo $subject['color']; ?>-600 text-2xl"></i>
                                        </div>
                                        <span class="px-3 py-1 bg-green-100 text-green-600 text-xs rounded-full">Enrolled</span>
                                    </div>
                                    <h3 class="font-semibold text-lg mb-2"><?php echo htmlspecialchars($subject['name']); ?></h3>
                                    <p class="text-sm text-gray-500 mb-4"><?php echo htmlspecialchars($subject['description'] ?? 'No description'); ?></p>
                                    <form method="POST">
                                        <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                        <button type="submit" name="unenroll" class="w-full px-4 py-2 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 transition">
                                            <i class="fas fa-minus-circle mr-2"></i>Unenroll
                                        </button>
                                    </form>
                                </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="bg-white rounded-xl shadow-sm border p-8 text-center">
                        <i class="fas fa-book-open text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500">You haven't enrolled in any subjects yet</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Available Subjects -->
            <div>
                <h2 class="text-xl font-semibold mb-4">Available Subjects</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($subjects as $subject): 
                        $isEnrolled = in_array($subject['id'], $enrolledIds);
                    ?>
                        <div class="bg-white rounded-xl shadow-sm border overflow-hidden <?php echo $isEnrolled ? 'opacity-60' : ''; ?>">
                            <div class="h-2 bg-gradient-to-r from-<?php echo $subject['color']; ?>-400 to-<?php echo $subject['color']; ?>-600"></div>
                            <div class="p-6">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="w-14 h-14 bg-<?php echo $subject['color']; ?>-100 rounded-xl flex items-center justify-center">
                                        <i class="fas <?php echo $subject['icon']; ?> text-<?php echo $subject['color']; ?>-600 text-2xl"></i>
                                    </div>
                                    <?php if ($isEnrolled): ?>
                                        <span class="px-3 py-1 bg-green-100 text-green-600 text-xs rounded-full">Enrolled</span>
                                    <?php else: ?>
                                        <span class="px-3 py-1 bg-gray-100 text-gray-600 text-xs rounded-full">Available</span>
                                    <?php endif; ?>
                                </div>
                                <h3 class="font-semibold text-lg mb-2"><?php echo htmlspecialchars($subject['name']); ?></h3>
                                <p class="text-sm text-gray-500 mb-4"><?php echo htmlspecialchars($subject['description'] ?? 'No description'); ?></p>
                                
                                <?php if ($isEnrolled): ?>
                                    <button disabled class="w-full px-4 py-2 bg-green-100 text-green-600 rounded-lg cursor-not-allowed">
                                        <i class="fas fa-check mr-2"></i>Already Enrolled
                                    </button>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="subject_id" value="<?php echo $subject['id']; ?>">
                                        <button type="submit" name="enroll" class="w-full px-4 py-2 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg hover:opacity-90 transition">
                                            <i class="fas fa-plus mr-2"></i>Enroll Now
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
        </div>
    </main>
</body>
</html>
