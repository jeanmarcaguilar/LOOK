<?php
require 'auth_helper.php';
requireRole('admin');

require 'db_connect.php';

$success = '';
$error = '';

// Handle mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $notification_id = $_POST['notification_id'];
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_target = 'admin@look.com'");
        $stmt->execute([$notification_id]);
        header('Location: notifications.php?success=marked_read');
        exit;
    } catch (PDOException $e) {
        $error = "Error marking notification as read.";
    }
}

// Handle mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_target = 'admin@look.com'");
        $stmt->execute();
        header('Location: notifications.php?success=marked_all_read');
        exit;
    } catch (PDOException $e) {
        $error = "Error marking all notifications as read.";
    }
}

// Read success message from GET (after redirect)
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'marked_read') {
        $success = "Notification marked as read.";
    } elseif ($_GET['success'] === 'marked_all_read') {
        $success = "All notifications marked as read.";
    }
}

// Pagination settings
$notifications_per_page = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $notifications_per_page;

// Fetch notifications with pagination
try {
    // Get total notifications count
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_target = 'admin@look.com'");
    $total_stmt->execute();
    $total_notifications = $total_stmt->fetchColumn();
    $total_pages = ceil($total_notifications / $notifications_per_page);

    // Clamp page to valid range
    if ($page > $total_pages && $total_pages > 0) {
        $page = $total_pages;
        $offset = ($page - 1) * $notifications_per_page;
    }

    // Get notifications for current page
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_target = 'admin@look.com' 
        ORDER BY created_at DESC
        LIMIT " . (int)$notifications_per_page . " OFFSET " . (int)$offset . "
    ");
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unread count
    $unread_stmt = $pdo->prepare("
        SELECT COUNT(*) FROM notifications 
        WHERE user_target = 'admin@look.com' AND is_read = FALSE
    ");
    $unread_stmt->execute();
    $unread_count = $unread_stmt->fetchColumn();

} catch (PDOException $e) {
    $error = "Error loading notifications.";
    $notifications = [];
    $total_notifications = 0;
    $total_pages = 1;
    $unread_count = 0;
}

// Helper: build pagination URL preserving existing GET params except page
function pageUrl($p) {
    $params = $_GET;
    unset($params['success']); // don't carry success flash across pages
    $params['page'] = $p;
    return 'notifications.php?' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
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
        .notification-item {
            transition: all 0.3s ease;
        }
        .notification-item:hover {
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
        /* Pagination active dot */
        .page-btn-active {
            background-color: #2563EB;
            color: #fff;
            border-color: #2563EB;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">

    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-lg shadow-lg">
        <i class="fas fa-bars text-lg"></i>
    </button>

    <div class="flex h-screen overflow-hidden">

        <!-- ===================== SIDEBAR ===================== -->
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
                <a href="reports.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white">
                    <i class="fas fa-chart-bar w-6 mr-4"></i>
                    <span class="font-medium">Reports</span>
                </a>
                <a href="notifications.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white">
                    <i class="fas fa-bell w-6 mr-4"></i>
                    <span class="font-medium">Notifications</span>
                    <?php if ($unread_count > 0): ?>
                        <span class="ml-auto bg-red-500 text-white text-xs rounded-full px-2 py-0.5"><?php echo $unread_count; ?></span>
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
        <!-- =================== END SIDEBAR =================== -->

        <!-- Main Content -->
        <div class="flex-1 flex flex-col overflow-hidden">

            <!-- Top Bar -->
            <header class="bg-white shadow-lg border-b border-gray-200 flex-shrink-0">
                <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                    <div class="mb-4 md:mb-0">
                        <h2 class="text-3xl font-bold text-gray-800">Notifications</h2>
                        <p class="text-sm text-gray-600 mt-1">Manage system notifications</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <?php if ($unread_count > 0): ?>
                            <form method="POST" class="inline">
                                <input type="hidden" name="mark_all_read" value="1">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg transition">
                                    <i class="fas fa-check-double mr-2"></i>Mark All Read
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-auto p-4 md:p-8 bg-gray-50">

                <!-- Flash Messages -->
                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 fade-in flex items-center">
                        <div class="bg-green-500 rounded-full p-2 mr-3 flex-shrink-0">
                            <i class="fas fa-check text-white text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-green-800">Success!</h3>
                            <p class="text-green-700 text-sm mt-0.5"><?php echo htmlspecialchars($success); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 fade-in flex items-center">
                        <div class="bg-red-500 rounded-full p-2 mr-3 flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                        </div>
                        <div>
                            <h3 class="font-semibold text-red-800">Error!</h3>
                            <p class="text-red-700 text-sm mt-0.5"><?php echo htmlspecialchars($error); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($notifications)): ?>
                    <!-- Empty State -->
                    <div class="bg-white rounded-2xl shadow-lg p-12 border border-gray-100 text-center fade-in">
                        <i class="fas fa-bell-slash text-6xl text-gray-300 mb-4"></i>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">No Notifications</h3>
                        <p class="text-gray-600">You don't have any notifications yet.</p>
                        <p class="text-sm text-gray-400 mt-2">Notifications will appear here when users report missing or found items.</p>
                    </div>

                <?php else: ?>
                    <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden fade-in">

                        <!-- Card Header -->
                        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-gray-800">All Notifications</h3>
                            <span class="bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm font-semibold">
                                <?php echo $unread_count; ?> unread
                            </span>
                        </div>

                        <!-- Notification List -->
                        <div class="divide-y divide-gray-100">
                            <?php foreach ($notifications as $notification): ?>
                                <div class="notification-item flex items-start px-6 py-4
                                    <?php echo $notification['is_read'] ? 'bg-white' : 'bg-red-50'; ?>
                                    border-l-4
                                    <?php echo $notification['is_read'] ? 'border-gray-200' : 'border-red-500'; ?>
                                    hover:bg-gray-50">

                                    <!-- Icon -->
                                    <div class="flex-shrink-0 mr-4 mt-1">
                                        <div class="w-10 h-10 rounded-full flex items-center justify-center
                                            <?php echo $notification['is_read'] ? 'bg-gray-300' : 'bg-red-500'; ?>">
                                            <i class="fas fa-bell text-white text-sm"></i>
                                        </div>
                                    </div>

                                    <!-- Body -->
                                    <div class="flex-1 min-w-0">
                                        <p class="text-gray-800 font-medium leading-snug">
                                            <?php echo htmlspecialchars($notification['message']); ?>
                                        </p>
                                        <div class="flex flex-wrap items-center gap-2 mt-1">
                                            <span class="text-xs text-gray-400">
                                                <i class="far fa-clock mr-1"></i>
                                                <?php echo date('F j, Y \a\t g:i A', strtotime($notification['created_at'])); ?>
                                            </span>
                                            <?php if (!$notification['is_read']): ?>
                                                <span class="px-2 py-0.5 bg-red-100 text-red-600 text-xs rounded-full font-semibold">New</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!$notification['is_read']): ?>
                                            <form method="POST" class="mt-2 inline-block">
                                                <input type="hidden" name="mark_read" value="1">
                                                <input type="hidden" name="notification_id" value="<?php echo (int)$notification['id']; ?>">
                                                <button type="submit"
                                                    class="text-blue-600 hover:text-blue-800 text-sm font-medium transition">
                                                    <i class="fas fa-check mr-1"></i>Mark as Read
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="mt-2 inline-block text-xs text-gray-400">
                                                <i class="fas fa-check-double mr-1"></i>Read
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- =================== PAGINATION =================== -->
                        <?php if ($total_pages > 1): ?>
                        <div class="px-6 py-4 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-4">

                            <!-- Info text -->
                            <p class="text-sm text-gray-500">
                                Showing
                                <span class="font-semibold text-gray-700"><?php echo ($page - 1) * $notifications_per_page + 1; ?></span>
                                –
                                <span class="font-semibold text-gray-700"><?php echo min($page * $notifications_per_page, $total_notifications); ?></span>
                                of
                                <span class="font-semibold text-gray-700"><?php echo $total_notifications; ?></span>
                                notifications
                            </p>

                            <!-- Page buttons -->
                            <nav class="flex items-center gap-1" aria-label="Pagination">

                                <!-- First page -->
                                <?php if ($page > 1): ?>
                                    <a href="<?php echo pageUrl(1); ?>"
                                       title="First page"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                <?php endif; ?>

                                <!-- Previous page -->
                                <?php if ($page > 1): ?>
                                    <a href="<?php echo pageUrl($page - 1); ?>"
                                       title="Previous page"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="px-3 py-2 text-sm bg-gray-100 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">
                                        <i class="fas fa-chevron-left"></i>
                                    </span>
                                <?php endif; ?>

                                <?php
                                // Show up to 5 page numbers centered around current page
                                $window   = 2;
                                $start_p  = max(1, $page - $window);
                                $end_p    = min($total_pages, $page + $window);

                                // Always show first page link
                                if ($start_p > 1): ?>
                                    <a href="<?php echo pageUrl(1); ?>"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700 transition">1</a>
                                    <?php if ($start_p > 2): ?>
                                        <span class="px-2 py-2 text-gray-400 text-sm">…</span>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php for ($i = $start_p; $i <= $end_p; $i++): ?>
                                    <?php if ($i === $page): ?>
                                        <span class="px-3 py-2 text-sm rounded-lg border page-btn-active font-semibold">
                                            <?php echo $i; ?>
                                        </span>
                                    <?php else: ?>
                                        <a href="<?php echo pageUrl($i); ?>"
                                           class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700 transition">
                                            <?php echo $i; ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endfor; ?>

                                <!-- Always show last page link -->
                                <?php if ($end_p < $total_pages): ?>
                                    <?php if ($end_p < $total_pages - 1): ?>
                                        <span class="px-2 py-2 text-gray-400 text-sm">…</span>
                                    <?php endif; ?>
                                    <a href="<?php echo pageUrl($total_pages); ?>"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-700 transition">
                                        <?php echo $total_pages; ?>
                                    </a>
                                <?php endif; ?>

                                <!-- Next page -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="<?php echo pageUrl($page + 1); ?>"
                                       title="Next page"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                <?php else: ?>
                                    <span class="px-3 py-2 text-sm bg-gray-100 border border-gray-200 rounded-lg text-gray-400 cursor-not-allowed">
                                        <i class="fas fa-chevron-right"></i>
                                    </span>
                                <?php endif; ?>

                                <!-- Last page -->
                                <?php if ($page < $total_pages): ?>
                                    <a href="<?php echo pageUrl($total_pages); ?>"
                                       title="Last page"
                                       class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 text-gray-600 transition">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                <?php endif; ?>

                            </nav>
                        </div>
                        <?php endif; ?>
                        <!-- ================= END PAGINATION ================= -->

                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script>
        // Mobile sidebar toggle
        const sidebar  = document.getElementById('sidebar');
        const menuBtn  = document.querySelector('.mobile-menu-btn');

        menuBtn.addEventListener('click', () => sidebar.classList.toggle('open'));

        document.addEventListener('click', (e) => {
            if (window.innerWidth < 768 &&
                !sidebar.contains(e.target) &&
                !menuBtn.contains(e.target) &&
                sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
        });

        // Auto-dismiss flash messages after 4 seconds
        const flashes = document.querySelectorAll('.fade-in[class*="bg-green"], .fade-in[class*="bg-red"]');
        flashes.forEach(el => {
            setTimeout(() => {
                el.style.transition = 'opacity 0.5s ease';
                el.style.opacity    = '0';
                setTimeout(() => el.remove(), 500);
            }, 4000);
        });
    </script>
</body>
</html>