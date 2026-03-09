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

$token = $_GET['token'] ?? '';
$student = null;
$found = false;

if (!empty($token)) {
    // Fetch student info based on QR Token
    $stmt = $pdo->prepare("SELECT * FROM students WHERE qr_token = ?");
    $stmt->execute([$token]);
    $student = $stmt->fetch();
    
    if ($student) {
        $found = true;
        
        // Handle form submission for found item
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $finder_name = $_POST['finder_name'];
            $location = $_POST['location'];
            $item_description = $_POST['item_description'];
            
            // Record the Found Item
            $item_stmt = $pdo->prepare("INSERT INTO items (item_name, category, description, status, location_found, owner_student_id) VALUES ('QR Tagged Item', 'General', ?, 'found', ?, ?)");
            $item_stmt->execute([$item_description, $location, $student['id']]);
            
            // Create Notification Entry
            $msg = "Good news! An item tagged with your QR code was found at $location by $finder_name. Please visit the office to claim it.";
            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)");
            $notif_stmt->execute([$student['contact_email'], $msg]);
            
            // Redirect to success page
            header('Location: scan_qr.php?token=' . $token . '&success=1');
            exit;
        }
    }
}

// Handle success message
$success = isset($_GET['success']) && $_GET['success'] == '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Scanner - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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
        
        /* QR Scanner Styles */
        .qr-scanner-container {
            position: relative;
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        
        #qr-reader {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .scanner-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 200px;
            height: 200px;
            border: 3px solid #3B82F6;
            border-radius: 12px;
            pointer-events: none;
            z-index: 10;
        }
        
        .scanner-corner {
            position: absolute;
            width: 20px;
            height: 20px;
            border: 3px solid #3B82F6;
        }
        
        .scanner-corner.tl {
            top: -3px;
            left: -3px;
            border-right: none;
            border-bottom: none;
        }
        
        .scanner-corner.tr {
            top: -3px;
            right: -3px;
            border-left: none;
            border-bottom: none;
        }
        
        .scanner-corner.bl {
            bottom: -3px;
            left: -3px;
            border-right: none;
            border-top: none;
        }
        
        .scanner-corner.br {
            bottom: -3px;
            right: -3px;
            border-left: none;
            border-top: none;
        }
        
        .scan-line {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #3B82F6, transparent);
            animation: scan 2s linear infinite;
        }
        
        @keyframes scan {
            0% { top: 0; }
            100% { top: 100%; }
        }
        
        .camera-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .scanner-button {
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .scanner-button.primary {
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: white;
        }
        
        .scanner-button.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }
        
        .scanner-button.secondary {
            background: #6B7280;
            color: white;
        }
        
        .scanner-button.secondary:hover {
            background: #4B5563;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: none;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }
        
        .modal-overlay.active {
            display: flex !important;
            animation: fadeIn 0.3s ease-out;
        }
        
        .modal-content {
            background: white;
            border-radius: 1rem;
            max-width: 90%;
            max-height: 90%;
            width: 600px;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            animation: slideUp 0.3s ease-out;
            position: relative;
            z-index: 10000;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        
        .modal-header {
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%);
            color: white;
            padding: 1.5rem;
            border-radius: 1rem 1rem 0 0;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #e5e7eb;
            background: #f9fafb;
            border-radius: 0 0 1rem 1rem;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 0.5rem;
            border: 1px solid #e2e8f0;
        }
        
        .info-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        .close-modal {
            background: #6b7280;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .close-modal:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }
        
        .action-button {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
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
                <a href="scan_qr.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white">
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
        <div class="main-content flex-1 flex flex-col overflow-y-auto">
            <!-- Top Bar -->
            <header class="bg-white shadow-lg border-b border-gray-200">
                <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                    <div class="mb-4 md:mb-0">
                        <h2 class="text-3xl font-bold text-gray-800">QR Code Scanner</h2>
                        <p class="text-sm text-gray-600 mt-1">Scan QR codes to identify students and report found items</p>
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
                <!-- System Info Card -->
                <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                    <div class="flex items-start space-x-4">
                        <div class="bg-blue-100 rounded-xl p-3">
                            <i class="fas fa-qrcode text-blue-600 text-2xl"></i>
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-gray-800 mb-2">QR Code Scanning System</h3>
                            <p class="text-gray-600 mb-4">Scan QR codes to identify tagged items and their owners instantly</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <i class="fas fa-user-check text-blue-500 mb-2"></i>
                                    <p class="text-sm font-medium text-gray-700">Instant Identification</p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <i class="fas fa-shield-alt text-green-500 mb-2"></i>
                                    <p class="text-sm font-medium text-gray-700">Privacy Protected</p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <i class="fas fa-bell text-purple-500 mb-2"></i>
                                    <p class="text-sm font-medium text-gray-700">Auto Notifications</p>
                                </div>
                                <div class="bg-gray-50 rounded-lg p-3">
                                    <i class="fas fa-lock text-orange-500 mb-2"></i>
                                    <p class="text-sm font-medium text-gray-700">Secure Handling</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($success): ?>
                    <!-- Success Message -->
                    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-8 fade-in">
                        <div class="flex items-center">
                            <div class="bg-green-500 rounded-full p-2 mr-3">
                                <i class="fas fa-check-circle text-white"></i>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-green-800">Item Report Submitted Successfully!</h3>
                                <p class="text-green-700 mt-1">The owner has been notified through the system. Please bring the item to the office for final verification.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($found && $student): ?>
                    <!-- Student Information -->
                    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                        <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                            <div class="flex items-center mb-4 md:mb-0">
                                <div class="bg-green-600 rounded-xl p-3 mr-4">
                                    <i class="fas fa-user-check text-white text-xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-bold text-gray-800">Student Identified</h3>
                                    <p class="text-sm text-gray-600">QR code successfully matched to registered student</p>
                                </div>
                            </div>
                            <span class="px-4 py-2 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                <i class="fas fa-check-circle mr-2"></i>Valid QR Code
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-4">
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-user text-blue-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Full Name</p>
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($student['full_name']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-id-card text-purple-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Student ID</p>
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($student['student_id_number']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-graduation-cap text-green-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Course & Year</p>
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($student['course_year'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="space-y-4">
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-envelope text-yellow-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Email</p>
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($student['contact_email']); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-phone text-red-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Phone</p>
                                        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($student['contact_phone'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center space-x-4 p-4 bg-gray-50 rounded-lg">
                                    <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center">
                                        <i class="fas fa-calendar text-indigo-600"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Registered</p>
                                        <p class="font-semibold text-gray-900"><?php echo date('M j, Y', strtotime($student['registered_at'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Scan QR Code with Camera -->
                    <div class="bg-white rounded-2xl shadow-lg p-8 border border-gray-100 fade-in">
                        <div class="max-w-md mx-auto text-center">
                            <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-camera text-4xl text-blue-600"></i>
                            </div>
                            
                            <h3 class="text-2xl font-bold text-gray-800 mb-4">Scan QR Code</h3>
                            <p class="text-gray-600 mb-8">Use your camera to scan QR codes instantly</p>
                            
                            <?php if (!empty($token) && !$found): ?>
                                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                                    <div class="flex items-center">
                                        <i class="fas fa-exclamation-triangle mr-2"></i>
                                        <span>Invalid QR Code. This QR code is not registered in the LOOK system.</span>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Camera Scanner -->
                            <div class="qr-scanner-container mb-6">
                                <div id="qr-reader"></div>
                                <div class="scanner-overlay" id="scanner-overlay" style="display: none;">
                                    <div class="scanner-corner tl"></div>
                                    <div class="scanner-corner tr"></div>
                                    <div class="scanner-corner bl"></div>
                                    <div class="scanner-corner br"></div>
                                    <div class="scan-line"></div>
                                </div>
                            </div>
                            
                            <div class="camera-controls mb-6">
                                <button id="start-scanner" class="scanner-button primary">
                                    <i class="fas fa-camera mr-2"></i>Start Camera
                                </button>
                                <button id="stop-scanner" class="scanner-button secondary" style="display: none;">
                                    <i class="fas fa-stop mr-2"></i>Stop Camera
                                </button>
                            </div>
                            
                            <!-- Manual Input Option -->
                            <div class="border-t pt-6">
                                <p class="text-sm text-gray-500 mb-4">Or enter QR token manually:</p>
                                <form method="GET" class="space-y-4">
                                    <div>
                                        <input type="text" name="token" 
                                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                               placeholder="Enter QR token" value="<?php echo htmlspecialchars($token); ?>">
                                    </div>
                                    <button type="submit" class="w-full bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-lg transition">
                                        <i class="fas fa-keyboard mr-2"></i>Submit Token
                                    </button>
                                </form>
                            </div>
                            
                            <div class="mt-8 bg-blue-50 rounded-lg p-4">
                                <h4 class="font-semibold text-blue-800 mb-3">How to use the camera scanner:</h4>
                                <ul class="text-sm text-blue-700 space-y-2">
                                    <li class="flex items-start">
                                        <i class="fas fa-camera mr-2 mt-1"></i>
                                        <span>Click "Start Camera" to activate the scanner</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-crosshairs mr-2 mt-1"></i>
                                        <span>Position the QR code within the frame</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-check-circle mr-2 mt-1"></i>
                                        <span>The scanner will automatically detect and read the code</span>
                                    </li>
                                    <li class="flex items-start">
                                        <i class="fas fa-mobile-alt mr-2 mt-1"></i>
                                        <span>Works on both desktop and mobile devices</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Student Information Modal -->
    <div id="studentModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-xl font-bold">Student Information</h3>
                        <p class="text-blue-100 text-sm mt-1">QR code successfully matched to registered student</p>
                    </div>
                    <button onclick="closeStudentModal()" class="text-white hover:text-blue-200 transition">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <div class="modal-body">
                <div id="modalStudentInfo">
                    <!-- Student info will be dynamically inserted here -->
                </div>
            </div>
            
            <div class="modal-footer">
                <div class="flex justify-between items-center">
                    <div class="text-sm text-gray-600">
                        <i class="fas fa-info-circle mr-1"></i>
                        Student information displayed
                    </div>
                    <div class="flex space-x-3">
                        <button onclick="closeStudentModal()" class="close-modal">
                            <i class="fas fa-times mr-2"></i>Close
                        </button>
                    </div>
                </div>
            </div>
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

        // Mobile menu toggle
        document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
            toggleSidebar();
        });

        // QR Code Scanner Functionality
        let html5QrCode = null;
        let isScanning = false;
        let currentStudentData = null;

        document.addEventListener('DOMContentLoaded', function() {
            const startButton = document.getElementById('start-scanner');
            const stopButton = document.getElementById('stop-scanner');
            const scannerOverlay = document.getElementById('scanner-overlay');

            startButton.addEventListener('click', function() {
                startQRScanner();
            });

            stopButton.addEventListener('click', function() {
                stopQRScanner();
            });
        });

        function startQRScanner() {
            const startButton = document.getElementById('start-scanner');
            const stopButton = document.getElementById('stop-scanner');
            const scannerOverlay = document.getElementById('scanner-overlay');

            html5QrCode = new Html5Qrcode("qr-reader");
            
            // Scanner configuration
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0
            };

            // Start scanning
            html5QrCode.start(
                { facingMode: "environment" },
                config,
                (decodedText, decodedResult) => {
                    // QR Code successfully scanned
                    console.log("QR Code detected: ", decodedText);
                    
                    // Extract token from the decoded text (handle both direct tokens and URLs)
                    let token = decodedText;
                    
                    // If it's a URL, extract the token parameter
                    if (decodedText.includes('token=')) {
                        const urlParams = new URL(decodedText).searchParams;
                        token = urlParams.get('token');
                    }
                    
                    // Fetch student information via AJAX
                    fetchStudentInfo(token);
                },
                (errorMessage) => {
                    // Handle scan error silently (continuous scanning)
                    console.debug("QR scan error: ", errorMessage);
                }
            ).then(() => {
                isScanning = true;
                startButton.style.display = 'none';
                stopButton.style.display = 'inline-flex';
                scannerOverlay.style.display = 'block';
            }).catch((err) => {
                console.error("Unable to start scanning:", err);
                showScannerError(err);
            });
        }

        function stopQRScanner() {
            const startButton = document.getElementById('start-scanner');
            const stopButton = document.getElementById('stop-scanner');
            const scannerOverlay = document.getElementById('scanner-overlay');

            if (html5QrCode && isScanning) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    startButton.style.display = 'inline-flex';
                    stopButton.style.display = 'none';
                    scannerOverlay.style.display = 'none';
                }).catch((err) => {
                    console.error("Unable to stop scanning:", err);
                });
            }
        }

        function fetchStudentInfo(token) {
            // Show loading state
            showLoadingModal();
            
            fetch(`get_student_details.php?token=${encodeURIComponent(token)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentStudentData = data.student;
                        showStudentModal(data.student);
                    } else {
                        showErrorModal(data.message || 'Student not found');
                    }
                })
                .catch(error => {
                    console.error('Error fetching student info:', error);
                    showErrorModal('Error fetching student information');
                });
        }

        function showLoadingModal() {
            const modal = document.getElementById('studentModal');
            const modalContent = modal.querySelector('.modal-content');
            
            modalContent.innerHTML = `
                <div class="modal-header">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">Processing QR Code</h3>
                            <p class="text-blue-100 text-sm mt-1">Please wait while we fetch student information...</p>
                        </div>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="flex justify-center items-center py-8">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
                    </div>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function showStudentModal(student) {
            const modal = document.getElementById('studentModal');
            const modalContent = modal.querySelector('.modal-content');
            
            modalContent.innerHTML = `
                <div class="modal-header">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">Student Information</h3>
                            <p class="text-blue-100 text-sm mt-1">QR code successfully matched to registered student</p>
                        </div>
                        <button onclick="closeStudentModal()" class="text-white hover:text-blue-200 transition">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>
                
                <div class="modal-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-icon bg-blue-100">
                                <i class="fas fa-user text-blue-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Full Name</p>
                                <p class="font-semibold text-gray-900 text-sm">${student.full_name}</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon bg-purple-100">
                                <i class="fas fa-id-card text-purple-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Student ID</p>
                                <p class="font-semibold text-gray-900 text-sm">${student.student_id_number}</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon bg-green-100">
                                <i class="fas fa-graduation-cap text-green-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Course & Year</p>
                                <p class="font-semibold text-gray-900 text-sm">${student.course_year || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon bg-yellow-100">
                                <i class="fas fa-envelope text-yellow-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Email</p>
                                <p class="font-semibold text-gray-900 text-sm">${student.contact_email}</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon bg-red-100">
                                <i class="fas fa-phone text-red-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Phone</p>
                                <p class="font-semibold text-gray-900 text-sm">${student.contact_phone || 'N/A'}</p>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon bg-indigo-100">
                                <i class="fas fa-calendar text-indigo-600"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Registered</p>
                                <p class="font-semibold text-gray-900 text-sm">${new Date(student.registered_at).toLocaleDateString()}</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-600">
                            <i class="fas fa-info-circle mr-1"></i>
                            Student information displayed
                        </div>
                        <div class="flex space-x-3">
                            <button onclick="closeStudentModal()" class="close-modal">
                                <i class="fas fa-times mr-2"></i>Close
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function showErrorModal(message) {
            const modal = document.getElementById('studentModal');
            const modalContent = modal.querySelector('.modal-content');
            
            modalContent.innerHTML = `
                <div class="modal-header bg-red-600">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">Error</h3>
                            <p class="text-red-100 text-sm mt-1">Unable to process QR code</p>
                        </div>
                        <button onclick="closeStudentModal()" class="text-white hover:text-red-200 transition">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>
                
                <div class="modal-body">
                    <div class="flex items-center p-4 bg-red-50 border border-red-200 rounded-lg">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl mr-3"></i>
                        <p class="text-red-700">${message}</p>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <div class="flex justify-end">
                        <button onclick="closeStudentModal()" class="close-modal">
                            <i class="fas fa-times mr-2"></i>Close
                        </button>
                    </div>
                </div>
            `;
            
            modal.classList.add('active');
        }

        function closeStudentModal() {
            const modal = document.getElementById('studentModal');
            modal.classList.remove('active');
            currentStudentData = null;
        }

        function submitFoundItem() {
            if (!currentStudentData) {
                alert('No student data available');
                return;
            }
            
            const finderName = document.getElementById('modal_finder_name').value;
            const location = document.getElementById('modal_location').value;
            const itemDescription = document.getElementById('modal_item_description').value;
            
            if (!finderName || !location || !itemDescription) {
                alert('Please fill in all required fields');
                return;
            }
            
            // Show loading state
            const submitButton = document.querySelector('.action-button');
            const originalText = submitButton.innerHTML;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            submitButton.disabled = true;
            
            // Submit via AJAX
            fetch('claim_process.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    'finder_name': finderName,
                    'location': location,
                    'item_description': itemDescription,
                    'student_id': currentStudentData.id,
                    'ajax': 'true'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccessModal();
                } else {
                    alert(data.message || 'Error submitting found item');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error submitting found item');
            })
            .finally(() => {
                submitButton.innerHTML = originalText;
                submitButton.disabled = false;
            });
        }

        function showSuccessModal() {
            const modal = document.getElementById('studentModal');
            const modalContent = modal.querySelector('.modal-content');
            
            modalContent.innerHTML = `
                <div class="modal-header bg-green-600">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-bold">Success!</h3>
                            <p class="text-green-100 text-sm mt-1">Found item reported successfully</p>
                        </div>
                        <button onclick="closeStudentModal()" class="text-white hover:text-green-200 transition">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                </div>
                
                <div class="modal-body">
                    <div class="flex items-center p-4 bg-green-50 border border-green-200 rounded-lg">
                        <i class="fas fa-check-circle text-green-600 text-xl mr-3"></i>
                        <div>
                            <p class="text-green-700 font-semibold">Item Report Submitted Successfully!</p>
                            <p class="text-green-600 text-sm mt-1">The owner has been notified through the system. Please bring the item to the office for final verification.</p>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <div class="flex justify-end">
                        <button onclick="closeStudentModal()" class="action-button">
                            <i class="fas fa-check mr-2"></i>Done
                        </button>
                    </div>
                </div>
            `;
        }

        function showScannerError(error) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6';
            errorDiv.innerHTML = `
                <div class="flex items-center">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    <span>Camera access denied or not available. Please check your camera permissions or use manual input.</span>
                </div>
            `;
            
            const scannerContainer = document.querySelector('.qr-scanner-container');
            scannerContainer.parentNode.insertBefore(errorDiv, scannerContainer);
            
            // Remove error message after 5 seconds
            setTimeout(() => {
                if (errorDiv.parentNode) {
                    errorDiv.parentNode.removeChild(errorDiv);
                }
            }, 5000);
        }

        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (isScanning) {
                stopQRScanner();
            }
        });
    </script>
</body>
</html>
