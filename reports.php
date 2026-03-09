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

// Get date range from GET parameters or default to last 30 days
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-d', strtotime('-30 days'));
    $end_date = date('Y-m-d');
}

// Get comprehensive statistics
try {
    // Overall Statistics
    $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $total_items = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $lost_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'lost'")->fetchColumn();
    $found_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'found'")->fetchColumn();
    $claimed_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'claimed'")->fetchColumn();
    
    // Date range statistics
    $date_range_items = $pdo->prepare("
        SELECT COUNT(*) FROM items 
        WHERE date_reported BETWEEN ? AND ?
    ");
    $date_range_items->execute([$start_date, $end_date]);
    $items_in_range = $date_range_items->fetchColumn();
    
    // Recovery rate
    $recovery_rate = $total_items > 0 ? round(($claimed_items / $total_items) * 100, 2) : 0;
    
    // Items by category
    $category_stats = $pdo->query("
        SELECT category, COUNT(*) as count 
        FROM items 
        WHERE category IS NOT NULL AND category != ''
        GROUP BY category 
        ORDER BY count DESC
    ")->fetchAll();
    
    // Items by status over time (last 7 days)
    $daily_stats = $pdo->prepare("
        SELECT 
            DATE(date_reported) as date,
            status,
            COUNT(*) as count
        FROM items 
        WHERE date_reported >= DATE_SUB(CURRENT_DATE, INTERVAL 7 DAY)
        GROUP BY DATE(date_reported), status
        ORDER BY date DESC, status
    ");
    $daily_stats->execute();
    $daily_data = $daily_stats->fetchAll();
    
    // Recent activity
    $recent_items = $pdo->prepare("
        SELECT i.*, s.full_name as owner_name 
        FROM items i 
        LEFT JOIN students s ON i.owner_student_id = s.id 
        WHERE i.date_reported BETWEEN ? AND ?
        ORDER BY i.date_reported DESC 
        LIMIT 20
    ");
    $recent_items->execute([$start_date, $end_date]);
    $recent_data = $recent_items->fetchAll();
    
    // Student registration trends
    $registration_trends = $pdo->prepare("
        SELECT 
            DATE(registered_at) as date,
            COUNT(*) as count
        FROM students 
        WHERE registered_at BETWEEN ? AND ?
        GROUP BY DATE(registered_at)
        ORDER BY date DESC
        LIMIT 30
    ");
    $registration_trends->execute([$start_date, $end_date]);
    $registration_data = $registration_trends->fetchAll();
    
    // Top locations for found items (all, pagination handled in JS)
    $location_stats = $pdo->query("
        SELECT 
            location_found,
            COUNT(*) as count
        FROM items 
        WHERE location_found IS NOT NULL AND location_found != ''
        GROUP BY location_found
        ORDER BY count DESC
    ")->fetchAll();
    
    // Monthly trends
    $monthly_trends = $pdo->query("
        SELECT 
            DATE_FORMAT(date_reported, '%Y-%m') as month,
            status,
            COUNT(*) as count
        FROM items 
        WHERE date_reported >= DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(date_reported, '%Y-%m'), status
        ORDER BY month DESC, status
    ")->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error loading report data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes slideIn {
            from { transform: translateX(-100%); }
            to { transform: translateX(0); }
        }
        .fade-in {
            animation: fadeIn 0.6s ease-out;
        }
        .sidebar-item {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar-item:hover {
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.1) 0%, transparent 100%);
            border-left: 4px solid #3B82F6;
            padding-left: 2rem;
        }
        .sidebar-item.active {
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.15) 0%, transparent 100%);
            border-left: 4px solid #3B82F6;
        }
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }
        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        .action-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            position: relative;
            overflow: hidden;
        }
        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.5s;
        }
        .action-card:hover::before {
            left: 100%;
        }
        .action-card:hover {
            transform: translateY(-4px) scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }
        .icon-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .table-row-hover {
            transition: all 0.2s ease;
        }
        .table-row-hover:hover {
            background: linear-gradient(90deg, #f8fafc 0%, #ffffff 100%);
            transform: scale(1.01);
        }
        .mobile-menu-btn {
            display: none;
        }
        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }
            .sidebar {
                transform: translateX(-100%);
                position: fixed;
                z-index: 50;
                transition: transform 0.3s ease;
            }
            .sidebar.open {
                transform: translateX(0);
            }
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
            }
            .bg-gray-50 {
                background: white !important;
            }
        }
        .pagination-btn {
            transition: all 0.2s ease;
        }
        .pagination-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .pagination-btn:not(:disabled):hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-lg shadow-lg">
        <i class="fas fa-bars text-lg"></i>
    </button>

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="sidebar w-72 bg-gradient-to-b from-gray-900 to-gray-800 text-white shadow-2xl flex flex-col h-screen">
            <!-- Logo -->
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
                    <i class="fas fa-home w-6 mr-4"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                <a href="register_student.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-user-plus w-6 mr-4"></i>
                    <span class="font-medium">Register Student</span>
                </a>
                <a href="students_list.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-users w-6 mr-4"></i>
                    <span class="font-medium">All Students</span>
                </a>
                <a href="manage_items.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-box w-6 mr-4"></i>
                    <span class="font-medium">Manage Items</span>
                </a>
                <a href="scan_qr.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-qrcode w-6 mr-4"></i>
                    <span class="font-medium">Scan QR Code</span>
                </a>
                <a href="reports.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white">
                    <i class="fas fa-chart-bar w-6 mr-4"></i>
                    <span class="font-medium">Reports</span>
                </a>
                <a href="notifications.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white relative">
                    <i class="fas fa-bell w-6 mr-4"></i>
                    <span class="font-medium">Notifications</span>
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
                    <i class="fas fa-sign-out-alt w-6 mr-4"></i>
                    <span class="font-medium">Logout</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="main-content flex-1 flex flex-col overflow-y-auto">
            <!-- Top Bar -->
            <header class="bg-white shadow-lg border-b border-gray-200">
                <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                    <div class="mb-4 md:mb-0">
                        <h2 class="text-3xl font-bold text-gray-800">Reports & Analytics</h2>
                        <p class="text-sm text-gray-600 mt-1">Comprehensive insights and system statistics</p>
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
                        <button class="p-3 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                            <i class="fas fa-cog text-lg"></i>
                        </button>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 md:p-8 bg-gray-50">
                <!-- Date Range Filter + Export Reports -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                    <div class="flex items-center mb-6">
                        <div class="bg-blue-600 rounded-xl p-3 mr-4">
                            <i class="fas fa-calendar-alt text-white text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">Date Range Filter</h3>
                            <p class="text-sm text-gray-600">Filter reports by specific date range</p>
                        </div>
                    </div>
                    <form method="GET" class="flex flex-wrap items-end gap-4 mb-6">
                        <div>
                            <label for="start_date" class="block text-sm font-semibold text-gray-700 mb-2">Start Date</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>"
                                   class="px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <div>
                            <label for="end_date" class="block text-sm font-semibold text-gray-700 mb-2">End Date</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>"
                                   class="px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        </div>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition">
                            <i class="fas fa-filter mr-2"></i>Apply Filter
                        </button>
                        <button type="button" onclick="resetDates()" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-6 rounded-lg transition">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </button>
                    </form>

                    <!-- Export Reports (moved here) -->
                    <div class="border-t border-gray-100 pt-5">
                        <div class="flex items-center mb-4">
                            <div class="bg-green-600 rounded-xl p-2.5 mr-3">
                                <i class="fas fa-download text-white text-base"></i>
                            </div>
                            <div>
                                <h4 class="text-base font-bold text-gray-800">Export Reports</h4>
                                <p class="text-xs text-gray-500">Download reports in various formats</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button onclick="exportToCSV()" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2.5 px-5 rounded-lg transition text-sm">
                                <i class="fas fa-file-csv mr-2"></i>Export to CSV
                            </button>
                            <button onclick="exportToPDF()" class="bg-red-600 hover:bg-red-700 text-white font-bold py-2.5 px-5 rounded-lg transition text-sm">
                                <i class="fas fa-file-pdf mr-2"></i>Export to PDF
                            </button>
                            <button onclick="printReport()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 px-5 rounded-lg transition text-sm">
                                <i class="fas fa-print mr-2"></i>Print Report
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Key Metrics -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
                    <div class="stat-card bg-white rounded-2xl shadow-lg p-4 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs font-medium">Total Students</p>
                                <p class="text-xl font-bold text-gray-800"><?php echo number_format($total_students); ?></p>
                            </div>
                            <div class="bg-blue-100 rounded-xl p-3">
                                <i class="fas fa-graduation-cap text-blue-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-2xl shadow-lg p-4 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs font-medium">Total Items</p>
                                <p class="text-xl font-bold text-gray-800"><?php echo number_format($total_items); ?></p>
                            </div>
                            <div class="bg-green-100 rounded-xl p-3">
                                <i class="fas fa-box text-green-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-2xl shadow-lg p-4 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs font-medium">Lost Items</p>
                                <p class="text-xl font-bold text-gray-800"><?php echo number_format($lost_items); ?></p>
                            </div>
                            <div class="bg-yellow-100 rounded-xl p-3">
                                <i class="fas fa-question-circle text-yellow-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-2xl shadow-lg p-4 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs font-medium">Found Items</p>
                                <p class="text-xl font-bold text-gray-800"><?php echo number_format($found_items); ?></p>
                            </div>
                            <div class="bg-purple-100 rounded-xl p-3">
                                <i class="fas fa-check-circle text-purple-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card bg-white rounded-2xl shadow-lg p-4 border border-gray-100">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 text-xs font-medium">Recovery Rate</p>
                                <p class="text-xl font-bold text-gray-800"><?php echo $recovery_rate; ?>%</p>
                            </div>
                            <div class="bg-red-100 rounded-xl p-3">
                                <i class="fas fa-percentage text-red-600 text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <div class="bg-gradient-to-br from-purple-600 to-indigo-600 rounded-xl p-3 mr-4 shadow-lg">
                                <i class="fas fa-chart-pie text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-800">Items by Category</h3>
                                <p class="text-sm text-gray-600">Distribution of items across different categories</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-2">
                            <button onclick="toggleChartType()" class="p-2 bg-gray-100 hover:bg-gray-200 rounded-lg transition" title="Toggle Chart Type">
                                <i id="chartToggleIcon" class="fas fa-chart-pie text-gray-600"></i>
                            </button>
                            <button onclick="downloadChart()" class="p-2 bg-gray-100 hover:bg-gray-200 rounded-lg transition" title="Download Chart">
                                <i class="fas fa-download text-gray-600"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Chart Container with Enhanced Design -->
                    <div class="relative bg-gradient-to-br from-gray-50 to-white rounded-xl p-4 border border-gray-100">
                        <div class="absolute top-2 right-2 bg-white rounded-lg px-3 py-1 shadow-sm border border-gray-200">
                            <span class="text-xs font-semibold text-gray-600">Total: <span id="totalItems" class="text-purple-600">0</span></span>
                        </div>
                        <div style="height: 220px; position: relative;">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- Category Stats Grid -->
                    <div id="categoryStats" class="grid grid-cols-2 md:grid-cols-3 gap-3 mt-6">
                        <!-- Stats will be populated by JavaScript -->
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                    <!-- Top Locations with Pagination -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 fade-in">
                        <div class="flex items-center mb-6">
                            <div class="bg-orange-600 rounded-xl p-3 mr-4">
                                <i class="fas fa-map-marker-alt text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-800">Top Locations for Found Items</h3>
                                <p class="text-sm text-gray-600">Most common locations where items are found</p>
                            </div>
                        </div>

                        <!-- Location list container -->
                        <div id="locationList" class="space-y-3 min-h-[240px]">
                            <?php if ($location_stats): ?>
                                <?php foreach ($location_stats as $index => $location): ?>
                                    <div class="location-item flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition <?php echo $index >= 5 ? 'hidden' : ''; ?>" data-index="<?php echo $index; ?>">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center flex-shrink-0">
                                                <i class="fas fa-map-pin text-blue-600 text-sm"></i>
                                            </div>
                                            <span class="font-semibold text-gray-800"><?php echo htmlspecialchars($location['location_found']); ?></span>
                                        </div>
                                        <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold flex-shrink-0">
                                            <?php echo $location['count']; ?> items
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-gray-500 text-center py-8">No location data available</p>
                            <?php endif; ?>
                        </div>

                        <!-- Pagination Controls -->
                        <?php if (count($location_stats) > 5): ?>
                        <div class="flex items-center justify-between mt-5 pt-4 border-t border-gray-100">
                            <span id="locationPageInfo" class="text-sm text-gray-500 font-medium"></span>
                            <div class="flex items-center gap-2">
                                <button id="locPrevBtn" onclick="changeLocationPage(-1)"
                                    class="pagination-btn flex items-center gap-1 px-4 py-2 bg-gray-100 hover:bg-orange-100 text-gray-700 hover:text-orange-700 rounded-lg text-sm font-semibold border border-gray-200 hover:border-orange-300">
                                    <i class="fas fa-chevron-left text-xs"></i> Prev
                                </button>
                                <div id="locationPageDots" class="flex items-center gap-1"></div>
                                <button id="locNextBtn" onclick="changeLocationPage(1)"
                                    class="pagination-btn flex items-center gap-1 px-4 py-2 bg-gray-100 hover:bg-orange-100 text-gray-700 hover:text-orange-700 rounded-lg text-sm font-semibold border border-gray-200 hover:border-orange-300">
                                    Next <i class="fas fa-chevron-right text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Recent Activity -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 fade-in">
                        <div class="flex items-center mb-6">
                            <div class="bg-indigo-600 rounded-xl p-3 mr-4">
                                <i class="fas fa-clock text-white text-xl"></i>
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-gray-800">Recent Activity</h3>
                                <p class="text-sm text-gray-600"><?php echo $items_in_range; ?> items in selected range</p>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="text-left py-3 text-xs font-semibold text-gray-600 uppercase tracking-wider">Item</th>
                                        <th class="text-left py-3 text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                        <th class="text-left py-3 text-xs font-semibold text-gray-600 uppercase tracking-wider">Owner</th>
                                        <th class="text-left py-3 text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_data as $item): ?>
                                        <tr class="border-b border-gray-100 table-row-hover">
                                            <td class="py-3">
                                                <div class="font-semibold text-gray-900"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($item['category'] ?? ''); ?></div>
                                            </td>
                                            <td class="py-3">
                                                <span class="px-3 py-1 text-xs rounded-full font-semibold 
                                                    <?php 
                                                    echo match($item['status']) {
                                                        'lost' => 'bg-yellow-100 text-yellow-800',
                                                        'found' => 'bg-green-100 text-green-800',
                                                        'claimed' => 'bg-blue-100 text-blue-800',
                                                        default => 'bg-gray-100 text-gray-800'
                                                    };
                                                    ?>">
                                                    <?php echo ucfirst($item['status']); ?>
                                                </span>
                                            </td>
                                            <td class="py-3 text-sm text-gray-600">
                                                <?php echo htmlspecialchars($item['owner_name'] ?? 'N/A'); ?>
                                            </td>
                                            <td class="py-3 text-sm text-gray-600">
                                                <?php echo date('M j, Y H:i', strtotime($item['date_reported'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script>
        // Category Chart - Enhanced Modern Design
        const categoryCtx = document.getElementById('categoryChart').getContext('2d');
        const categoryLabels = <?php echo json_encode(array_column($category_stats, 'category')); ?>;
        const categoryData = <?php echo json_encode(array_column($category_stats, 'count')); ?>;
        const totalItems = categoryData.reduce((sum, val) => sum + val, 0);
        
        // Update total items display
        document.getElementById('totalItems').textContent = totalItems;
        
        // Modern color palette with gradients
        const modernColors = [
            '#8B5CF6', '#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#EC4899', '#6366F1', '#14B8A6', '#F97316', '#84CC16'
        ];
        
        // Create gradient colors
        const gradientColors = modernColors.map(color => {
            const gradient = categoryCtx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, color + 'DD');
            gradient.addColorStop(1, color);
            return gradient;
        });
        
        let currentChartType = 'doughnut';
        let categoryChart;
        
        function createChart(type = 'doughnut') {
            if (categoryChart) {
                categoryChart.destroy();
            }
            
            const isDoughnut = type === 'doughnut';
            
            categoryChart = new Chart(categoryCtx, {
                type: type,
                data: {
                    labels: categoryLabels,
                    datasets: [{
                        data: categoryData,
                        backgroundColor: gradientColors,
                        borderColor: '#ffffff',
                        borderWidth: 3,
                        hoverOffset: isDoughnut ? 8 : 4,
                        hoverBorderWidth: 4,
                        hoverBorderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: isDoughnut ? '65%' : undefined,
                    borderRadius: 8,
                    spacing: 2,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#ffffff',
                            bodyColor: '#ffffff',
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: true,
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.parsed;
                                    const percentage = ((value / totalItems) * 100).toFixed(1);
                                    return `${label}: ${value} items (${percentage}%)`;
                                }
                            }
                        }
                    },
                    animation: {
                        animateRotate: true,
                        animateScale: false,
                        duration: 1000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
        }
        
        // Initialize chart
        createChart('doughnut');
        
        // Toggle chart type
        function toggleChartType() {
            currentChartType = currentChartType === 'doughnut' ? 'bar' : 'doughnut';
            const icon = document.getElementById('chartToggleIcon');
            icon.className = currentChartType === 'doughnut' ? 'fas fa-chart-pie text-gray-600' : 'fas fa-chart-bar text-gray-600';
            createChart(currentChartType);
        }
        
        // Download chart as image
        function downloadChart() {
            const link = document.createElement('a');
            link.download = `category-chart-${new Date().toISOString().split('T')[0]}.png`;
            link.href = categoryChart.toBase64Image();
            link.click();
        }
        
        // Populate category stats
        function populateCategoryStats() {
            const statsContainer = document.getElementById('categoryStats');
            statsContainer.innerHTML = '';
            
            categoryLabels.forEach((label, index) => {
                const value = categoryData[index];
                const percentage = ((value / totalItems) * 100).toFixed(1);
                const color = modernColors[index % modernColors.length];
                
                const statCard = document.createElement('div');
                statCard.className = 'flex items-center space-x-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition cursor-pointer';
                statCard.innerHTML = `
                    <div class="w-3 h-3 rounded-full" style="background-color: ${color}"></div>
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-semibold text-gray-800 truncate">${label}</div>
                        <div class="text-xs text-gray-500">${value} items (${percentage}%)</div>
                    </div>
                `;
                
                statCard.addEventListener('click', () => {
                    // Highlight chart segment
                    const meta = categoryChart.getDatasetMeta(0);
                    meta.data[index].hidden = !meta.data[index].hidden;
                    categoryChart.update();
                });
                
                statsContainer.appendChild(statCard);
            });
        }
        
        populateCategoryStats();

        // ── Location Pagination ──────────────────────────────────────────────
        const ITEMS_PER_PAGE = 5;
        let currentLocationPage = 1;
        const locationItems = document.querySelectorAll('.location-item');
        const totalLocationPages = Math.ceil(locationItems.length / ITEMS_PER_PAGE);

        function renderLocationPage(page) {
            currentLocationPage = page;
            const start = (page - 1) * ITEMS_PER_PAGE;
            const end = start + ITEMS_PER_PAGE;

            locationItems.forEach((item, index) => {
                item.classList.toggle('hidden', index < start || index >= end);
            });

            // Update info text
            const pageInfo = document.getElementById('locationPageInfo');
            if (pageInfo) {
                const showing = Math.min(end, locationItems.length);
                pageInfo.textContent = `Showing ${start + 1}–${showing} of ${locationItems.length}`;
            }

            // Update prev/next buttons
            const prevBtn = document.getElementById('locPrevBtn');
            const nextBtn = document.getElementById('locNextBtn');
            if (prevBtn) prevBtn.disabled = page === 1;
            if (nextBtn) nextBtn.disabled = page === totalLocationPages;

            // Render page dots
            const dotsContainer = document.getElementById('locationPageDots');
            if (dotsContainer) {
                dotsContainer.innerHTML = '';
                for (let i = 1; i <= totalLocationPages; i++) {
                    const dot = document.createElement('button');
                    dot.className = `w-2.5 h-2.5 rounded-full transition-all duration-200 ${
                        i === page
                            ? 'bg-orange-500 scale-125'
                            : 'bg-gray-300 hover:bg-orange-300'
                    }`;
                    dot.onclick = () => renderLocationPage(i);
                    dotsContainer.appendChild(dot);
                }
            }
        }

        function changeLocationPage(delta) {
            const newPage = currentLocationPage + delta;
            if (newPage >= 1 && newPage <= totalLocationPages) {
                renderLocationPage(newPage);
            }
        }

        // Initialize pagination on load
        if (locationItems.length > 0) {
            renderLocationPage(1);
        }

        // Reset dates function
        function resetDates() {
            const today = new Date();
            const thirtyDaysAgo = new Date(today.getTime() - (30 * 24 * 60 * 60 * 1000));
            
            document.getElementById('start_date').value = thirtyDaysAgo.toISOString().split('T')[0];
            document.getElementById('end_date').value = today.toISOString().split('T')[0];
            window.location.href = 'reports.php';
        }

        // Export functions
        function exportToCSV() {
            const data = <?php echo json_encode($recent_data); ?>;
            let csv = 'Item Name,Category,Status,Owner,Date Reported,Location\n';
            
            data.forEach(item => {
                csv += `"${item.item_name}","${item.category || ''}","${item.status}","${item.owner_name || ''}","${item.date_reported}","${item.location_found || ''}"\n`;
            });
            
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `look_report_${new Date().toISOString().split('T')[0]}.csv`;
            a.click();
        }

        function exportToPDF() {
            window.print();
        }

        function printReport() {
            window.print();
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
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
        document.addEventListener('click', function(event) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.mobile-menu-btn');
            
            if (window.innerWidth < 768 && 
                !sidebar.contains(event.target) && 
                !menuBtn.contains(event.target) && 
                sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
        });

        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
            toggleSidebar();
        });
    </script>
</body>
</html>