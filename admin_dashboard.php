<?php
require 'auth_helper.php';
requireRole('admin');

// Get statistics
try {
    $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $total_items = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $lost_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'lost'")->fetchColumn();
    $found_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'found'")->fetchColumn();
    $claimed_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'claimed'")->fetchColumn();
    
    // Get recent notifications
    $recent_notifications = $pdo->query("
        SELECT * FROM notifications 
        WHERE user_target = 'admin@look.com' 
        ORDER BY created_at DESC 
        LIMIT 5
    ")->fetchAll();
    
    // Get unread notification count
    $unread_count = $pdo->query("
        SELECT COUNT(*) FROM notifications 
        WHERE user_target = 'admin@look.com' AND is_read = FALSE
    ")->fetchColumn();
    
    // Recent items
    $recent_items = $pdo->query("
        SELECT i.*, s.full_name as owner_name 
        FROM items i 
        LEFT JOIN students s ON i.owner_student_id = s.id 
        ORDER BY i.date_reported DESC 
        LIMIT 5
    ")->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error loading dashboard data";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            .main-content {
                margin-left: 0;
            }
            .stat-card {
                margin-bottom: 1rem;
            }
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 via-white to-blue-50 min-h-screen">
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-gray-900 text-white p-3 rounded-lg shadow-lg" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div class="flex h-screen">
        <!-- Sidebar -->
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
                <a href="admin_dashboard.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-home w-6 mr-4"></i>
                    <span class="font-medium">Dashboard</span>
                </a>
                <a href="register_student.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-user-plus w-6 mr-4"></i>
                    <span class="font-medium">Register Student</span>
                </a>
                <!-- NEW: View All Students Link -->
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
                <a href="reports.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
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
        <div class="main-content flex-1 flex flex-col ml-0 md:ml-0">
            <!-- Top Bar -->
            <header class="bg-white shadow-lg border-b border-gray-200">
                <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                    <div class="mb-4 md:mb-0">
                        <h2 class="text-3xl font-bold gradient-text">Dashboard</h2>
                        <p class="text-sm text-gray-600 mt-1">Welcome back, <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span></p>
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
                                
                                <div class="p-3 border-t border-gray-200 bg-gray-50">
                                    <a href="notifications.php" class="block text-center text-blue-600 hover:text-blue-800 text-sm font-medium">
                                        View All Notifications <i class="fas fa-arrow-right ml-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <button class="p-3 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                            <i class="fas fa-cog text-lg"></i>
                        </button>
                        <div class="hidden md:block">
                            <div class="text-right">
                                <p class="text-sm font-medium text-gray-800"><?php echo date('l, F j, Y'); ?></p>
                                <p class="text-xs text-gray-500"><?php echo date('g:i A'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Main Content Area -->
            <main class="flex-1 overflow-auto p-4 md:p-8">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6 mb-8">
                    <div class="stat-card rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-6">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl p-4 shadow-lg">
                                <i class="fas fa-graduation-cap text-white text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-green-600 font-bold bg-green-100 px-2 py-1 rounded-full">+12%</span>
                                <p class="text-xs text-gray-500 mt-1">vs last month</p>
                            </div>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $total_students; ?></h3>
                        <p class="text-sm font-medium text-gray-600">Total Students</p>
                        <div class="mt-4 h-1 bg-gradient-to-r from-blue-500 to-blue-600 rounded-full"></div>
                    </div>
                    
                    <div class="stat-card rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-6">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl p-4 shadow-lg">
                                <i class="fas fa-box text-white text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-gray-600 font-bold bg-gray-100 px-2 py-1 rounded-full">+5%</span>
                                <p class="text-xs text-gray-500 mt-1">vs last month</p>
                            </div>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $total_items; ?></h3>
                        <p class="text-sm font-medium text-gray-600">Total Items</p>
                        <div class="mt-4 h-1 bg-gradient-to-r from-green-500 to-green-600 rounded-full"></div>
                    </div>
                    
                    <div class="stat-card rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-6">
                            <div class="bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl p-4 shadow-lg">
                                <i class="fas fa-exclamation-triangle text-white text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-red-600 font-bold bg-red-100 px-2 py-1 rounded-full">+8%</span>
                                <p class="text-xs text-gray-500 mt-1">vs last month</p>
                            </div>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $lost_items; ?></h3>
                        <p class="text-sm font-medium text-gray-600">Lost Items</p>
                        <div class="mt-4 h-1 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-full"></div>
                    </div>
                    
                    <div class="stat-card rounded-2xl shadow-lg p-6 border border-gray-100">
                        <div class="flex items-center justify-between mb-6">
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl p-4 shadow-lg">
                                <i class="fas fa-hand-holding text-white text-2xl"></i>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-green-600 font-bold bg-green-100 px-2 py-1 rounded-full">+15%</span>
                                <p class="text-xs text-gray-500 mt-1">vs last month</p>
                            </div>
                        </div>
                        <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $claimed_items; ?></h3>
                        <p class="text-sm font-medium text-gray-600">Claimed Items</p>
                        <div class="mt-4 h-1 bg-gradient-to-r from-purple-500 to-purple-600 rounded-full"></div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                    <div class="flex items-center mb-6">
                        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-xl p-3 mr-4">
                            <i class="fas fa-bolt text-white text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800">Quick Actions</h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <a href="register_student.php" class="action-card rounded-xl p-6 text-center shadow-md border border-gray-100">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl w-16 h-16 flex items-center justify-center mx-auto mb-4 shadow-lg">
                                <i class="fas fa-user-plus text-white text-xl"></i>
                            </div>
                            <p class="text-base font-semibold text-gray-800">Register Student</p>
                            <p class="text-xs text-gray-600 mt-2">Add new student with QR</p>
                        </a>
                        
                        <a href="students_list.php" class="action-card rounded-xl p-6 text-center shadow-md border border-gray-100">
                            <div class="bg-gradient-to-r from-teal-500 to-cyan-600 rounded-xl w-16 h-16 flex items-center justify-center mx-auto mb-4 shadow-lg">
                                <i class="fas fa-users text-white text-xl"></i>
                            </div>
                            <p class="text-base font-semibold text-gray-800">View Students</p>
                            <p class="text-xs text-gray-600 mt-2">Manage all students</p>
                        </a>
                        
                        <a href="manage_items.php" class="action-card rounded-xl p-6 text-center shadow-md border border-gray-100">
                            <div class="bg-gradient-to-r from-green-500 to-green-600 rounded-xl w-16 h-16 flex items-center justify-center mx-auto mb-4 shadow-lg">
                                <i class="fas fa-box-open text-white text-xl"></i>
                            </div>
                            <p class="text-base font-semibold text-gray-800">Manage Items</p>
                            <p class="text-xs text-gray-600 mt-2">Lost & found management</p>
                        </a>
                        
                        <a href="scan_qr.php" class="action-card rounded-xl p-6 text-center shadow-md border border-gray-100">
                            <div class="bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl w-16 h-16 flex items-center justify-center mx-auto mb-4 shadow-lg">
                                <i class="fas fa-qrcode text-white text-xl"></i>
                            </div>
                            <p class="text-base font-semibold text-gray-800">Scan QR Code</p>
                            <p class="text-xs text-gray-600 mt-2">Identify items quickly</p>
                        </a>
                    </div>
                </div>

                <!-- Recent Notifications -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <div class="bg-gradient-to-r from-red-500 to-orange-600 rounded-xl p-3 mr-4">
                                <i class="fas fa-bell text-white text-xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-gray-800">Recent Notifications</h3>
                            <?php if ($unread_count > 0): ?>
                                <span class="ml-3 px-2 py-1 bg-red-500 text-white text-xs rounded-full"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="notifications.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">View All</a>
                    </div>
                    
                    <?php if (empty($recent_notifications)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-bell-slash text-4xl mb-4"></i>
                            <p>No notifications yet</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($recent_notifications as $notification): ?>
                                <div class="flex items-start p-4 bg-gray-50 rounded-lg border-l-4 <?php echo $notification['is_read'] ? 'border-gray-300' : 'border-red-500'; ?> cursor-pointer hover:bg-gray-100 transition" onclick="markNotificationAsRead(<?php echo $notification['id']; ?>)">
                                    <div class="flex-shrink-0 mr-3">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center <?php echo $notification['is_read'] ? 'bg-gray-400' : 'bg-red-500'; ?>">
                                            <i class="fas fa-bell text-white text-sm"></i>
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <p class="text-sm text-gray-800 font-medium"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            <?php echo date('M j, Y - g:i A', strtotime($notification['created_at'])); ?>
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="ml-2 px-2 py-1 bg-red-100 text-red-600 text-xs rounded">New</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                </main>
        </div>
    </div>

    <script>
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

        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Highlight active sidebar item based on current page
        document.addEventListener('DOMContentLoaded', function() {
            const currentPage = window.location.pathname.split('/').pop();
            document.querySelectorAll('.sidebar-item').forEach(item => {
                item.classList.remove('active');
                const href = item.getAttribute('href');
                if (href === currentPage || (currentPage === '' && href === 'admin_dashboard.php')) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>