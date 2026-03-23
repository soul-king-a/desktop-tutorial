<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Subject.php';

$userModel = new User($pdo);
$subjectModel = new Subject($pdo);

$users = $userModel->getAll();
$subjects = $subjectModel->getActive();

// Handle add user
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['password'] ?? 'password123';
    
    if ($userModel->getByEmail($email)) {
        $error = 'Email already exists';
    } else {
        $userId = $userModel->register($name, $email, $password, $role);
        if ($userId) {
            $success = 'User added successfully';
            $users = $userModel->getAll();
        } else {
            $error = 'Failed to add user';
        }
    }
}

// Handle edit user
if (isset($_POST['edit_user'])) {
    $userId = $_POST['user_id'];
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $status = $_POST['status'];
    
    $updateData = [
        'name' => $name,
        'email' => $email,
        'role' => $role,
        'status' => $status
    ];
    
    if ($userModel->update($userId, $updateData)) {
        $success = 'User updated successfully';
        $users = $userModel->getAll();
    } else {
        $error = 'Failed to update user';
    }
}

// Handle delete user
if (isset($_POST['delete_user'])) {
    $userId = $_POST['user_id'];
    if ($userModel->delete($userId)) {
        $success = 'User deleted successfully';
        $users = $userModel->getAll();
    } else {
        $error = 'Failed to delete user';
    }
}

// Handle assign course to tutor
if (isset($_POST['assign_course'])) {
    $tutorId = $_POST['tutor_id'];
    $courseId = $_POST['course_id'];
    $subjectModel->assignCourseToTutor($tutorId, $courseId);
    $success = 'Course assigned to tutor';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - EduConnect</title>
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
                    <span class="ml-2 px-2 py-1 bg-red-100 text-red-600 text-xs rounded">Admin</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg">Dashboard</a>
                    <a href="users.php" class="text-red-600 bg-red-50 px-3 py-2 rounded-lg">Users</a>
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
                <h1 class="text-3xl font-bold text-gray-800">Manage Users</h1>
                <p class="text-gray-500 mt-1">Add, edit, and manage system users</p>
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

            <!-- Add User Form -->
<div class="bg-white rounded-xl shadow-sm border p-6 mb-8" id="editModal" style="display: none;">
                <h2 class="text-lg font-semibold mb-4">Edit User</h2>
                <form method="POST" id="editForm">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <input type="text" name="name" id="edit_name" placeholder="Full Name" required class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                        <input type="email" name="email" id="edit_email" placeholder="Email Address" required class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <select name="role" id="edit_role" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                            <option value="student">Student</option>
                            <option value="tutor">Tutor</option>
                            <option value="admin">Admin</option>
                        </select>
                        <select name="status" id="edit_status" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <div></div>
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" name="edit_user" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                            <i class="fas fa-save mr-2"></i>Update User
                        </button>
                        <button type="button" onclick="closeEditModal()" class="px-6 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Assign Course to Tutor -->
            <div class="bg-white rounded-xl shadow-sm border p-6 mb-8">
                <h2 class="text-lg font-semibold mb-4">Assign Course to Tutor</h2>
                <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <select name="tutor_id" required class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Select Tutor</option>
                        <?php foreach ($userModel->getTutors() as $tutor): ?>
                            <option value="<?php echo $tutor['id']; ?>"><?php echo htmlspecialchars($tutor['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="course_id" required class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-red-500">
                        <option value="">Select Course</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?php echo $sub['id']; ?>"><?php echo htmlspecialchars($sub['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="assign_course" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition">
                        <i class="fas fa-link mr-2"></i>Assign Course
                    </button>
                </form>
            </div>

            <!-- Users Table -->
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Email</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($users as $user): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <img src="<?php echo $user['avatar'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($user['name']); ?>" class="w-10 h-10 rounded-full">
                                        <span class="font-medium"><?php echo htmlspecialchars($user['name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-500"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full <?php echo $user['role'] === 'admin' ? 'bg-red-100 text-red-600' : ($user['role'] === 'tutor' ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600'); ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full <?php echo $user['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600'; ?>">
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-gray-500"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-2">
                                        <button onclick="editUser(<?php echo $user['id']; ?>)" class="p-2 text-blue-600 hover:bg-blue-50 rounded">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" name="delete_user" class="p-2 text-red-600 hover:bg-red-50 rounded">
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
        </div>
    </main>
</body>
</html>

