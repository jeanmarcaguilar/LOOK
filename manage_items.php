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

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $error = '';
    $success = '';
    
    if ($action == 'add') {
        $item_name = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'lost';
        $location_found = trim($_POST['location_found'] ?? '');
        $owner_name = trim($_POST['owner_name'] ?? '');
        $owner_contact = trim($_POST['owner_contact'] ?? '');
        $owner_email = trim($_POST['owner_email'] ?? '');
        
        // Validation
        if (empty($item_name)) {
            $error = "Item name is required.";
        } elseif (empty($description)) {
            $error = "Description is required.";
        } elseif (strlen($item_name) > 100) {
            $error = "Item name must be less than 100 characters.";
        } elseif (strlen($description) > 500) {
            $error = "Description must be less than 500 characters.";
        } elseif (!empty($owner_email) && !filter_var($owner_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            // Handle image upload
            $image_path = null;
            if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
                $upload_dir = 'uploads/items/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_name = time() . '_' . basename($_FILES['item_image']['name']);
                $target_file = $upload_dir . $file_name;
                
                $check = getimagesize($_FILES['item_image']['tmp_name']);
                if($check === false) {
                    $error = "File is not a valid image.";
                } elseif ($_FILES['item_image']['size'] > 5 * 1024 * 1024) {
                    $error = "Image size must be less than 5MB.";
                } else {
                    if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
                        $image_path = $target_file;
                    } else {
                        $error = "Failed to upload image. Please try again.";
                    }
                }
            }
            
            if (empty($error)) {
                $stmt = $pdo->prepare("INSERT INTO items (item_name, category, description, status, location_found, owner_name, owner_contact, owner_email, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$item_name, $category, $description, $status, $location_found, $owner_name, $owner_contact, $owner_email, $image_path])) {
                    $success = "Item added successfully!";
                } else {
                    $error = "Failed to add item. Please try again.";
                }
            }
        }
    } elseif ($action == 'edit') {
        $id = $_POST['id'];
        $item_name = trim($_POST['item_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'lost';
        $location_found = trim($_POST['location_found'] ?? '');
        $owner_name = trim($_POST['owner_name'] ?? '');
        $owner_contact = trim($_POST['owner_contact'] ?? '');
        $owner_email = trim($_POST['owner_email'] ?? '');
        $finder_name = trim($_POST['finder_name'] ?? '');
        $finder_contact = trim($_POST['finder_contact'] ?? '');
        $finder_email = trim($_POST['finder_email'] ?? '');
        $student_name = trim($_POST['student_name'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        
        // Validation
        if (empty($item_name)) {
            $error = "Item name is required.";
        } elseif (empty($description)) {
            $error = "Description is required.";
        } elseif (strlen($item_name) > 100) {
            $error = "Item name must be less than 100 characters.";
        } elseif (strlen($description) > 500) {
            $error = "Description must be less than 500 characters.";
        } elseif (!empty($owner_email) && !filter_var($owner_email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $image_path = null;
            if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] == 0) {
                $upload_dir = 'uploads/items/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $file_name = time() . '_' . basename($_FILES['item_image']['name']);
                $target_file = $upload_dir . $file_name;
                
                $check = getimagesize($_FILES['item_image']['tmp_name']);
                if($check === false) {
                    $error = "File is not a valid image.";
                } elseif ($_FILES['item_image']['size'] > 5 * 1024 * 1024) {
                    $error = "Image size must be less than 5MB.";
                } else {
                    if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
                        $image_path = $target_file;
                    } else {
                        $error = "Failed to upload image. Please try again.";
                    }
                }
            }
            
            if (empty($error)) {
                if ($image_path) {
                    $stmt = $pdo->prepare("UPDATE items SET item_name = ?, category = ?, description = ?, status = ?, location_found = ?, owner_name = ?, owner_contact = ?, owner_email = ?, finder_name = ?, finder_contact = ?, finder_email = ?, image_path = ? WHERE id = ?");
                    if ($stmt->execute([$item_name, $category, $description, $status, $location_found, $owner_name, $owner_contact, $owner_email, $finder_name, $finder_contact, $finder_email, $image_path, $id])) {
                        $success = "Item updated successfully!";
                    } else {
                        $error = "Failed to update item. Please try again.";
                    }
                } else {
                    $stmt = $pdo->prepare("UPDATE items SET item_name = ?, category = ?, description = ?, status = ?, location_found = ?, owner_name = ?, owner_contact = ?, owner_email = ?, finder_name = ?, finder_contact = ?, finder_email = ? WHERE id = ?");
                    if ($stmt->execute([$item_name, $category, $description, $status, $location_found, $owner_name, $owner_contact, $owner_email, $finder_name, $finder_contact, $finder_email, $id])) {
                        $success = "Item updated successfully!";
                    } else {
                        $error = "Failed to update item. Please try again.";
                    }
                }
            }
        }
    } elseif ($action == 'mark_found') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE items SET status = 'found' WHERE id = ? AND status = 'lost'");
        if ($stmt->execute([$id])) {
            $item_stmt = $pdo->prepare("SELECT item_name FROM items WHERE id = ?");
            $item_stmt->execute([$id]);
            $item = $item_stmt->fetch();
            $notification_message = "Item marked as found: '{$item['item_name']}' by admin.";
            $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)")
                ->execute(['admin@look.com', $notification_message]);
            $success = "Item marked as found successfully!";
        } else {
            $error = "Failed to mark item as found. Please try again.";
        }
    } elseif ($action == 'claim_item') {
        $id = $_POST['id'];
        // IMPORTANT: Do NOT clear finder information when claiming
        $stmt = $pdo->prepare("UPDATE items SET status = 'claimed' WHERE id = ? AND status = 'found'");
        if ($stmt->execute([$id])) {
            $item_stmt = $pdo->prepare("SELECT item_name FROM items WHERE id = ?");
            $item_stmt->execute([$id]);
            $item = $item_stmt->fetch();
            $notification_message = "Item claimed: '{$item['item_name']}' by admin.";
            $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)")
                ->execute(['admin@look.com', $notification_message]);
            $success = "Item claimed successfully!";
        } else {
            $error = "Failed to claim item. Please try again.";
        }
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success = "Item deleted successfully!";
        } else {
            $error = "Failed to delete item. Please try again.";
        }
    }
}

// Get filter parameter
$status_filter = $_GET['status'] ?? 'all';

// Pagination settings
$items_per_page = 10;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Get items based on filter with pagination
if ($status_filter == 'lost') {
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE status = 'lost'");
    $total_stmt->execute();
    $total_items = $total_stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT i.*, s.full_name as student_name, s.student_id_number as student_id
        FROM items i
        LEFT JOIN students s ON i.owner_student_id = s.id
        WHERE i.status = 'lost'
        ORDER BY i.date_reported DESC
        LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset . "
    ");
    $stmt->execute();
    $items = $stmt->fetchAll();
} elseif ($status_filter == 'found') {
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE status = 'found'");
    $total_stmt->execute();
    $total_items = $total_stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT i.*, s.full_name as student_name, s.student_id_number as student_id
        FROM items i
        LEFT JOIN students s ON i.owner_student_id = s.id
        WHERE i.status = 'found'
        ORDER BY i.date_reported DESC
        LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset . "
    ");
    $stmt->execute();
    $items = $stmt->fetchAll();
} elseif ($status_filter == 'claimed') {
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE status = 'claimed'");
    $total_stmt->execute();
    $total_items = $total_stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT i.*, s.full_name as student_name, s.student_id_number as student_id
        FROM items i
        LEFT JOIN students s ON i.owner_student_id = s.id
        WHERE i.status = 'claimed'
        ORDER BY i.date_reported DESC
        LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset . "
    ");
    $stmt->execute();
    $items = $stmt->fetchAll();
} else {
    $total_items = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT i.*, s.full_name as student_name, s.student_id_number as student_id
        FROM items i
        LEFT JOIN students s ON i.owner_student_id = s.id
        ORDER BY i.date_reported DESC
        LIMIT " . (int)$items_per_page . " OFFSET " . (int)$offset . "
    ");
    $items = $stmt->fetchAll();
}

// Calculate total pages
$total_pages = ceil($total_items / $items_per_page);

// Get counts for each status
$lost_count = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'lost'")->fetchColumn();
$found_count = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'found'")->fetchColumn();
$claimed_count = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'claimed'")->fetchColumn();
$all_count = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Items - LOOK</title>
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
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(5px);
}
.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease-out;
}
.modal-content {
    background: white;
    padding: 2rem;
    border-radius: 1rem;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    animation: slideIn 0.3s ease-out;
    position: relative;
}
.modal-header {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
}
.modal-icon {
    width: 3rem;
    height: 3rem;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 1rem;
}
.modal-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #6b7280;
    transition: color 0.2s;
}
.modal-close:hover {
    color: #374151;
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
    .modal-content {
        margin: 1rem;
        width: calc(100% - 2rem);
    }
}
.upload-zone {
    border:2px dashed rgba(59,130,246,.38);
    border-radius:.75rem; padding:1.3rem;
    text-align:center; cursor:pointer;
    background:rgba(59,130,246,.03);
    transition:all .25s;
}
.upload-zone:hover,.upload-zone.drag-over {
    border-color:rgba(59,130,246,.75);
    background:rgba(59,130,246,.08);
}
#previewWrap { display:none; }
#previewWrap.show { display:block; }
#imgPreview { max-height:220px; width:100%; object-fit:cover; border-radius:.65rem; }
.preview-card {
    position:relative; border-radius:.75rem; overflow:hidden;
    border:1px solid rgba(0,0,0,.12);
}
.preview-card .change-overlay {
    position:absolute; inset:0; background:rgba(0,0,0,.55);
    display:flex; align-items:center; justify-content:center;
    opacity:0; transition:opacity .2s; cursor:pointer;
}
.preview-card:hover .change-overlay { opacity:1; }
</style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">

<button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-lg shadow-lg">
    <i class="fas fa-bars text-lg"></i>
</button>

<div class="flex h-screen overflow-hidden">

<!-- Validation Modal -->
<div id="validationModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeValidationModal()">&times;</button>
        <div class="modal-header">
            <div id="modalIcon" class="modal-icon">
                <i id="modalIconElement" class="text-white text-xl"></i>
            </div>
            <div>
                <h3 id="modalTitle" class="text-xl font-bold text-gray-800"></h3>
                <p id="modalMessage" class="text-gray-600 mt-1"></p>
            </div>
        </div>
        <div class="flex justify-end">
            <button onclick="closeValidationModal()" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded-lg transition">
                Close
            </button>
        </div>
    </div>
</div>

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
        <a href="manage_items.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white">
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
<div class="main-content flex-1 flex flex-col overflow-y-auto">
    <header class="bg-white shadow-lg border-b border-gray-200">
        <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
            <div class="mb-4 md:mb-0">
                <h2 class="text-3xl font-bold text-gray-800">Manage Items</h2>
                <p class="text-sm text-gray-600 mt-1">Track and manage lost and found items</p>
            </div>
            <div class="flex items-center space-x-4">
                <div class="relative">
                    <button onclick="toggleNotificationDropdown()" class="relative p-3 text-gray-600 hover:text-gray-800 hover:bg-gray-100 rounded-lg transition">
                        <i class="fas fa-bell text-lg"></i>
                        <?php if ($unread_count > 0): ?>
                        <span class="absolute top-2 right-2 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span>
                        <?php else: ?>
                        <span class="absolute top-2 right-2 w-2 h-2 bg-gray-400 rounded-full"></span>
                        <?php endif; ?>
                    </button>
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

    <main class="flex-1 p-4 md:p-8 bg-gray-50">
        <?php if (isset($error)): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            showValidationModal('error', 'Validation Error', '<?php echo htmlspecialchars($error); ?>');
        });
        </script>
        <?php endif; ?>
        <?php if (isset($success)): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            showValidationModal('success', 'Operation Successful', '<?php echo htmlspecialchars($success); ?>');
        });
        </script>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
            <div class="flex flex-col md:flex-row md:items-center justify-between">
                <div class="flex items-center mb-4 md:mb-0">
                    <div class="bg-blue-600 rounded-xl p-3 mr-4">
                        <i class="fas fa-box-open text-white text-xl"></i>
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800">Items Management</h3>
                        <p class="text-sm text-gray-600">Add, edit, and track lost and found items</p>
                    </div>
                </div>
                <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition">
                    <i class="fas fa-plus mr-2"></i>Add New Item
                </button>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg p-6 mb-6 border border-gray-100 fade-in">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="mb-4 md:mb-0">
                    <h3 class="text-lg font-semibold text-gray-800">Filter Items</h3>
                    <p class="text-sm text-gray-600">View items by status</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="manage_items.php?status=all" class="filter-btn px-4 py-2 rounded-lg font-medium transition <?php echo $status_filter == 'all' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                        <i class="fas fa-list mr-2"></i>All (<?php echo $all_count; ?>)
                    </a>
                    <a href="manage_items.php?status=lost" class="filter-btn px-4 py-2 rounded-lg font-medium transition <?php echo $status_filter == 'lost' ? 'bg-yellow-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Lost (<?php echo $lost_count; ?>)
                    </a>
                    <a href="manage_items.php?status=found" class="filter-btn px-4 py-2 rounded-lg font-medium transition <?php echo $status_filter == 'found' ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                        <i class="fas fa-check-circle mr-2"></i>Found (<?php echo $found_count; ?>)
                    </a>
                    <a href="manage_items.php?status=claimed" class="filter-btn px-4 py-2 rounded-lg font-medium transition <?php echo $status_filter == 'claimed' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?>">
                        <i class="fas fa-handshake mr-2"></i>Claimed (<?php echo $claimed_count; ?>)
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 fade-in">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Item</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Category</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Location</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Owner/Finder</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        <?php foreach ($items as $item): ?>
                        <tr class="table-row-hover">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div>
                                    <div class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($item['description'] ?? ''); ?></div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                    <?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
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
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php echo htmlspecialchars($item['location_found'] ?? 'N/A'); ?>
                            </td>
                            <!-- ══ FIXED: Owner/Finder Column ══ -->
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php if ($item['status'] == 'found' || $item['status'] == 'claimed'): ?>
                                <!-- Show BOTH finder AND owner information for found/claimed items -->
                                <div class="space-y-2">
                                    <!-- Finder Information -->
                                    <div class="bg-green-50 p-2 rounded-lg border border-green-200">
                                        <div class="flex items-center gap-2 mb-1">
                                            <i class="fas fa-user-check text-green-600 text-xs"></i>
                                            <span class="font-semibold text-green-700 text-xs">FINDER</span>
                                        </div>
                                        <div class="text-xs text-gray-700 space-y-0.5">
                                            <div class="font-medium"><?php echo htmlspecialchars($item['finder_name'] ?? 'N/A'); ?></div>
                                            <?php if (!empty($item['finder_contact'])): ?>
                                            <div class="flex items-center gap-1">
                                                <i class="fas fa-phone text-green-500 text-xs"></i>
                                                <span><?php echo htmlspecialchars($item['finder_contact']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($item['finder_email'])): ?>
                                            <div class="flex items-center gap-1">
                                                <i class="fas fa-envelope text-green-500 text-xs"></i>
                                                <span><?php echo htmlspecialchars($item['finder_email']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Owner Information (if available) -->
                                    <?php if (!empty($item['owner_name']) || !empty($item['student_name']) || !empty($item['owner_contact']) || !empty($item['owner_email'])): ?>
                                    <div class="bg-blue-50 p-2 rounded-lg border border-blue-200">
                                        <div class="flex items-center gap-2 mb-1">
                                            <i class="fas fa-user text-blue-600 text-xs"></i>
                                            <span class="font-semibold text-blue-700 text-xs">OWNER</span>
                                        </div>
                                        <div class="text-xs text-gray-700 space-y-0.5">
                                            <div class="font-medium">
                                                <?php
                                                $owner_name = !empty($item['owner_name']) ? htmlspecialchars($item['owner_name']) :
                                                (!empty($item['student_name']) ? htmlspecialchars($item['student_name']) : 'N/A');
                                                echo $owner_name;
                                                ?>
                                            </div>
                                            <?php if (!empty($item['owner_contact'])): ?>
                                            <div class="flex items-center gap-1">
                                                <i class="fas fa-phone text-blue-500 text-xs"></i>
                                                <span><?php echo htmlspecialchars($item['owner_contact']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                            <?php if (!empty($item['owner_email'])): ?>
                                            <div class="flex items-center gap-1">
                                                <i class="fas fa-envelope text-blue-500 text-xs"></i>
                                                <span><?php echo htmlspecialchars($item['owner_email']); ?></span>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                <!-- Show owner information for lost items -->
                                <div class="bg-blue-50 p-2 rounded-lg border border-blue-200">
                                    <div class="flex items-center gap-2 mb-1">
                                        <i class="fas fa-user text-blue-600 text-xs"></i>
                                        <span class="font-semibold text-blue-700 text-xs">OWNER</span>
                                    </div>
                                    <div class="text-xs text-gray-700 space-y-0.5">
                                        <div class="font-medium">
                                            <?php
                                            $owner_name = !empty($item['owner_name']) ? htmlspecialchars($item['owner_name']) :
                                            (!empty($item['student_name']) ? htmlspecialchars($item['student_name']) : 'N/A');
                                            echo $owner_name;
                                            ?>
                                        </div>
                                        <?php if (!empty($item['owner_contact'])): ?>
                                        <div class="flex items-center gap-1">
                                            <i class="fas fa-phone text-blue-500 text-xs"></i>
                                            <span><?php echo htmlspecialchars($item['owner_contact']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                        <?php if (!empty($item['owner_email'])): ?>
                                        <div class="flex items-center gap-1">
                                            <i class="fas fa-envelope text-blue-500 text-xs"></i>
                                            <span><?php echo htmlspecialchars($item['owner_email']); ?></span>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </td>
                            <!-- ══ END FIXED Column ══ -->
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                <?php echo date('M j, Y', strtotime($item['date_reported'])); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <?php if ($item['status'] == 'lost'): ?>
                                <button onclick="markAsFound(<?php echo $item['id']; ?>)" class="text-green-600 hover:text-green-800 mr-3 p-2 hover:bg-green-50 rounded-lg transition" title="Mark as Found">
                                    <i class="fas fa-check-circle"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($item['status'] == 'found'): ?>
                                <button onclick="claimItem(<?php echo $item['id']; ?>)" class="text-blue-600 hover:text-blue-800 mr-3 p-2 hover:bg-blue-50 rounded-lg transition" title="Claim Item">
                                    <i class="fas fa-handshake"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($item['status'] !== 'claimed'): ?>
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode([
                                    'id' => $item['id'],
                                    'item_name' => $item['item_name'] ?? '',
                                    'category' => $item['category'] ?? '',
                                    'description' => $item['description'] ?? '',
                                    'status' => $item['status'] ?? '',
                                    'location_found' => $item['location_found'] ?? '',
                                    'owner_name' => $item['owner_name'] ?? '',
                                    'owner_contact' => $item['owner_contact'] ?? '',
                                    'owner_email' => $item['owner_email'] ?? '',
                                    'student_name' => $item['student_name'] ?? '',
                                    'student_id' => $item['student_id'] ?? '',
                                    'finder_name' => $item['finder_name'] ?? '',
                                    'finder_contact' => $item['finder_contact'] ?? '',
                                    'finder_email' => $item['finder_email'] ?? ''
                                ])); ?>)" class="text-blue-600 hover:text-blue-800 mr-3 p-2 hover:bg-blue-50 rounded-lg transition" title="Edit Item">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php endif; ?>
                                <button onclick="confirmDelete(<?php echo $item['id']; ?>)" class="text-red-600 hover:text-red-800 p-2 hover:bg-red-50 rounded-lg transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 px-6">
                <div class="text-sm text-gray-600">
                    Showing <?php echo ($page - 1) * $items_per_page + 1; ?> to
                    <?php echo min($page * $items_per_page, $total_items); ?>
                    of <?php echo $total_items; ?> items
                </div>
                <div class="flex items-center space-x-2">
                    <?php if ($page > 1): ?>
                    <a href="?status=<?php echo urlencode($status_filter); ?>&page=<?php echo $page - 1; ?>"
                    class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    for ($i = $start_page; $i <= $end_page; $i++):
                    ?>
                    <a href="?status=<?php echo urlencode($status_filter); ?>&page=<?php echo $i; ?>"
                    class="px-3 py-2 text-sm rounded-lg transition <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                    <?php endfor; ?>
                    <?php if ($page < $total_pages): ?>
                    <a href="?status=<?php echo urlencode($status_filter); ?>&page=<?php echo $page + 1; ?>"
                    class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Add Item Modal -->
<div id="addModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50 flex items-center justify-center">
    <div class="relative p-0 border w-full max-w-lg shadow-2xl rounded-2xl bg-white">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <div class="flex items-center">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg p-2 mr-3 shadow-lg">
                    <i class="fas fa-plus text-white text-lg"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Add New Item</h3>
                    <p class="text-xs text-gray-600">Enter item details below</p>
                </div>
            </div>
            <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600 transition p-1 hover:bg-gray-100 rounded-lg">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-4">
            <form method="POST" class="space-y-4" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-box mr-1 text-blue-500"></i>Item Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="item_name" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                        placeholder="e.g., iPhone 13, Wallet">
                    </div>
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-tag mr-1 text-blue-500"></i>Category
                        </label>
                        <select name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm">
                            <option value="">Select category…</option>
                            <option value="Electronics">Electronics</option>
                            <option value="Books">Books</option>
                            <option value="Clothing">Clothing</option>
                            <option value="ID Cards">ID Cards</option>
                            <option value="Accessories">Accessories</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 text-xs font-semibold mb-1">
                        <i class="fas fa-align-left mr-1 text-blue-500"></i>Description <span class="text-red-500">*</span>
                    </label>
                    <textarea name="description" required rows="3"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition resize-none text-sm"
                    placeholder="Color, brand, size, distinguishing features…"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-info-circle mr-1 text-blue-500"></i>Status
                        </label>
                        <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm">
                            <option value="lost">Lost</option>
                            <option value="found">Found</option>
                            <option value="claimed">Claimed</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-map-marker-alt mr-1 text-blue-500"></i>Location
                        </label>
                        <input type="text" name="location_found"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                        placeholder="e.g., Library, Cafeteria">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-user mr-1 text-blue-500"></i>Owner Name
                        </label>
                        <input type="text" name="owner_name"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                        placeholder="Owner's full name">
                    </div>
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-phone mr-1 text-blue-500"></i>Contact
                        </label>
                        <input type="text" name="owner_contact"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                        placeholder="+1 234 567 890">
                    </div>
                </div>
                <div>
                    <label class="block text-gray-700 text-xs font-semibold mb-1">
                        <i class="fas fa-envelope mr-1 text-blue-500"></i>Email Address
                    </label>
                    <input type="email" name="owner_email"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                    placeholder="owner@email.com">
                </div>
                <div>
                    <label class="block text-gray-700 text-xs font-semibold mb-1">
                        <i class="fas fa-camera mr-1 text-blue-500"></i>Item Photo
                        <span class="text-gray-500 font-normal ml-1 text-xs">(Optional)</span>
                    </label>
                    <div class="upload-zone" id="uploadZone"
                    onclick="document.getElementById('fileInput').click()"
                    ondragover="event.preventDefault();this.classList.add('drag-over')"
                    ondragleave="this.classList.remove('drag-over')"
                    ondrop="handleDrop(event)">
                        <i class="fas fa-cloud-upload-alt text-blue-400 text-lg mb-1 block pointer-events-none"></i>
                        <p class="text-gray-600 text-xs pointer-events-none">Click to upload or drag & drop</p>
                        <p class="text-gray-500 text-xs pointer-events-none">PNG · JPG · WEBP — max 5 MB</p>
                        <input type="file" name="item_image" id="fileInput" accept="image/*"
                        class="hidden" onchange="previewImage(this)">
                    </div>
                    <div id="previewWrap" class="mt-2">
                        <div class="preview-card" onclick="document.getElementById('fileInput').click()">
                            <img id="imgPreview" src="" alt="Preview" class="w-full h-32 object-cover rounded-lg">
                            <div class="change-overlay">
                                <span class="text-white text-xs font-semibold">
                                    <i class="fas fa-camera mr-1"></i>Change Photo
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 pt-3 border-t border-gray-200">
                    <button type="button" onclick="closeAddModal()"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-4 rounded-lg transition text-sm">
                        <i class="fas fa-times mr-1"></i>Cancel
                    </button>
                    <button type="submit"
                    class="bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition shadow-lg text-sm">
                        <i class="fas fa-plus mr-1"></i>Add Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Item Modal -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-0 border w-full max-w-lg shadow-2xl rounded-2xl bg-white">
        <div class="flex items-center justify-between p-4 border-b border-gray-200">
            <div class="flex items-center">
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg p-2 mr-3 shadow-lg">
                    <i class="fas fa-edit text-white text-lg"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-800">Edit Item</h3>
                    <p class="text-xs text-gray-600" id="editModalSubtitle">Update item details below</p>
                </div>
            </div>
            <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 transition p-1 hover:bg-gray-100 rounded-lg">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="p-4">
            <form method="POST" class="space-y-4" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="editId" name="id">
                
                <div id="lostItemFields" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-box mr-1 text-green-500"></i>Item Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="editItemName" name="item_name" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="e.g., iPhone 13, Wallet">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-tag mr-1 text-green-500"></i>Category
                            </label>
                            <select id="editCategory" name="category" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm">
                                <option value="Electronics">Electronics</option>
                                <option value="Books">Books</option>
                                <option value="Clothing">Clothing</option>
                                <option value="ID Cards">ID Cards</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-700 text-xs font-semibold mb-1">
                            <i class="fas fa-align-left mr-1 text-green-500"></i>Description <span class="text-red-500">*</span>
                        </label>
                        <textarea id="editDescription" name="description" required rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition resize-none text-sm"
                        placeholder="Color, brand, size, distinguishing features…"></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-info-circle mr-1 text-green-500"></i>Status
                            </label>
                            <select id="editStatus" name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm">
                                <option value="lost">Lost</option>
                                <option value="found">Found</option>
                                <option value="claimed">Claimed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-map-marker-alt mr-1 text-green-500"></i>Location
                            </label>
                            <input type="text" id="editLocation" name="location_found"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="e.g., Library, Cafeteria">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-user mr-1 text-green-500"></i>Owner Name
                            </label>
                            <input type="text" id="editOwnerName" name="owner_name"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="Owner's full name">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-id-card mr-1 text-green-500"></i>Student ID
                            </label>
                            <input type="text" id="editLostStudentId" name="lost_student_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="Student ID number">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-phone mr-1 text-green-500"></i>Contact
                            </label>
                            <input type="text" id="editOwnerContact" name="owner_contact"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="+1 234 567 890">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-xs font-semibold mb-1">
                                <i class="fas fa-envelope mr-1 text-green-500"></i>Email Address
                            </label>
                            <input type="email" id="editOwnerEmail" name="owner_email"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                            placeholder="owner@email.com">
                        </div>
                    </div>
                </div>

                <div id="foundItemFields" class="space-y-4 hidden">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-gray-800 mb-3">Item Information</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Name:</span>
                                <span class="text-sm text-gray-800" id="viewItemName"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Category:</span>
                                <span class="text-sm text-gray-800" id="viewCategory"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Description:</span>
                                <span class="text-sm text-gray-800" id="viewDescription"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-600">Location Found:</span>
                                <span class="text-sm text-gray-800" id="viewLocation"></span>
                            </div>
                        </div>
                    </div>
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-blue-800 mb-3">Student Information</h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-blue-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-user mr-1"></i>Student Name
                                </label>
                                <input type="text" id="editStudentName" name="student_name"
                                class="w-full px-3 py-2 border border-blue-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                                placeholder="Student's full name">
                            </div>
                            <div>
                                <label class="block text-blue-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-id-card mr-1"></i>Student ID
                                </label>
                                <input type="text" id="editStudentId" name="student_id"
                                class="w-full px-3 py-2 border border-blue-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                                placeholder="Student ID number">
                            </div>
                            <div>
                                <label class="block text-blue-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-phone mr-1"></i>Contact Number
                                </label>
                                <input type="text" id="editStudentContact" name="student_contact"
                                class="w-full px-3 py-2 border border-blue-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition text-sm"
                                placeholder="Contact number">
                            </div>
                        </div>
                    </div>
                    <div class="bg-green-50 p-4 rounded-lg">
                        <h4 class="font-semibold text-green-800 mb-3">Finder Information</h4>
                        <div class="space-y-3">
                            <div>
                                <label class="block text-green-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-user-check mr-1"></i>Finder Name
                                </label>
                                <input type="text" id="editFinderName" name="finder_name"
                                class="w-full px-3 py-2 border border-green-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                                placeholder="Person who found the item">
                            </div>
                            <div>
                                <label class="block text-green-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-envelope mr-1"></i>Finder Email
                                </label>
                                <input type="email" id="editFinderEmail" name="finder_email"
                                class="w-full px-3 py-2 border border-green-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                                placeholder="Finder's email address">
                            </div>
                            <div>
                                <label class="block text-green-700 text-xs font-semibold mb-1">
                                    <i class="fas fa-phone mr-1"></i>Finder Contact
                                </label>
                                <input type="text" id="editFinderContact" name="finder_contact"
                                class="w-full px-3 py-2 border border-green-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent transition text-sm"
                                placeholder="Finder's contact number">
                            </div>
                        </div>
                    </div>
                </div>

                <div id="photoUploadSection">
                    <label class="block text-gray-700 text-xs font-semibold mb-1">
                        <i class="fas fa-camera mr-1 text-green-500"></i>Item Photo
                        <span class="text-gray-500 font-normal ml-1 text-xs">(Optional)</span>
                    </label>
                    <div class="upload-zone" id="editUploadZone"
                    onclick="document.getElementById('editFileInput').click()"
                    ondragover="event.preventDefault();this.classList.add('drag-over')"
                    ondragleave="this.classList.remove('drag-over')"
                    ondrop="handleDropEdit(event)">
                        <i class="fas fa-cloud-upload-alt text-green-400 text-lg mb-1 block pointer-events-none"></i>
                        <p class="text-xs text-gray-600 pointer-events-none">Click or drag image here</p>
                        <input type="file" id="editFileInput" name="item_image" accept="image/*" class="hidden" onchange="previewEditImage(this)">
                    </div>
                    <div id="editPreviewWrap" class="mt-3 relative hidden">
                        <img id="editImgPreview" src="" alt="Preview" class="w-full h-32 object-cover rounded-lg">
                        <button type="button" onclick="removeEditImage()" class="absolute top-2 right-2 bg-red-500 text-white p-1 rounded-full hover:bg-red-600 transition">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>
                </div>

                <div class="flex justify-end space-x-2 pt-3 border-t border-gray-200">
                    <button type="button" onclick="closeEditModal()"
                    class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-4 rounded-lg transition text-sm">
                        <i class="fas fa-times mr-1"></i>Cancel
                    </button>
                    <button type="button" id="claimItemBtn" onclick="claimItemFromModal()"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-4 rounded-lg transition text-sm hidden">
                        <i class="fas fa-handshake mr-1"></i>Claim Item
                    </button>
                    <button type="submit"
                    class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2 px-4 rounded-lg transition text-sm">
                        <i class="fas fa-save mr-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Claim Confirmation Modal -->
<div id="claimModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50 flex items-center justify-center">
    <div class="relative mx-auto p-5 border w-96 shadow-xl rounded-2xl bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-blue-100 mb-4">
                <i class="fas fa-handshake text-blue-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Claim Item</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-600">Are you sure you want to claim this item? This will mark it as claimed.</p>
            </div>
            <form id="claimForm" method="POST" class="mt-4">
                <input type="hidden" name="action" value="claim_item">
                <input type="hidden" id="claimItemId" name="id">
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeClaimModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                        Claim Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-xl rounded-2xl bg-white">
        <div class="mt-3 text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800 mb-2">Delete Item</h3>
            <div class="mt-2 px-7 py-3">
                <p class="text-sm text-gray-600">Are you sure you want to delete this item? This action cannot be undone.</p>
            </div>
            <form method="POST" class="mt-4">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="deleteId" name="id">
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeDeleteModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-800 font-semibold py-3 px-6 rounded-lg transition">
                        Cancel
                    </button>
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white font-semibold py-3 px-6 rounded-lg transition">
                        Delete
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showValidationModal(type, title, message) {
    const modal = document.getElementById('validationModal');
    const modalIcon = document.getElementById('modalIcon');
    const modalIconElement = document.getElementById('modalIconElement');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    
    if (type === 'error') {
        modalIcon.className = 'modal-icon bg-red-500';
        modalIconElement.className = 'fas fa-exclamation-circle text-white text-xl';
    } else if (type === 'success') {
        modalIcon.className = 'modal-icon bg-green-500';
        modalIconElement.className = 'fas fa-check-circle text-white text-xl';
    }
    
    modalTitle.textContent = title;
    modalMessage.textContent = message;
    modal.classList.add('show');
}

function closeValidationModal() {
    const modal = document.getElementById('validationModal');
    modal.classList.remove('show');
}

document.addEventListener('click', function(event) {
    const modal = document.getElementById('validationModal');
    if (event.target === modal) {
        closeValidationModal();
    }
});

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeValidationModal();
    }
});

function openAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
}

function closeAddModal() {
    document.getElementById('addModal').classList.add('hidden');
}

function openEditModal(data) {
    document.getElementById('editId').value = data.id;
    document.getElementById('editItemName').value = data.item_name;
    document.getElementById('editCategory').value = data.category;
    document.getElementById('editDescription').value = data.description;
    document.getElementById('editStatus').value = data.status;
    document.getElementById('editLocation').value = data.location_found;
    document.getElementById('editOwnerName').value = data.owner_name;
    document.getElementById('editOwnerContact').value = data.owner_contact;
    document.getElementById('editOwnerEmail').value = data.owner_email;
    
    const studentName = data.student_name || data.owner_name || '';
    document.getElementById('editStudentName').value = studentName;
    document.getElementById('editStudentId').value = data.student_id || '';
    document.getElementById('editLostStudentId').value = data.student_id || '';
    document.getElementById('editStudentContact').value = data.owner_contact || '';
    
    document.getElementById('editFinderName').value = data.finder_name || '';
    document.getElementById('editFinderEmail').value = data.finder_email || '';
    document.getElementById('editFinderContact').value = data.finder_contact || '';
    
    document.getElementById('editPreviewWrap').classList.remove('show');
    document.getElementById('editImgPreview').src = '';
    
    if (data.status === 'found' || data.status === 'claimed') {
        document.getElementById('lostItemFields').classList.add('hidden');
        document.getElementById('foundItemFields').classList.remove('hidden');
        document.getElementById('photoUploadSection').classList.add('hidden');
        document.getElementById('editModalSubtitle').textContent = 'View and update student/finder information';
        document.getElementById('claimItemBtn').classList.remove('hidden');
        
        document.getElementById('viewItemName').textContent = data.item_name || 'N/A';
        document.getElementById('viewCategory').textContent = data.category || 'N/A';
        document.getElementById('viewDescription').textContent = data.description || 'N/A';
        document.getElementById('viewLocation').textContent = data.location_found || 'N/A';
    } else {
        document.getElementById('lostItemFields').classList.remove('hidden');
        document.getElementById('foundItemFields').classList.add('hidden');
        document.getElementById('photoUploadSection').classList.remove('hidden');
        document.getElementById('editModalSubtitle').textContent = 'Update item details below';
        document.getElementById('claimItemBtn').classList.add('hidden');
    }
    
    document.getElementById('editModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function confirmDelete(id) {
    document.getElementById('deleteId').value = id;
    document.getElementById('deleteModal').classList.remove('hidden');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.add('hidden');
}

function markAsFound(id) {
    if (confirm('Are you sure you want to mark this item as found?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="action" value="mark_found"><input type="hidden" name="id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

function claimItem(id) {
    document.getElementById('claimItemId').value = id;
    document.getElementById('claimModal').classList.remove('hidden');
}

function claimItemFromModal() {
    const itemId = document.getElementById('editId').value;
    document.getElementById('claimItemId').value = itemId;
    document.getElementById('claimModal').classList.remove('hidden');
}

function closeClaimModal() {
    document.getElementById('claimModal').classList.add('hidden');
}

function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('open');
}

function toggleNotificationDropdown() {
    const dropdown = document.getElementById('notificationDropdown');
    dropdown.classList.toggle('hidden');
}

function markNotificationAsRead(notificationId) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'notifications.php';
    form.innerHTML = `<input type="hidden" name="notification_id" value="${notificationId}">`;
    document.body.appendChild(form);
    form.submit();
}

document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('notificationDropdown');
    const bellButton = event.target.closest('button[onclick="toggleNotificationDropdown()"]');
    if (!dropdown.contains(event.target) && !bellButton) {
        dropdown.classList.add('hidden');
    }
});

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

document.querySelector('.mobile-menu-btn').addEventListener('click', function() {
    toggleSidebar();
});

window.onclick = function(event) {
    if (event.target.classList.contains('bg-opacity-50')) {
        closeAddModal();
        closeEditModal();
        closeDeleteModal();
        closeClaimModal();
    }
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imgPreview').src = e.target.result;
            document.getElementById('previewWrap').classList.add('show');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function handleDrop(event) {
    event.preventDefault();
    event.target.classList.remove('drag-over');
    const files = event.dataTransfer.files;
    if (files.length > 0 && files[0].type.startsWith('image/')) {
        const fileInput = document.getElementById('fileInput');
        fileInput.files = files;
        previewImage(fileInput);
    }
}

function previewEditImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('editImgPreview').src = e.target.result;
            document.getElementById('editPreviewWrap').classList.add('show');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function handleDropEdit(event) {
    event.preventDefault();
    event.target.classList.remove('drag-over');
    const files = event.dataTransfer.files;
    if (files.length > 0 && files[0].type.startsWith('image/')) {
        const fileInput = document.getElementById('editFileInput');
        fileInput.files = files;
        previewEditImage(fileInput);
    }
}

function removeEditImage() {
    document.getElementById('editPreviewWrap').classList.remove('show');
    document.getElementById('editImgPreview').src = '';
    document.getElementById('editFileInput').value = '';
}
</script>
</body>
</html>