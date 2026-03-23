<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User($pdo);

// Handle add tutor
if (isset($_POST['add_tutor'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, status) VALUES (?, ?, ?, 'tutor', 'active')");
        $stmt->execute([$name, $email, $password]);
        $success = 'Tutor added successfully!';
    } catch (Exception $e) {
        $error = 'Email already exists or error occurred';
    }
}

// Handle assign courses to tutor
if (isset($_POST['assign_courses'])) {
    $tutorId = $_POST['tutor_id'];
    $courseIds = $_POST['course_ids'] ?? [];
    
    // Remove old assignments
    $pdo->prepare("DELETE FROM tutor_courses WHERE tutor_id = ?")->execute([$tutorId]);
    
    // Add new assignments
    foreach ($courseIds as $courseId) {
        $pdo->prepare("INSERT INTO tutor_courses (tutor_id, course_id) VALUES (?, ?)")->execute([$tutorId, $courseId]);
    }
    
    $success = 'Courses assigned to tutor successfully!';
}

// Handle delete tutor
if (isset($_POST['delete_tutor'])) {
    $userModel->delete($_POST['tutor_id']);
    $success = 'Tutor deleted successfully!';
}

// Get all tutors
$tutors = $userModel->getTutors();

// Get all subjects
$stmt = $pdo->query("SELECT * FROM subjects WHERE status = 'active'");
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Tutors - EduConnect Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>* { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50">
    <nav class="bg-white shadow-sm border-b fixed top-0 w-full z-40">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-purple-500 to-pink-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-graduation-cap text-white"></i>
                    </div>
                    <span class="font-bold text-xl">EduConnect Admin</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Dashboard</a>
                    <a href="users.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Users</a>
                    <a href="students.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Students</a>
                    <a href="tutors.php" class="text-purple-600 bg-purple-50 px-3 py-2 rounded-lg">Tutors</a>
                    <a href="sessions.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Sessions</a>
                    <a href="courses.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Courses</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Manage Tutors</h1>
                <p class="text-gray-500 mt-1">Create tutors and assign courses to them</p>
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

            <!-- Add Tutor Form -->
            <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4">Add New Tutor</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="text" name="name" placeholder="Tutor Name" required class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500">
                    <input type="email" name="email" placeholder="Email Address" required class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500">
                    <input type="password" name="password" placeholder="Password" required class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-purple-500">
                    <button type="submit" name="add_tutor" class="px-6 py-2 bg-purple-500 text-white rounded-lg font-semibold hover:bg-purple-600 transition">
                        <i class="fas fa-plus mr-2"></i>Add Tutor
                    </button>
                </form>
            </div>

            <!-- Tutors Table -->
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Tutor</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Assigned Courses</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Total Students</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($tutors as $tutor): 
                            // Get assigned courses
                            $stmt = $pdo->prepare("SELECT s.* FROM subjects s JOIN tutor_courses tc ON s.id = tc.course_id WHERE tc.tutor_id = ?");
                            $stmt->execute([$tutor['id']]);
                            $assignedCourses = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            // Get student count
                            $stmt = $pdo->prepare("SELECT COUNT(DISTINCT student_id) as cnt FROM sessions WHERE tutor_id = ?");
                            $stmt->execute([$tutor['id']]);
                            $studentCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <img src="<?php echo $tutor['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($tutor['name']); ?>" class="w-10 h-10 rounded-full">
                                    <span class="font-medium"><?php echo htmlspecialchars($tutor['name']); ?></span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($tutor['email']); ?></td>
                            <td class="px-6 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach ($assignedCourses as $course): ?>
                                        <span class="px-2 py-1 bg-green-100 text-green-600 text-xs rounded"><?php echo htmlspecialchars($course['name']); ?></span>
                                    <?php endforeach; ?>
                                    <?php if (empty($assignedCourses)): ?>
                                        <span class="text-gray-400 text-sm">None</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-gray-500"><?php echo $studentCount; ?></td>
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <!-- Assign Courses Form -->
                                    <form method="POST" class="flex items-center space-x-2">
                                        <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                        <select name="course_ids[]" multiple class="text-sm border rounded px-2 py-1 h-8 w-32">
                                            <?php foreach ($subjects as $subject): ?>
                                                <option value="<?php echo $subject['id']; ?>" <?php echo in_array($subject['id'], array_column($assignedCourses, 'id')) ? 'selected' : ''; ?>><?php echo htmlspecialchars($subject['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="assign_courses" class="text-blue-600 hover:text-blue-800 text-sm">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </form>
                                    <!-- Delete Form -->
                                    <form method="POST" onsubmit="return confirm('Delete this tutor?');">
                                        <input type="hidden" name="tutor_id" value="<?php echo $tutor['id']; ?>">
                                        <button type="submit" name="delete_tutor" class="text-red-600 hover:text-red-800">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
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

