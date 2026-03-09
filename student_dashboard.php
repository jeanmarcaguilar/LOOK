<?php
require 'auth_helper.php';
requireRole('student');

// Get student information
try {
    $student_info = $pdo->prepare("
        SELECT s.* FROM students s
        JOIN users u ON u.student_id = s.id
        WHERE u.id = ?
    ");
    $student_info->execute([$_SESSION['user_id']]);
    $student = $student_info->fetch();
    
    // Get student's items
    $my_items = $pdo->prepare("
        SELECT * FROM items 
        WHERE owner_student_id = ?
        ORDER BY date_reported DESC
    ");
    $my_items->execute([$student['id']]);
    $items = $my_items->fetchAll();
    
    // Get all lost items (for browsing)
    $lost_items = $pdo->query("
        SELECT i.*, s.full_name as owner_name 
        FROM items i 
        LEFT JOIN students s ON i.owner_student_id = s.id 
        WHERE i.status = 'lost'
        ORDER BY i.date_reported DESC 
        LIMIT 10
    ")->fetchAll();
    
    // Get notifications
    $notifications = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_target = ? OR user_target = 'all'
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    $notifications->execute([$_SESSION['email']]);
    
} catch (PDOException $e) {
    $error = "Error loading dashboard data";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-indigo-600 text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <i class="fas fa-search text-2xl"></i>
                    <h1 class="text-xl font-bold">LOOK Student Dashboard</h1>
                </div>
                <div class="flex items-center space-x-6">
                    <span class="text-sm">
                        <i class="fas fa-user-graduate mr-2"></i>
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
        <!-- Student Info Card -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <div class="flex items-center space-x-4">
                <div class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-graduate text-2xl text-indigo-600"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($student['full_name']); ?></h2>
                    <p class="text-gray-600">ID: <?php echo htmlspecialchars($student['student_id_number']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($student['course_year']); ?></p>
                    <p class="text-gray-600"><?php echo htmlspecialchars($student['contact_email']); ?></p>
                </div>
                <div class="ml-auto">
                    <div class="bg-green-100 text-green-800 px-4 py-2 rounded-lg">
                        <i class="fas fa-qrcode mr-2"></i>
                        <a href="show_qr.php?id=<?php echo $student['id']; ?>" class="font-medium">View My QR Code</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-blue-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">My Items</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo count($items); ?></p>
                    </div>
                    <i class="fas fa-box text-3xl text-blue-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-green-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Items Found</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo count(array_filter($items, fn($item) => $item['status'] == 'found')); ?>
                        </p>
                    </div>
                    <i class="fas fa-check-circle text-3xl text-green-500"></i>
                </div>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-500 text-sm">Items Lost</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?php echo count(array_filter($items, fn($item) => $item['status'] == 'lost')); ?>
                        </p>
                    </div>
                    <i class="fas fa-exclamation-triangle text-3xl text-yellow-500"></i>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-8">
            <h2 class="text-xl font-bold text-gray-800 mb-4">
                <i class="fas fa-bolt mr-2"></i>Quick Actions
            </h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="report_lost.php" class="bg-red-50 hover:bg-red-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-exclamation-circle text-2xl text-red-600 mb-2"></i>
                    <p class="text-sm font-medium">Report Lost Item</p>
                </a>
                <a href="browse_items.php" class="bg-blue-50 hover:bg-blue-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-search text-2xl text-blue-600 mb-2"></i>
                    <p class="text-sm font-medium">Browse Items</p>
                </a>
                <a href="my_items.php" class="bg-green-50 hover:bg-green-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-list text-2xl text-green-600 mb-2"></i>
                    <p class="text-sm font-medium">My Items</p>
                </a>
                <a href="notifications.php" class="bg-purple-50 hover:bg-purple-100 p-4 rounded-lg text-center transition">
                    <i class="fas fa-bell text-2xl text-purple-600 mb-2"></i>
                    <p class="text-sm font-medium">Notifications</p>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- My Items -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-box mr-2"></i>My Items
                </h2>
                <?php if ($items): ?>
                    <div class="space-y-3">
                        <?php foreach ($items as $item): ?>
                            <div class="border rounded-lg p-4 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($item['description'] ?? ''); ?></p>
                                        <p class="text-xs text-gray-500 mt-1">
                                            Reported: <?php echo date('M j, Y', strtotime($item['date_reported'])); ?>
                                        </p>
                                    </div>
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
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-8">No items reported yet</p>
                <?php endif; ?>
            </div>

            <!-- Recent Lost Items -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">
                    <i class="fas fa-search mr-2"></i>Recent Lost Items
                </h2>
                <?php if ($lost_items): ?>
                    <div class="space-y-3">
                        <?php foreach ($lost_items as $item): ?>
                            <div class="border rounded-lg p-4 hover:bg-gray-50">
                                <h3 class="font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($item['description'] ?? ''); ?></p>
                                <div class="flex justify-between items-center mt-2">
                                    <span class="text-xs text-gray-500">
                                        <?php echo date('M j, Y', strtotime($item['date_reported'])); ?>
                                    </span>
                                    <a href="item_details.php?id=<?php echo $item['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-8">No lost items reported</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
