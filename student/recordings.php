<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/../includes/config.php';

$studentId = $_SESSION['user_id'];

// Get recordings the student has access to:
// 1. Public recordings (is_public = 1)
// 2. Recordings where they are in the allowed_students list
// 3. Recordings from sessions they are enrolled in
$searchPattern = '%"' . $studentId . '"%';

$stmt = $pdo->prepare("
    SELECT DISTINCT r.*, sub.name as subject_name, sub.icon as subject_icon, sub.color as subject_color, u.name as tutor_name,
           CASE WHEN r.is_public = 1 THEN 1 ELSE 0 END as can_access,
           r.can_download
    FROM recordings r
    JOIN subjects sub ON r.subject_id = sub.id
    JOIN users u ON r.tutor_id = u.id
    LEFT JOIN sessions s ON r.session_id = s.id
    LEFT JOIN session_students ss ON s.id = ss.session_id AND ss.student_id = ?
    WHERE r.status = 'published'
    AND (
        r.is_public = 1 
        OR ss.student_id = ?
        OR r.allowed_students LIKE ?
    )
    ORDER BY r.created_at DESC
");
$stmt->execute([$studentId, $studentId, $searchPattern]);
$recordings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recordings - EduConnect</title>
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
                    <a href="subjects.php" class="text-gray-600 hover:bg-gray-100 px-3 py-2 rounded-lg"><i class="fas fa-book mr-2"></i>Subjects</a>
                    <a href="../logout.php" class="p-2 text-red-600 hover:bg-red-50 rounded-lg"><i class="fas fa-sign-out-alt"></i></a>
                </div>
            </div>
        </div>
    </nav>

    <main class="pt-20 pb-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-6xl mx-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Recorded Sessions</h1>
                <p class="text-gray-500 mt-1">Watch class recordings from previous sessions</p>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white rounded-xl shadow-sm border p-4 mb-6">
                <div class="flex flex-wrap gap-4">
                    <input type="text" id="searchInput" placeholder="Search recordings..." class="flex-1 min-w-64 px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-purple-500">
                    <select id="subjectFilter" class="px-4 py-2 rounded-lg border focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="">All Subjects</option>
                        <option value="mathematics">Mathematics</option>
                        <option value="physics">Physics</option>
                        <option value="chemistry">Chemistry</option>
                        <option value="biology">Biology</option>
                        <option value="english">English</option>
                    </select>
                </div>
            </div>

            <!-- Recordings Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($recordings as $rec): ?>
                    <div class="bg-white rounded-xl shadow-sm border overflow-hidden hover:shadow-md transition recording-item" data-subject="<?php echo strtolower($rec['subject_name']); ?>" data-title="<?php echo strtolower($rec['title']); ?>">
                        <div class="relative">
                            <img src="<?php echo $rec['thumbnail_url'] ?? 'https://images.unsplash.com/photo-1509228627152-72ae9ae6848d?w=400&h=225&fit=crop'; ?>" alt="<?php echo htmlspecialchars($rec['title']); ?>" class="w-full h-48 object-cover">
                            <div class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 hover:opacity-100 transition">
                                <button onclick="window.open('<?php echo htmlspecialchars($rec['file_url']); ?>', '_blank')" class="w-16 h-16 bg-white rounded-full flex items-center justify-center hover:scale-110 transition">
                                    <i class="fas fa-play text-purple-600 text-2xl ml-1"></i>
                                </button>
                            </div>
                            <span class="absolute top-3 right-3 px-2 py-1 bg-black bg-opacity-70 text-white text-xs rounded">
                                <?php echo $rec['duration']; ?> min
                            </span>
                        </div>
                        <div class="p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <div class="w-8 h-8 bg-<?php echo $rec['subject_color']; ?>-100 rounded flex items-center justify-center">
                                    <i class="fas <?php echo $rec['subject_icon']; ?> text-<?php echo $rec['subject_color']; ?>-600 text-sm"></i>
                                </div>
                                <span class="text-xs text-gray-500"><?php echo htmlspecialchars($rec['subject_name']); ?></span>
                            </div>
                            <h3 class="font-semibold mb-1"><?php echo htmlspecialchars($rec['title']); ?></h3>
                            <p class="text-sm text-gray-500 mb-3"><?php echo htmlspecialchars($rec['tutor_name']); ?></p>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-400"><?php echo date('M d, Y', strtotime($rec['created_at'])); ?></span>
                                <div class="flex items-center space-x-2">
                                    <?php if ($rec['can_download']): ?>
                                        <button onclick="window.open('<?php echo htmlspecialchars($rec['file_url']); ?>', '_blank')" class="text-green-600 hover:text-green-800 text-sm">
                                            <i class="fas fa-download mr-1"></i>Download
                                        </button>
                                    <?php endif; ?>
                                    <button onclick="window.open('<?php echo htmlspecialchars($rec['file_url']); ?>', '_blank')" class="text-purple-600 hover:text-purple-800 text-sm">
                                        <i class="fas fa-play-circle mr-1"></i>Watch
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (empty($recordings)): ?>
                <div class="bg-white rounded-xl shadow-sm border p-12 text-center">
                    <i class="fas fa-video-slash text-4xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">No recordings available yet</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        const searchInput = document.getElementById('searchInput');
        const subjectFilter = document.getElementById('subjectFilter');
        const items = document.querySelectorAll('.recording-item');

        function filterRecordings() {
            const search = searchInput.value.toLowerCase();
            const subject = subjectFilter.value.toLowerCase();

            items.forEach(item => {
                const title = item.dataset.title || '';
                const itemSubject = item.dataset.subject || '';
                const matchesSearch = title.includes(search);
                const matchesSubject = !subject || itemSubject.includes(subject);
                item.style.display = matchesSearch && matchesSubject ? 'block' : 'none';
            });
        }

        searchInput.addEventListener('input', filterRecordings);
        subjectFilter.addEventListener('change', filterRecordings);
    </script>
</body>
</html>

