<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/Subject.php';

$subjectModel = new Subject($pdo);
$subjects = $subjectModel->getAll();

// Add course
if (isset($_POST['add_course'])) {
    $data = [
        'name' => $_POST['name'],
        'description' => $_POST['description'],
        'icon' => $_POST['icon'] ?? 'fa-book',
        'color' => $_POST['color'] ?? 'blue'
    ];
    $subjectModel->create($data);
    $subjects = $subjectModel->getAll();
}

// Update course
if (isset($_POST['update_course'])) {
    $subjectModel->update($_POST['course_id'], [
        'name' => $_POST['name'],
        'description' => $_POST['description'],
        'icon' => $_POST['icon'],
        'color' => $_POST['color']
    ]);
    $subjects = $subjectModel->getAll();
}

// Delete course
if (isset($_POST['delete_course'])) {
    $subjectModel->delete($_POST['course_id']);
    $subjects = $subjectModel->getAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses - EduConnect Admin</title>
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
                    <div class="w-10 h-10 bg-gradient-to-br from-red-500 to-orange-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Dashboard</a>
                    <a href="users.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Users</a>
                    <a href="sessions.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Sessions</a>
                    <a href="courses.php" class="text-red-600 bg-red-50 px-3 py-2 rounded-lg">Courses</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>
    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Course Management</h1>
                <p class="text-gray-500 mt-1">Create and manage courses/subjects</p>
            </div>
            
            <!-- Add Course Form -->
            <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
                <h2 class="text-lg font-semibold mb-4">Add New Course</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <input type="text" name="name" placeholder="Course Name" required class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                    <input type="text" name="description" placeholder="Description" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                    <select name="icon" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="fa-calculator">Math</option>
                        <option value="fa-atom">Physics</option>
                        <option value="fa-flask">Chemistry</option>
                        <option value="fa-dna">Biology</option>
                        <option value="fa-book">English</option>
                        <option value="fa-code">Computer</option>
                        <option value="fa-history">History</option>
                    </select>
                    <select name="color" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="blue">Blue</option>
                        <option value="purple">Purple</option>
                        <option value="green">Green</option>
                        <option value="red">Red</option>
                        <option value="orange">Orange</option>
                        <option value="teal">Teal</option>
                    </select>
                    <button type="submit" name="add_course" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                        <i class="fas fa-plus mr-2"></i>Add Course
                    </button>
                </form>
            </div>

            <!-- Courses Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($subjects as $course): ?>
                <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                    <div class="h-2 bg-gradient-to-r from-<?php echo $course['color']; ?>-400 to-<?php echo $course['color']; ?>-600"></div>
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-14 h-14 bg-<?php echo $course['color']; ?>-100 rounded-xl flex items-center justify-center">
                                <i class="fas <?php echo $course['icon']; ?> text-<?php echo $course['color']; ?>-600 text-2xl"></i>
                            </div>
                            <span class="px-2 py-1 text-xs rounded-full <?php echo $course['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>">
                                <?php echo ucfirst($course['status']); ?>
                            </span>
                        </div>
                        <h3 class="font-semibold text-lg mb-2"><?php echo htmlspecialchars($course['name']); ?></h3>
                        <p class="text-sm text-gray-500 mb-4"><?php echo htmlspecialchars($course['description'] ?? 'No description'); ?></p>
                        <div class="flex items-center justify-between pt-4 border-t">
                            <form method="POST" class="inline">
                                <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                <button type="submit" name="delete_course" onclick="return confirm('Delete this course?')" class="p-2 text-red-600 hover:bg-red-50 rounded">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</body>
</html>

