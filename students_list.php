<?php
require 'auth_helper.php';
requireRole('admin');

require 'db_connect.php';

// Get unread notification count
try {
    $unread_count = $pdo->query("
        SELECT COUNT(*) FROM notifications 
        WHERE user_target = 'admin@look.com' AND is_read = FALSE
    ")->fetchColumn();
} catch (PDOException $e) {
    $unread_count = 0;
}

// Get recent notifications
try {
    $recent_notifications = $pdo->query("
        SELECT * FROM notifications 
        WHERE user_target = 'admin@look.com' 
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $recent_notifications = $recent_notifications->fetchAll();
} catch (PDOException $e) {
    $recent_notifications = [];
}

// Pagination settings
$limit = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Filters
$search = trim($_GET['search'] ?? '');
$group_by = $_GET['group_by'] ?? 'all'; // all, course, year
$filter_course = $_GET['filter_course'] ?? '';
$filter_year = $_GET['filter_year'] ?? '';

// Build query
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(full_name LIKE ? OR student_id_number LIKE ? OR contact_email LIKE ? OR course_year LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, array_fill(0, 4, $searchParam));
}

if (!empty($filter_course)) {
    $where[] = "course_year LIKE ?";
    $params[] = "%$filter_course%";
}

if (!empty($filter_year)) {
    $where[] = "course_year LIKE ?";
    $params[] = "%$filter_year%";
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Get total count for pagination
$countQuery = "SELECT COUNT(*) FROM students $whereSQL";
$countStmt = $pdo->prepare($countQuery);
$countStmt->execute($params);
$totalStudents = $countStmt->fetchColumn();
$totalPages = ceil($totalStudents / $limit);

// Fetch students based on grouping
$students = [];
$groupedData = [];

if ($group_by === 'course') {
    // Group by course
    $query = "SELECT * FROM students $whereSQL ORDER BY course_year ASC, full_name ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allStudents as $student) {
        $course = extractCourse($student['course_year']);
        if (!isset($groupedData[$course])) {
            $groupedData[$course] = [];
        }
        $groupedData[$course][] = $student;
    }
} elseif ($group_by === 'year') {
    // Group by year level
    $query = "SELECT * FROM students $whereSQL ORDER BY course_year ASC, full_name ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $allStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($allStudents as $student) {
        $year = extractYear($student['course_year']);
        if (!isset($groupedData[$year])) {
            $groupedData[$year] = [];
        }
        $groupedData[$year][] = $student;
    }
} else {
    // No grouping - regular pagination
    $query = "SELECT * FROM students $whereSQL ORDER BY registered_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Helper functions
function extractCourse($courseYear) {
    if (empty($courseYear)) return 'Unspecified';
    
    // Extract course name (e.g., "BSIT" from "BSIT 3rd Year")
    $parts = explode(' ', $courseYear);
    $course = '';
    
    foreach ($parts as $part) {
        if (preg_match('/^[A-Z]{2,}/', $part)) {
            $course = $part;
            break;
        }
    }
    
    return $course ?: 'Unspecified';
}

function extractYear($courseYear) {
    if (empty($courseYear)) return 'Unspecified';
    
    // Extract year level
    if (preg_match('/(\d+)(?:st|nd|rd|th)?\s*year/i', $courseYear, $matches)) {
        return $matches[1] . getOrdinalSuffix($matches[1]) . ' Year';
    }
    
    return 'Unspecified';
}

function getOrdinalSuffix($num) {
    if (!in_array(($num % 100), array(11,12,13))) {
        switch ($num % 10) {
            case 1: return 'st';
            case 2: return 'nd';
            case 3: return 'rd';
        }
    }
    return 'th';
}

// Get unique courses and years for filters
$coursesQuery = "SELECT DISTINCT course_year FROM students WHERE course_year IS NOT NULL AND course_year != '' ORDER BY course_year";
$coursesStmt = $pdo->prepare($coursesQuery);
$coursesStmt->execute();
$allCourses = $coursesStmt->fetchAll(PDO::FETCH_COLUMN);

$uniqueCourses = array_unique(array_map('extractCourse', $allCourses));
$uniqueYears = array_unique(array_map('extractYear', $allCourses));

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $studentId = (int)$_POST['student_id'];
    try {
        // Delete related items first (if foreign key constraints exist)
        $pdo->prepare("DELETE FROM items WHERE owner_student_id = ?")->execute([$studentId]);
        // Delete student
        $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$studentId]);
        $_SESSION['success'] = 'Student deleted successfully.';
        header("Location: students_list.php?page=$page&group_by=$group_by" . ($search ? "&search=" . urlencode($search) : '') . ($filter_course ? "&filter_course=" . urlencode($filter_course) : '') . ($filter_year ? "&filter_year=" . urlencode($filter_year) : ''));
        exit;
    } catch (PDOException $e) {
        $error = 'Failed to delete student. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Students - LOOK Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .fade-in { animation: fadeIn 0.6s ease-out; }
        
        .sidebar-item { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .sidebar-item:hover { background: linear-gradient(90deg, rgba(59, 130, 246, 0.1) 0%, transparent 100%); border-left: 4px solid #3B82F6; padding-left: 2rem; }
        .sidebar-item.active { background: linear-gradient(90deg, rgba(59, 130, 246, 0.15) 0%, transparent 100%); border-left: 4px solid #3B82F6; }
        
        .stat-card { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); }
        .stat-card:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15); }
        
        .table-row-hover { transition: all 0.2s ease; }
        .table-row-hover:hover { background: linear-gradient(90deg, #f8fafc 0%, #ffffff 100%); transform: scale(1.01); }
        
        .mobile-menu-btn { display: none; }
        @media (max-width: 768px) {
            .mobile-menu-btn { display: block; }
            .sidebar { transform: translateX(-100%); position: fixed; z-index: 50; transition: transform 0.3s ease; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
        
        .gradient-text { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        
        .pagination-btn { transition: all 0.2s; }
        .pagination-btn:hover:not(.disabled):not(.active) { background: #f1f5f9; transform: translateY(-1px); }
        .pagination-btn.active { background: linear-gradient(135deg, #3B82F6, #2563EB); color: white; }
        .pagination-btn.disabled { opacity: 0.5; cursor: not-allowed; }
        
        .search-input:focus { border-color: #3B82F6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        
        .action-btn { transition: all 0.2s; }
        .action-btn:hover { transform: scale(1.05); }
        
        .modal { display: none; position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal.active { display: flex; animation: fadeIn 0.2s ease-out; }
        .modal-content { background: white; border-radius: 1rem; padding: 1.5rem; max-width: 500px; width: 90%; animation: fadeIn 0.3s ease-out; }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-white to-blue-50 min-h-screen">

<!-- Mobile Menu Button -->
<button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-gray-900 text-white p-3 rounded-lg shadow-lg" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<div class="flex h-screen">
    <!-- Sidebar (same as admin_dashboard.php) -->
    <aside id="sidebar" class="sidebar w-72 bg-gradient-to-b from-gray-900 to-gray-800 text-white shadow-2xl flex flex-col h-screen">
        <div class="p-6 border-b border-gray-700">
            <div class="flex items-center space-x-3">
                <img src="logo.avif" alt="LOOK Logo" class="w-12 h-12 object-contain rounded-lg shadow-lg">
                <div>
                    <h1 class="text-2xl font-bold">LOOK</h1>
                    <p class="text-xs text-gray-400">Lost Object Observation Kit</p>
                </div>
            </div>
        </div>
        <nav class="flex-1 px-4 py-6 overflow-y-auto">
            <a href="admin_dashboard.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-home w-6 mr-4"></i><span class="font-medium">Dashboard</span>
            </a>
            <a href="register_student.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-user-plus w-6 mr-4"></i><span class="font-medium">Register Student</span>
            </a>
            <a href="students_list.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white">
                <i class="fas fa-users w-6 mr-4"></i><span class="font-medium">All Students</span>
            </a>
            <a href="manage_items.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-box w-6 mr-4"></i><span class="font-medium">Manage Items</span>
            </a>
            <a href="scan_qr.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-qrcode w-6 mr-4"></i><span class="font-medium">Scan QR Code</span>
            </a>
            <a href="reports.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-chart-bar w-6 mr-4"></i><span class="font-medium">Reports</span>
            </a>
            <a href="notifications.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white relative">
                <i class="fas fa-bell w-6 mr-4"></i><span class="font-medium">Notifications</span>
                <?php if ($unread_count > 0): ?>
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </a>
        </nav>
        <div class="p-6 border-t border-gray-700">
            <div class="flex items-center space-x-3 mb-4 px-4">
                <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-full w-10 h-10 flex items-center justify-center shadow-lg">
                    <i class="fas fa-user text-white text-sm"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold truncate"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    <p class="text-xs text-gray-400">Admin</p>
                </div>
            </div>
            <a href="logout.php" class="sidebar-item flex items-center px-4 py-3 rounded-lg text-gray-300 hover:text-white">
                <i class="fas fa-sign-out-alt w-6 mr-4"></i><span class="font-medium">Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content flex-1 flex flex-col">
        <!-- Top Bar -->
        <header class="bg-white shadow-lg border-b border-gray-200">
            <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                <div class="mb-4 md:mb-0">
                    <h2 class="text-3xl font-bold gradient-text">All Students</h2>
                    <p class="text-sm text-gray-600 mt-1">Manage and view all registered students</p>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Notification Dropdown -->
                    <div class="relative">
                        <button onclick="toggleNotificationDropdown()" class="relative p-3 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unread_count > 0): ?>
                                <span class="absolute top-2 right-2 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span>
                            <?php else: ?>
                                <span class="absolute top-2 right-2 w-2 h-2 bg-gray-400 rounded-full"></span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Notification Dropdown Menu -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-96 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
                            <div class="p-4 border-b border-gray-200">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
                                    <?php if ($unread_count > 0): ?>
                                        <span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full"><?php echo $unread_count; ?> unread</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="max-h-96 overflow-y-auto">
                                <?php if (empty($recent_notifications)): ?>
                                    <div class="p-6 text-center text-gray-500">
                                        <i class="fas fa-bell-slash text-3xl mb-3"></i>
                                        <p class="text-sm">No notifications yet</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($recent_notifications as $notification): ?>
                                        <div class="p-4 border-b border-gray-100 hover:bg-gray-50 transition notification-item <?php echo $notification['is_read'] ? 'bg-white' : 'bg-blue-50'; ?> cursor-pointer" onclick="markNotificationAsRead(<?php echo $notification['id']; ?>)">
                                            <div class="flex items-start">
                                                <div class="flex-shrink-0 mr-3">
                                                    <div class="w-8 h-8 rounded-full flex items-center justify-center <?php echo $notification['is_read'] ? 'bg-gray-400' : 'bg-blue-500'; ?>">
                                                        <i class="fas fa-bell text-white text-sm"></i>
                                                    </div>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="text-sm text-gray-800 font-medium"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                    <p class="text-xs text-gray-500 mt-1">
                                                        <?php echo date('M j, g:i A', strtotime($notification['created_at'])); ?>
                                                        <?php if (!$notification['is_read']): ?>
                                                            <span class="ml-2 px-2 py-1 bg-blue-100 text-blue-600 text-xs rounded">New</span>
                                                        <?php endif; ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="p-4 border-t border-gray-200">
                                <a href="notifications.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">View All</a>
                            </div>
                        </div>
                    </div>
                    <a href="register_student.php" class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-4 py-2 rounded-lg hover:shadow-lg transition flex items-center">
                        <i class="fas fa-plus mr-2"></i>Add Student
                    </a>
                </div>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-auto p-4 md:p-8">
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-3 rounded-lg mb-6 fade-in">
                <i class="fas fa-check-circle mr-2"></i><?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-3 rounded-lg mb-6 fade-in">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <!-- Search & Filters -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 border border-gray-100 fade-in">
                <form method="GET" class="space-y-4">
                    <!-- Search Bar -->
                    <div class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1 relative">
                            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="Search by name, ID, email, or course..." 
                                   class="search-input w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl focus:outline-none">
                        </div>
                        <button type="submit" class="bg-blue-600 text-white px-6 py-3 rounded-xl hover:bg-blue-700 transition">
                            <i class="fas fa-search mr-2"></i>Search
                        </button>
                        <?php if ($search || $group_by !== 'all' || $filter_course || $filter_year): ?>
                        <a href="students_list.php" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-xl hover:bg-gray-300 transition text-center">
                            <i class="fas fa-times mr-2"></i>Clear All
                        </a>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Grouping and Filters -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <!-- Group By -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-layer-group mr-2 text-blue-500"></i>Group By
                            </label>
                            <select name="group_by" onchange="this.form.submit()" 
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="all" <?php echo $group_by === 'all' ? 'selected' : ''; ?>>All Students</option>
                                <option value="course" <?php echo $group_by === 'course' ? 'selected' : ''; ?>>Course</option>
                                <option value="year" <?php echo $group_by === 'year' ? 'selected' : ''; ?>>Year Level</option>
                            </select>
                        </div>
                        
                        <!-- Filter by Course -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-graduation-cap mr-2 text-green-500"></i>Filter Course
                            </label>
                            <select name="filter_course" onchange="this.form.submit()" 
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                                <option value="">All Courses</option>
                                <?php foreach ($uniqueCourses as $course): ?>
                                    <option value="<?php echo htmlspecialchars($course); ?>" 
                                            <?php echo $filter_course === $course ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Filter by Year -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-calendar mr-2 text-purple-500"></i>Filter Year
                            </label>
                            <select name="filter_year" onchange="this.form.submit()" 
                                    class="w-full px-3 py-2 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                                <option value="">All Years</option>
                                <?php foreach ($uniqueYears as $year): ?>
                                    <option value="<?php echo htmlspecialchars($year); ?>" 
                                            <?php echo $filter_year === $year ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($year); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Results Count -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                <i class="fas fa-chart-bar mr-2 text-orange-500"></i>Results
                            </label>
                            <div class="px-3 py-2 bg-gray-50 rounded-lg text-center">
                                <span class="text-lg font-bold text-gray-800"><?php echo $totalStudents; ?></span>
                                <span class="text-sm text-gray-600 block">students</span>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Students Table -->
            <?php if ($group_by === 'all'): ?>
            <!-- Regular Table View -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 fade-in">
                <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <h3 class="text-lg font-bold text-gray-800">
                        <i class="fas fa-list mr-2 text-blue-500"></i>
                        Students List
                        <span class="text-sm font-normal text-gray-500 ml-2">(<?php echo $totalStudents; ?> total)</span>
                    </h3>
                    <div class="text-sm text-gray-600">
                        Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalStudents); ?> of <?php echo $totalStudents; ?>
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Student</th>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Student ID</th>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Course/Year</th>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact</th>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Registered</th>
                                <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="6" class="py-12 text-center text-gray-500">
                                    <i class="fas fa-users text-4xl mb-3 text-gray-300"></i>
                                    <p class="font-medium">No students found</p>
                                    <p class="text-sm">Try adjusting your search or <a href="register_student.php" class="text-blue-600 hover:underline">add a new student</a>.</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($students as $student): ?>
                                <tr class="table-row-hover">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center">
                                            <div class="bg-gradient-to-r from-blue-400 to-blue-600 rounded-full w-10 h-10 flex items-center justify-center mr-4 shadow-md flex-shrink-0">
                                                <span class="text-white text-sm font-bold"><?php echo strtoupper(substr($student['full_name'], 0, 1)); ?></span>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($student['full_name']); ?></p>
                                                <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($student['student_id_number']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="text-sm font-mono text-gray-700 bg-gray-100 px-3 py-1 rounded-lg"><?php echo htmlspecialchars($student['student_id_number']); ?></span>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($student['course_year'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="text-sm">
                                            <p class="text-gray-600 font-medium truncate max-w-[180px]" title="<?php echo htmlspecialchars($student['contact_email']); ?>">
                                                <i class="fas fa-envelope mr-1 text-gray-400"></i><?php echo htmlspecialchars($student['contact_email']); ?>
                                            </p>
                                            <?php if (!empty($student['contact_phone'])): ?>
                                                <p class="text-xs text-gray-500 mt-1">
                                                    <i class="fas fa-phone mr-1 text-gray-400"></i><?php echo htmlspecialchars($student['contact_phone']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($student['registered_at'])); ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-2">
                                            <button onclick="viewStudent(<?php echo $student['id']; ?>)" class="action-btn bg-blue-100 text-blue-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-blue-200">
                                                <i class="fas fa-eye mr-1"></i>View
                                            </button>
                                            <button onclick="editStudent(<?php echo $student['id']; ?>)" class="action-btn bg-yellow-100 text-yellow-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-yellow-200">
                                                <i class="fas fa-edit mr-1"></i>Edit
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $student['id']; ?>, '<?php echo addslashes($student['full_name']); ?>')" 
                                                    class="action-btn bg-red-100 text-red-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-red-200">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="p-6 border-t border-gray-100">
                    <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                        <p class="text-sm text-gray-600">
                            Page <?php echo $page; ?> of <?php echo $totalPages; ?>
                        </p>
                        <div class="flex items-center gap-1 flex-wrap">
                            <!-- First -->
                            <a href="?page=1&group_by=<?php echo $group_by; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_course ? '&filter_course=' . urlencode($filter_course) : ''; ?><?php echo $filter_year ? '&filter_year=' . urlencode($filter_year) : ''; ?>" 
                               class="pagination-btn px-3 py-2 rounded-lg text-sm font-medium <?php echo $page === 1 ? 'disabled' : ''; ?>">
                                <i class="fas fa-angle-double-left"></i>
                            </a>
                            <!-- Prev -->
                            <a href="?page=<?php echo max(1, $page - 1); ?>&group_by=<?php echo $group_by; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_course ? '&filter_course=' . urlencode($filter_course) : ''; ?><?php echo $filter_year ? '&filter_year=' . urlencode($filter_year) : ''; ?>" 
                               class="pagination-btn px-3 py-2 rounded-lg text-sm font-medium <?php echo $page === 1 ? 'disabled' : ''; ?>">
                                <i class="fas fa-angle-left"></i>
                            </a>
                            
                            <!-- Page numbers -->
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            for ($p = $startPage; $p <= $endPage; $p++):
                            ?>
                                <a href="?page=<?php echo $p; ?>&group_by=<?php echo $group_by; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_course ? '&filter_course=' . urlencode($filter_course) : ''; ?><?php echo $filter_year ? '&filter_year=' . urlencode($filter_year) : ''; ?>" 
                                   class="pagination-btn px-3 py-2 rounded-lg text-sm font-medium <?php echo $p === $page ? 'active' : ''; ?>">
                                    <?php echo $p; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <!-- Next -->
                            <a href="?page=<?php echo min($totalPages, $page + 1); ?>&group_by=<?php echo $group_by; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_course ? '&filter_course=' . urlencode($filter_course) : ''; ?><?php echo $filter_year ? '&filter_year=' . urlencode($filter_year) : ''; ?>" 
                               class="pagination-btn px-3 py-2 rounded-lg text-sm font-medium <?php echo $page === $totalPages ? 'disabled' : ''; ?>">
                                <i class="fas fa-angle-right"></i>
                            </a>
                            <!-- Last -->
                            <a href="?page=<?php echo $totalPages; ?>&group_by=<?php echo $group_by; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $filter_course ? '&filter_course=' . urlencode($filter_course) : ''; ?><?php echo $filter_year ? '&filter_year=' . urlencode($filter_year) : ''; ?>" 
                               class="pagination-btn px-3 py-2 rounded-lg text-sm font-medium <?php echo $page === $totalPages ? 'disabled' : ''; ?>">
                                <i class="fas fa-angle-double-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <!-- Grouped View -->
            <div class="space-y-6">
                <?php if (empty($groupedData)): ?>
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 fade-in p-12 text-center text-gray-500">
                    <i class="fas fa-users text-4xl mb-3 text-gray-300"></i>
                    <p class="font-medium">No students found</p>
                    <p class="text-sm">Try adjusting your search or <a href="register_student.php" class="text-blue-600 hover:underline">add a new student</a>.</p>
                </div>
                <?php else: ?>
                <?php foreach ($groupedData as $groupName => $groupStudents): ?>
                <div class="bg-white rounded-2xl shadow-lg border border-gray-100 fade-in">
                    <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-white">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-bold text-gray-800">
                                <i class="fas fa-layer-group mr-2 text-blue-500"></i>
                                <?php echo htmlspecialchars($groupName); ?>
                                <span class="text-sm font-normal text-gray-500 ml-2">(<?php echo count($groupStudents); ?> students)</span>
                            </h3>
                            <div class="text-sm text-gray-600">
                                <?php echo $group_by === 'course' ? 'Course' : 'Year Level'; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Student</th>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Student ID</th>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Course/Year</th>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Contact</th>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Registered</th>
                                    <th class="text-left py-4 px-6 text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($groupStudents as $student): ?>
                                <tr class="table-row-hover">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center">
                                            <div class="bg-gradient-to-r from-blue-400 to-blue-600 rounded-full w-10 h-10 flex items-center justify-center mr-4 shadow-md flex-shrink-0">
                                                <span class="text-white text-sm font-bold"><?php echo strtoupper(substr($student['full_name'], 0, 1)); ?></span>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($student['full_name']); ?></p>
                                                <p class="text-xs text-gray-500">ID: <?php echo htmlspecialchars($student['student_id_number']); ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6">
                                        <span class="text-sm font-mono text-gray-700 bg-gray-100 px-3 py-1 rounded-lg"><?php echo htmlspecialchars($student['student_id_number']); ?></span>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-gray-600">
                                        <?php echo htmlspecialchars($student['course_year'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="text-sm">
                                            <p class="text-gray-600 font-medium truncate max-w-[180px]" title="<?php echo htmlspecialchars($student['contact_email']); ?>">
                                                <i class="fas fa-envelope mr-1 text-gray-400"></i><?php echo htmlspecialchars($student['contact_email']); ?>
                                            </p>
                                            <?php if (!empty($student['contact_phone'])): ?>
                                                <p class="text-xs text-gray-500 mt-1">
                                                    <i class="fas fa-phone mr-1 text-gray-400"></i><?php echo htmlspecialchars($student['contact_phone']); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-gray-600">
                                        <?php echo date('M j, Y', strtotime($student['registered_at'])); ?>
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-2">
                                            <button onclick="viewStudent(<?php echo $student['id']; ?>)" class="action-btn bg-blue-100 text-blue-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-blue-200">
                                                <i class="fas fa-eye mr-1"></i>View
                                            </button>
                                            <button onclick="editStudent(<?php echo $student['id']; ?>)" class="action-btn bg-yellow-100 text-yellow-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-yellow-200">
                                                <i class="fas fa-edit mr-1"></i>Edit
                                            </button>
                                            <button onclick="confirmDelete(<?php echo $student['id']; ?>, '<?php echo addslashes($student['full_name']); ?>')" 
                                                    class="action-btn bg-red-100 text-red-700 px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-red-200">
                                                <i class="fas fa-trash mr-1"></i>Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h4 class="text-lg font-bold text-gray-900 mb-4">Confirm Delete</h4>
        <p class="text-gray-600 mb-6">Are you sure you want to delete <strong id="deleteStudentName"></strong>? This will also remove all items associated with this student.</p>
        <div class="flex gap-3 justify-end">
            <button onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Cancel</button>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="delete_student" value="1">
                <input type="hidden" name="student_id" id="deleteStudentId">
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">Delete</button>
            </form>
        </div>
    </div>
</div>

<!-- View Student Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content max-w-2xl">
        <div class="flex justify-between items-center mb-6">
            <h4 class="text-xl font-bold text-gray-900">Student Details</h4>
            <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <div id="studentDetails" class="space-y-6">
            <!-- Student details will be loaded here -->
            <div class="flex justify-center py-8">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            </div>
        </div>
        
        <div class="flex gap-3 justify-end mt-6 pt-6 border-t border-gray-200">
            <button onclick="editStudent(currentStudentId)" id="editStudentBtn" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition">
                <i class="fas fa-edit mr-2"></i>Edit Student
            </button>
            <button onclick="closeViewModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">Close</button>
        </div>
    </div>
</div>

<!-- Edit Student Modal -->
<div id="editModal" class="modal">
    <div class="modal-content max-w-2xl">
        <div class="flex justify-between items-center mb-6">
            <h4 class="text-xl font-bold text-gray-900">Edit Student</h4>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        
        <form id="editStudentForm" class="space-y-6">
            <input type="hidden" id="editStudentId" name="student_id">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-blue-500"></i>Full Name
                    </label>
                    <input type="text" id="editFullName" name="full_name" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-id-card mr-2 text-green-500"></i>Student ID Number
                    </label>
                    <input type="text" id="editStudentIdNumber" name="student_id_number" required
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-graduation-cap mr-2 text-purple-500"></i>Course & Year
                    </label>
                    <input type="text" id="editCourseYear" name="course_year" 
                           placeholder="e.g., BSIT 3rd Year"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-phone mr-2 text-orange-500"></i>Phone Number
                    </label>
                    <input type="tel" id="editContactPhone" name="contact_phone"
                           placeholder="e.g., 09123456789"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                </div>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">
                    <i class="fas fa-envelope mr-2 text-red-500"></i>Email Address
                </label>
                <input type="email" id="editContactEmail" name="contact_email" required
                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 focus:border-transparent">
            </div>
            
            <div id="editMessage" class="hidden"></div>
            
            <div class="flex gap-3 justify-end pt-6 border-t border-gray-200">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition">
                    <i class="fas fa-save mr-2"></i>Save Changes
                </button>
</div>

<script>
// Global variable to track current student
let currentStudentId = null;

// Sidebar toggle
function toggleSidebar() {
document.getElementById('sidebar').classList.toggle('open');
}

// Toggle notification dropdown
function toggleNotificationDropdown() {
    const dropdown = document.getElementById('notificationDropdown');
    dropdown.classList.toggle('hidden');
}

// Mark notification as read and redirect to notifications page
function markNotificationAsRead(notificationId) {
    // Create form to mark as read
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'notifications.php';
    form.innerHTML = `
        <input type="hidden" name="notification_id" value="${notificationId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Close notification dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('notificationDropdown');
    const bellButton = event.target.closest('button[onclick="toggleNotificationDropdown()"]');
    
    if (!dropdown.contains(event.target) && !bellButton) {
        dropdown.classList.add('hidden');
    }
});

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
const sidebar = document.getElementById('sidebar');
const menuBtn = document.querySelector('.mobile-menu-btn');
if (window.innerWidth < 768 && !sidebar.contains(e.target) && !menuBtn?.contains(e.target) && sidebar.classList.contains('open')) {
sidebar.classList.remove('open');
}
});

// Delete confirmation
function confirmDelete(studentId, studentName) {
document.getElementById('deleteStudentId').value = studentId;
document.getElementById('deleteStudentName').textContent = studentName;
document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
document.getElementById('deleteModal').classList.remove('active');
}

// Close modal on outside click
document.getElementById('deleteModal').addEventListener('click', function(e) {
if (e.target === this) closeDeleteModal();
});

// Keyboard shortcut: Escape to close modal
document.addEventListener('keydown', function(e) {
if (e.key === 'Escape') closeDeleteModal();
});

// View student modal
function viewStudent(studentId) {
currentStudentId = studentId;
document.getElementById('viewModal').classList.add('active');

// Show loading spinner
document.getElementById('studentDetails').innerHTML = `
<div class="flex justify-center py-8">
<div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
</div>
`;

// Fetch student details via AJAX
fetch(`get_student_details.php?id=${studentId}`)
.then(response => response.json())
.then(data => {
if (data.success) {
displayStudentDetails(data.student);
} else {
document.getElementById('studentDetails').innerHTML = `
<div class="text-center py-8 text-red-600">
<i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
<p>Failed to load student details</p>
</div>
`;
}
})
.catch(error => {
console.error('Error:', error);
document.getElementById('studentDetails').innerHTML = `
<div class="text-center py-8 text-red-600">
<i class="fas fa-exclamation-triangle text-3xl mb-3"></i>
<p>Error loading student details</p>
</div>
`;
});
}

function displayStudentDetails(student) {
const detailsHTML = `
<div class="flex items-center space-x-4 mb-6">
<div class="bg-gradient-to-r from-blue-400 to-blue-600 rounded-full w-20 h-20 flex items-center justify-center shadow-lg">
<span class="text-white text-2xl font-bold">${student.full_name.charAt(0).toUpperCase()}</span>
</div>
<div>
<h3 class="text-2xl font-bold text-gray-900">${student.full_name}</h3>
<p class="text-gray-600">Student ID: ${student.student_id_number}</p>
</div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<div class="space-y-4">
<div class="bg-gray-50 p-4 rounded-lg">
<h4 class="font-semibold text-gray-700 mb-2">
<i class="fas fa-graduation-cap mr-2 text-blue-500"></i>Academic Information
</h4>
<div class="space-y-2">
<div class="flex justify-between">
<span class="text-gray-600">Course/Year:</span>
<span class="font-medium">${student.course_year || 'N/A'}</span>
</div>
<div class="flex justify-between">
<span class="text-gray-600">Registered:</span>
<span class="font-medium">${new Date(student.registered_at).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })}</span>
</div>
</div>
</div>

<div class="bg-gray-50 p-4 rounded-lg">
<h4 class="font-semibold text-gray-700 mb-2">
<i class="fas fa-envelope mr-2 text-green-500"></i>Contact Information
</h4>
<div class="space-y-2">
<div class="flex justify-between">
<span class="text-gray-600">Email:</span>
<span class="font-medium text-sm">${student.contact_email}</span>
</div>
${student.contact_phone ? `
<div class="flex justify-between">
<span class="text-gray-600">Phone:</span>
<span class="font-medium">${student.contact_phone}</span>
</div>
` : ''}
</div>
</div>
</div>

<div class="space-y-4">
<div class="bg-gray-50 p-4 rounded-lg">
<h4 class="font-semibold text-gray-700 mb-2">
<i class="fas fa-qrcode mr-2 text-purple-500"></i>QR Information
</h4>
<div class="space-y-2">
<div class="flex justify-between">
<span class="text-gray-600">QR Token:</span>
<span class="font-medium text-xs font-mono">${student.qr_token ? student.qr_token.substring(0, 20) + '...' : 'N/A'}</span>
</div>
<div class="flex justify-between">
<span class="text-gray-600">Status:</span>
<span class="font-medium text-green-600">
<i class="fas fa-check-circle mr-1"></i>Active
</span>
</div>
</div>
</div>

<div class="bg-gray-50 p-4 rounded-lg">
<h4 class="font-semibold text-gray-700 mb-2">
<i class="fas fa-box mr-2 text-orange-500"></i>Items Summary
</h4>
<div class="space-y-2">
<div class="flex justify-between">
<span class="text-gray-600">Total Items:</span>
<span class="font-medium">${student.items_count || 0}</span>
</div>
<div class="flex justify-between">
<span class="text-gray-600">Lost Items:</span>
<span class="font-medium text-red-600">${student.lost_items_count || 0}</span>
</div>
</div>
</div>
</div>
</div>
`;

document.getElementById('studentDetails').innerHTML = detailsHTML;
}

function closeViewModal() {
document.getElementById('viewModal').classList.remove('active');
}

// Close view modal on outside click
document.getElementById('viewModal').addEventListener('click', function(e) {
if (e.target === this) closeViewModal();
});

// Keyboard shortcut: Escape to close all modals
document.addEventListener('keydown', function(e) {
if (e.key === 'Escape') {
closeDeleteModal();
closeViewModal();
}
});

// Edit student modal
function editStudent(studentId) {
currentStudentId = studentId;

// Close view modal if open
closeViewModal();

// Show loading state
document.getElementById('editStudentId').value = studentId;
document.getElementById('editFullName').value = '';
document.getElementById('editStudentIdNumber').value = '';
document.getElementById('editCourseYear').value = '';
document.getElementById('editContactPhone').value = '';
document.getElementById('editContactEmail').value = '';

// Show loading message
showMessage('editMessage', 'Loading student data...', 'info');

// Fetch student data
fetch(`get_student_details.php?id=${studentId}`)
.then(response => response.json())
.then(data => {
if (data.success) {
// Populate form with student data
document.getElementById('editFullName').value = data.student.full_name;
document.getElementById('editStudentIdNumber').value = data.student.student_id_number;
document.getElementById('editCourseYear').value = data.student.course_year || '';
document.getElementById('editContactPhone').value = data.student.contact_phone || '';
document.getElementById('editContactEmail').value = data.student.contact_email;

hideMessage('editMessage');
document.getElementById('editModal').classList.add('active');
} else {
showMessage('editMessage', 'Failed to load student data', 'error');
}
})
.catch(error => {
console.error('Error:', error);
showMessage('editMessage', 'Error loading student data', 'error');
});
}

function closeEditModal() {
document.getElementById('editModal').classList.remove('active');
hideMessage('editMessage');
}

// Handle edit form submission
document.getElementById('editStudentForm').addEventListener('submit', function(e) {
e.preventDefault();

const formData = new FormData(this);
showMessage('editMessage', 'Saving changes...', 'info');

fetch('update_student.php', {
method: 'POST',
body: formData
})
.then(response => response.json())
.then(data => {
if (data.success) {
showMessage('editMessage', 'Student updated successfully!', 'success');

// Close modal after delay
setTimeout(() => {
closeEditModal();
// Reload page to show updated data
window.location.reload();
}, 1500);
} else {
showMessage('editMessage', data.message || 'Failed to update student', 'error');
}
})
.catch(error => {
console.error('Error:', error);
showMessage('editMessage', 'Error updating student', 'error');
});
});

// Message helper functions
function showMessage(elementId, message, type) {
const element = document.getElementById(elementId);
element.classList.remove('hidden');
element.className = `p-4 rounded-lg ${
type === 'success' ? 'bg-green-100 text-green-800 border border-green-300' :
type === 'error' ? 'bg-red-100 text-red-800 border border-red-300' :
'bg-blue-100 text-blue-800 border border-blue-300'
}`;
element.innerHTML = `
<div class="flex items-center">
<i class="fas ${
type === 'success' ? 'fa-check-circle' :
type === 'error' ? 'fa-exclamation-triangle' :
'fa-info-circle'
} mr-2"></i>
${message}
</div>
`;
}

function hideMessage(elementId) {
const element = document.getElementById(elementId);
element.classList.add('hidden');
element.innerHTML = '';
}

// Close edit modal on outside click
document.getElementById('editModal').addEventListener('click', function(e) {
if (e.target === this) closeEditModal();
});

// Keyboard shortcut: Escape to close all modals
document.addEventListener('keydown', function(e) {
if (e.key === 'Escape') {
closeDeleteModal();
closeViewModal();
closeEditModal();
}
});
</script>
</body>
</html>