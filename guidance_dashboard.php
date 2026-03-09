<?php
require 'auth_helper.php';
requireRole('guidance');

// Get statistics
try {
    $total_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $total_items = $pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
    $lost_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'lost'")->fetchColumn();
    $found_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'found'")->fetchColumn();
    $claimed_items = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'claimed'")->fetchColumn();
    
    // Recent items
    $recent_items = $pdo->query("
        SELECT i.*, s.full_name as owner_name 
        FROM items i 
        LEFT JOIN students s ON i.owner_student_id = s.id 
        ORDER BY i.date_reported DESC 
        LIMIT 10
    ")->fetchAll();
    
    // Unread notifications
    $notifications = $pdo->query("
        SELECT * FROM notifications 
        WHERE user_target = '{$_SESSION['email']}' OR user_target = 'guidance'
        ORDER BY created_at DESC 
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
    <title>Guidance Dashboard - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-green-600 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-search text-2xl"></i>
                    <h1 class="text-xl font-bold">LOOK Guidance Dashboard</h1>
                </div>
                <div class="flex items-center space-x-6">
                    <span class="text-sm">
                        <i class="fas fa-user-tie mr-2"></i>
                        <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                    </span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 px-4 py-2 rounded-lg text-sm transition">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-6 py-8">
        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Total Students</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_students; ?></p>
                    </div>
                    <i class="fas fa-graduation-cap text-3xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Found Items</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $found_items; ?></p>
                    </div>
                    <i class="fas fa-check-circle text-3xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Lost Items</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $lost_items; ?></p>
                    </div>
                    <i class="fas fa-question-circle text-3xl text-yellow-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-purple-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Claimed Items</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $claimed_items; ?></p>
                    </div>
                    <i class="fas fa-hand-holding text-3xl text-purple-500"></i>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-bolt mr-2"></i>Quick Actions
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="guidance_register.php" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-user-plus text-2xl text-blue-600 mb-2"></i>
                    <p class="text-sm font-medium">Register Student</p>
                </a>
                <a href="add_item.php" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-plus-circle text-2xl text-green-600 mb-2"></i>
                    <p class="text-sm font-medium">Add Item</p>
                </a>
                <a href="scan.php" class="bg-purple-50 hover:bg-purple-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-qrcode text-2xl text-purple-600 mb-2"></i>
                    <p class="text-sm font-medium">Scan QR</p>
                </a>
                <a href="manage_items.php" class="bg-yellow-50 hover:bg-yellow-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-box-open text-2xl text-yellow-600 mb-2"></i>
                    <p class="text-sm font-medium">Manage Items</p>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Recent Items -->
            <div class="lg:col-span-2 bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-clock mr-2"></i>Recent Items
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b">
                                <th class="text-left py-2">Item</th>
                                <th class="text-left py-2">Category</th>
                                <th class="text-left py-2">Status</th>
                                <th class="text-left py-2">Date</th>
                                <th class="text-left py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_items as $item): ?>
                            <tr class="border-b hover:bg-gray-50">
                                <td class="py-2">
                                    <div class="font-medium"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($item['description'] ?? ''); ?></div>
                                </td>
                                <td class="py-2">
                                    <span class="text-xs"><?php echo htmlspecialchars($item['category'] ?? 'N/A'); ?></span>
                                </td>
                                <td class="py-2">
                                    <span class="px-2 py-1 text-xs rounded-full 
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
                                <td class="py-2 text-xs text-gray-500">
                                    <?php echo date('M j, Y', strtotime($item['date_reported'])); ?>
                                </td>
                                <td class="py-2">
                                    <div class="flex space-x-2">
                                        <?php if ($item['status'] === 'lost'): ?>
                                            <a href="mark_found.php?id=<?php echo $item['id']; ?>" class="text-green-600 hover:text-green-800">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($item['status'] === 'found'): ?>
                                            <a href="mark_claimed.php?id=<?php echo $item['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                                <i class="fas fa-hand-holding"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="edit_item.php?id=<?php echo $item['id']; ?>" class="text-gray-600 hover:text-gray-800">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Notifications -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-bell mr-2"></i>Notifications
                </h2>
                <?php if ($notifications): ?>
                    <div class="space-y-3">
                        <?php foreach ($notifications as $notification): ?>
                            <div class="p-3 bg-gray-50 rounded-lg <?php echo $notification['is_read'] ? '' : 'border-l-4 border-blue-500'; ?>">
                                <div class="text-sm <?php echo $notification['is_read'] ? 'text-gray-600' : 'text-gray-800 font-medium'; ?>">
                                    <?php echo htmlspecialchars($notification['message']); ?>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    <?php echo date('M j, Y H:i', strtotime($notification['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">No notifications</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
