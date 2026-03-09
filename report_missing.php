
<?php
session_start();
require 'db_connect.php';
require 'otp_helper_gmail.php';

$success = '';
$error   = '';

/**
 * Send missing item confirmation email
 */
function sendMissingItemEmail($email, $owner_name, $item_name, $description, $location, $category, $date_lost) {
    // Try to send using PHPMailer if available
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        try {
            // Load PHPMailer classes
            require_once __DIR__ . '/vendor/autoload.php';
            
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                
                // Server settings
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'jeanmarcaguilar829@gmail.com';
                $mail->Password   = 'rlzgyxbnmwunjznf';
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                
                // Recipients
                $mail->setFrom('jeanmarcaguilar829@gmail.com', 'LOOK System');
                $mail->addAddress($email, $owner_name);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'LOOK System - Missing Item Report Confirmation';
                
                $mail->Body = "
                <html>
                <head>
                    <title>LOOK System - Missing Item Report Confirmation</title>
                </head>
                <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
                    <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                        <div style='background: linear-gradient(135deg, #f97316 0%, #dc2626 100%); color: white; padding: 30px; text-align: center;'>
                            <h1 style='margin: 0; font-size: 28px;'>LOOK System</h1>
                            <p style='margin: 10px 0 0 0; opacity: 0.9;'>Lost Object Observation Kit</p>
                        </div>
                        
                        <div style='padding: 40px 30px;'>
                            <h2 style='color: #333; margin-bottom: 20px;'>Missing Item Report Confirmation</h2>
                            <p style='color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 30px;'>
                                Hello {$owner_name},<br><br>
                                Thank you for reporting your missing item with the LOOK System. We have successfully registered your report and it will now be visible to finders.
                            </p>
                            
                            <div style='background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 30px 0;'>
                                <h3 style='color: #333; margin-top: 0; margin-bottom: 15px; font-size: 18px;'>Report Details:</h3>
                                <table style='width: 100%; border-collapse: collapse;'>
                                    <tr>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #555; width: 140px;'>Item Name:</td>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; color: #333;'>{$item_name}</td>
                                    </tr>";
                
                if ($category) {
                    $mail->Body .= "
                                    <tr>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #555;'>Category:</td>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; color: #333;'>{$category}</td>
                                    </tr>";
                }
                
                $mail->Body .= "
                                    <tr>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #555;'>Description:</td>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; color: #333;'>{$description}</td>
                                    </tr>";
                
                if ($location) {
                    $mail->Body .= "
                                    <tr>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #555;'>Last Seen Location:</td>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; color: #333;'>{$location}</td>
                                    </tr>";
                }
                
                if ($date_lost) {
                    $mail->Body .= "
                                    <tr>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; font-weight: bold; color: #555;'>Date Lost:</td>
                                        <td style='padding: 8px 0; border-bottom: 1px solid #dee2e6; color: #333;'>{$date_lost}</td>
                                    </tr>";
                }
                
                $mail->Body .= "
                                </table>
                            </div>
                            
                            <div style='background-color: #e7f5ff; border-left: 4px solid #339af0; padding: 15px; margin: 20px 0;'>
                                <p style='margin: 0; color: #1864ab; font-size: 14px;'>
                                    <strong>What happens next?</strong><br>
                                    Your item will appear on the <strong>Report Found Item</strong> page immediately. Anyone who finds something matching your description can contact you directly through the system.
                                </p>
                            </div>
                            
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='http://localhost/LOOK/report_found.php' style='background: linear-gradient(135deg, #f97316 0%, #dc2626 100%); color: white; padding: 12px 30px; text-decoration: none; border-radius: 25px; font-weight: bold; display: inline-block;'>
                                    View Found Items
                                </a>
                            </div>
                            
                            <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                                If you have any questions or need to update your report, please contact our support team.
                            </p>
                        </div>
                        
                        <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #dee2e6;'>
                            <p style='margin: 0; color: #666; font-size: 12px;'>
                                © 2024 LOOK System. All rights reserved.<br>
                                This is an automated message, please do not reply.
                            </p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                $mail->AltBody = "Hello {$owner_name},\n\nThank you for reporting your missing item with the LOOK System.\n\nItem Details:\nName: {$item_name}" . 
                    ($category ? "\nCategory: {$category}" : "") . 
                    "\nDescription: {$description}" . 
                    ($location ? "\nLast Seen Location: {$location}" : "") . 
                    ($date_lost ? "\nDate Lost: {$date_lost}" : "") . 
                    "\n\nYour item will appear on the Report Found Item page immediately. Anyone who finds something matching your description can contact you directly through the system.\n\nVisit http://localhost/LOOK/report_found.php to view found items.";
                
                $mail->send();
                return true;
            }
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $e->getMessage());
        }
    }
    
    // Fallback to built-in mail
    $to = $email;
    $subject = "LOOK System - Missing Item Report Confirmation";
    
    $message = "
    <html>
    <head>
        <title>LOOK System - Missing Item Report Confirmation</title>
    </head>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
            <div style='background: linear-gradient(135deg, #f97316 0%, #dc2626 100%); color: white; padding: 30px; text-align: center;'>
                <h1 style='margin: 0; font-size: 28px;'>LOOK System</h1>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Lost Object Observation Kit</p>
            </div>
            
            <div style='padding: 40px 30px;'>
                <h2 style='color: #333; margin-bottom: 20px;'>Missing Item Report Confirmation</h2>
                <p style='color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 30px;'>
                    Hello {$owner_name},<br><br>
                    Thank you for reporting your missing item with the LOOK System. We have successfully registered your report.
                </p>
                
                <div style='background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; margin: 30px 0;'>
                    <h3 style='color: #333; margin-top: 0; margin-bottom: 15px; font-size: 18px;'>Report Details:</h3>
                    <p style='margin: 5px 0;'><strong>Item Name:</strong> {$item_name}</p>" . 
                    ($category ? "<p style='margin: 5px 0;'><strong>Category:</strong> {$category}</p>" : "") . 
                    "<p style='margin: 5px 0;'><strong>Description:</strong> {$description}</p>" . 
                    ($location ? "<p style='margin: 5px 0;'><strong>Last Seen Location:</strong> {$location}</p>" : "") . 
                    ($date_lost ? "<p style='margin: 5px 0;'><strong>Date Lost:</strong> {$date_lost}</p>" : "") . "
                </div>
                
                <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                    Your item will appear on the Report Found Item page immediately.
                </p>
            </div>
            
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #dee2e6;'>
                <p style='margin: 0; color: #666; font-size: 12px;'>
                    © 2024 LOOK System. All rights reserved.<br>
                    This is an automated message, please do not reply.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Set headers for HTML email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: LOOK System <noreply@look.com>" . "\r\n";
    
    // Try to send email (suppress errors)
    @mail($to, $subject, $message, $headers);
    
    return true;
}

// ── Category image map (shared with report_found.php) ──
$cat_images = [
    'Electronics'  => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&q=80',
    'Wallet/Purse' => 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=600&q=80',
    'Keys'         => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80',
    'Jewelry'      => 'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?w=600&q=80',
    'Clothing'     => 'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?w=600&q=80',
    'Documents'    => 'https://images.unsplash.com/photo-1568667256549-094345857637?w=600&q=80',
    'Books'        => 'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=600&q=80',
    'Others'       => 'https://images.unsplash.com/photo-1586769852836-bc069f19e1b6?w=600&q=80',
];

// ── Handle POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name     = trim($_POST['item_name']     ?? '');
    $description   = trim($_POST['description']   ?? '');
    $location      = trim($_POST['location']      ?? '');
    $category      = trim($_POST['category']      ?? '');
    $owner_name    = trim($_POST['owner_name']    ?? '');
    $owner_contact = trim($_POST['owner_contact'] ?? '');
    $owner_email   = trim($_POST['owner_email']   ?? ''); // NEW FIELD
    $date_lost     = trim($_POST['date_lost']     ?? '');

    // Handle image upload
    $image_path = '';
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
        if (in_array($_FILES['item_image']['type'], $allowed)) {
            $ext         = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
            $file_name   = time() . '_' . uniqid() . '.' . $ext;
            $target_file = $upload_dir . $file_name;
            if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) {
                $image_path = $target_file;
            }
        }
    }

    // Updated validation to include email
    if (empty($item_name) || empty($description) || empty($owner_name) || empty($owner_contact) || empty($owner_email)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($owner_email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        try {
            // Get student ID from session if available
            $student_id = isset($_SESSION['student_id']) ? $_SESSION['student_id'] : null;
            
            // Insert into items table with owner information
            $stmt = $pdo->prepare("
                INSERT INTO items 
                (item_name, description, location_found, category, image_path, status, date_reported, owner_student_id, owner_name, owner_contact, owner_email) 
                VALUES (?, ?, ?, ?, ?, 'lost', NOW(), ?, ?, ?, ?)
            ");
            $stmt->execute([$item_name, $description, $location, $category, $image_path, $student_id, $owner_name, $owner_contact, $owner_email]);
            
            // Get the inserted item ID
            $item_id = $pdo->lastInsertId();
            
            // Create notification for admin
            $notification_message = "New missing item reported: '$item_name' by $owner_name. Location: $location. Category: $category.";
            $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)")
                ->execute(['admin@look.com', $notification_message]);
            
            // Send confirmation email to the user
            try {
                sendMissingItemEmail($owner_email, $owner_name, $item_name, $description, $location, $category, $date_lost);
            } catch (Exception $e) {
                error_log("Failed to send confirmation email: " . $e->getMessage());
                // Continue even if email fails - the item is still reported
            }
            
            $success = 'Your missing item has been reported successfully! A confirmation email has been sent to your registered email address. It will now appear on the "Report Found" page.';
        } catch (PDOException $e) {
            $error = 'Failed to report missing item. Please try again.';
            // For debugging: echo $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Missing Item – LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── Animations ── */
        @keyframes fadeIn   { from{opacity:0;transform:translateY(18px)} to{opacity:1;transform:translateY(0)} }
        @keyframes float    { 0%,100%{transform:translateY(0) rotate(0deg)} 50%{transform:translateY(-20px) rotate(180deg)} }
        @keyframes float-r  { 0%,100%{transform:translateY(0) rotate(0deg)} 50%{transform:translateY(20px) rotate(-180deg)} }
        @keyframes float-s  { 0%,100%{transform:translateY(0) translateX(0)} 33%{transform:translateY(-15px) translateX(10px)} 66%{transform:translateY(10px) translateX(-10px)} }
        @keyframes float-sr { 0%,100%{transform:translateY(0) translateX(0)} 33%{transform:translateY(15px) translateX(-10px)} 66%{transform:translateY(-10px) translateX(10px)} }
        @keyframes pulse-s  { 0%,100%{transform:scale(1);opacity:.1} 50%{transform:scale(1.1);opacity:.2} }
        @keyframes pulse-sr { 0%,100%{transform:scale(1);opacity:.1} 50%{transform:scale(.9);opacity:.15} }
        @keyframes rot-s    { from{transform:rotate(45deg)} to{transform:rotate(405deg)} }
        @keyframes rot-sr   { from{transform:rotate(45deg)} to{transform:rotate(-315deg)} }
        @keyframes ping-s   { 0%{transform:scale(1);opacity:.3} 75%,100%{transform:scale(1.5);opacity:0} }
        @keyframes rot-ring { from{transform:rotate(0)} to{transform:rotate(360deg)} }
        @keyframes ray-move { 0%{transform:translateX(-100%) translateY(-100%) rotate(45deg)} 100%{transform:translateX(100%) translateY(100%) rotate(45deg)} }
        @keyframes star-twinkle { 0%,100%{opacity:.3;transform:scale(1)} 50%{opacity:.8;transform:scale(1.2)} }
        @keyframes conn-pulse { 0%,100%{opacity:.1} 50%{opacity:.3} }
        @keyframes pulse-ring { 0%{transform:scale(.8);opacity:.3} 100%{transform:scale(1.5);opacity:0} }
        @keyframes particle-float { 0%{transform:translate(0,0) scale(1);opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{transform:translate(100px,-100px) scale(.5);opacity:0} }
        @keyframes modalIn  { from{opacity:0;transform:scale(.93) translateY(28px)} to{opacity:1;transform:scale(1) translateY(0)} }
        @keyframes overlayIn{ from{opacity:0} to{opacity:1} }

        .fade-in { animation:fadeIn .6s ease-out both; }
        .animate-float        { animation: float   8s ease-in-out infinite; }
        .animate-float-r      { animation: float-r 10s ease-in-out infinite; }
        .animate-float-s      { animation: float-s 12s ease-in-out infinite; }
        .animate-float-sr     { animation: float-sr 14s ease-in-out infinite; }
        .animate-pulse-s      { animation: pulse-s  4s ease-in-out infinite; }
        .animate-pulse-sr     { animation: pulse-sr 5s ease-in-out infinite; }
        .animate-rot-s        { animation: rot-s   20s linear infinite; }
        .animate-rot-sr       { animation: rot-sr  25s linear infinite reverse; }
        .animate-ping-s       { animation: ping-s   3s cubic-bezier(0,0,.2,1) infinite; }
        .animate-rot-ring     { animation: rot-ring 8s linear infinite; }
        .pulse-animation      { animation: pulse-s  2s infinite; }

        .bg-grid {
            background-image:
                linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
                linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
            background-size:50px 50px;
        }

        /* ── Geometric / deco ── */
        .hexagon-shape       { width:16px;height:16px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.1); }
        .hexagon-shape-small { width:12px;height:12px; clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%); background:rgba(255,255,255,.08); }
        .star { position:absolute;color:rgba(255,255,255,.6);font-size:8px;animation:star-twinkle 3s ease-in-out infinite; }
        .star-1{top:10%;left:15%;animation-delay:0s} .star-2{top:20%;right:25%;animation-delay:.5s}
        .star-3{top:60%;left:20%;animation-delay:1s} .star-4{top:80%;right:15%;animation-delay:1.5s}
        .star-5{top:40%;left:80%;animation-delay:2s} .star-6{top:30%;right:60%;animation-delay:2.5s}
        .star-7{top:70%;right:40%;animation-delay:.3s} .star-8{top:50%;left:50%;animation-delay:.8s}
        .connection-line { stroke:rgba(255,255,255,.1);stroke-width:1;stroke-dasharray:5,10;animation:conn-pulse 4s ease-in-out infinite; }
        .pulse-ring { position:absolute;border:1px solid rgba(255,255,255,.2);border-radius:50%;animation:pulse-ring 3s ease-out infinite; }
        .pulse-ring-1{width:40px;height:40px;animation-delay:0s}
        .pulse-ring-2{width:30px;height:30px;animation-delay:1s}
        .pulse-ring-3{width:50px;height:50px;animation-delay:2s}
        .particle { position:absolute;background:radial-gradient(circle,rgba(255,255,255,.8) 0%,transparent 70%);border-radius:50%; }
        .p1{width:4px;height:4px;top:20%;left:10%;animation:particle-float 12s linear infinite}
        .p2{width:3px;height:3px;top:60%;left:80%;animation:particle-float 15s linear infinite reverse}
        .p3{width:5px;height:5px;top:30%;right:20%;animation:particle-float 10s linear infinite}
        .p4{width:2px;height:2px;bottom:20%;left:30%;animation:particle-float 8s linear infinite reverse}
        .p5{width:6px;height:6px;top:70%;right:10%;animation:particle-float 14s linear infinite}
        /* ── Additional advanced animations ── */
        @keyframes morph-shape { 0%,100%{border-radius:60% 40% 30% 70% / 60% 30% 70% 40%} 50%{border-radius:30% 60% 70% 40% / 50% 60% 30% 60%} }
        @keyframes wave-path { 0%{d:path("M0,50 Q25,30 50,50 T100,50")} 50%{d:path("M0,50 Q25,70 50,50 T100,50")} 100%{d:path("M0,50 Q25,30 50,50 T100,50")} }
        @keyframes glow-pulse { 0%,100%{box-shadow:0 0 20px rgba(249,115,22,.3)} 50%{box-shadow:0 0 40px rgba(249,115,22,.6)} }
        @keyframes text-flicker { 0%,100%{opacity:1} 50%{opacity:.7} 51%{opacity:1} 52%{opacity:.3} 53%{opacity:1} }
        @keyframes border-flow { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
        @keyframes hologram { 0%,100%{transform:translateY(0) scale(1);opacity:.8} 50%{transform:translateY(-10px) scale(1.05);opacity:.4} }
        @keyframes radar-sweep { 0%{transform:rotate(0deg)} 100%{transform:rotate(360deg)} }
        @keyframes data-stream { 0%{transform:translateY(-100%);opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{transform:translateY(100vh);opacity:0} }
        @keyframes energy-core { 0%,100%{transform:scale(1) rotate(0deg);filter:brightness(1)} 50%{transform:scale(1.2) rotate(180deg);filter:brightness(1.5)} }

        /* ── Complex decorative elements ── */
        .morph-orb { animation:morph-shape 8s ease-in-out infinite; }
        .glow-effect { animation:glow-pulse 3s ease-in-out infinite; }
        .hologram-effect { animation:hologram 4s ease-in-out infinite; }
        .radar-sweep { animation:radar-sweep 10s linear infinite; }
        .data-stream { animation:data-stream 6s linear infinite; }
        .energy-core { animation:energy-core 5s ease-in-out infinite; }
        .text-flicker { animation:text-flicker 3s infinite; }
        .border-flow { 
            background:linear-gradient(90deg,transparent,rgba(249,115,22,.3),transparent);
            background-size:200% 200%;
            animation:border-flow 3s linear infinite;
        }

        /* Advanced geometric patterns */
        .triangle-shape { 
            width:0; height:0; 
            border-left:8px solid transparent; 
            border-right:8px solid transparent; 
            border-bottom:16px solid rgba(255,255,255,.1);
        }
        .diamond-shape {
            width:12px; height:12px;
            background:rgba(255,255,255,.08);
            transform:rotate(45deg);
        }
        .circle-grid {
            display:grid; grid-template-columns:repeat(3,1fr); gap:4px;
            width:40px; height:40px;
        }
        .circle-dot {
            width:8px; height:8px; border-radius:50%;
            background:rgba(249,115,22,.2);
            animation:pulse-s 2s ease-in-out infinite;
        }
        .circle-dot:nth-child(2) { animation-delay:.2s; }
        .circle-dot:nth-child(3) { animation-delay:.4s; }
        .circle-dot:nth-child(4) { animation-delay:.6s; }
        .circle-dot:nth-child(5) { animation-delay:.8s; }
        .circle-dot:nth-child(6) { animation-delay:1s; }
        .circle-dot:nth-child(7) { animation-delay:1.2s; }
        .circle-dot:nth-child(8) { animation-delay:1.4s; }
        .circle-dot:nth-child(9) { animation-delay:1.6s; }

        /* Holographic grid overlay */
        .holo-grid {
            position:absolute; inset:0;
            background-image:
                linear-gradient(rgba(249,115,22,.03) 1px,transparent 1px),
                linear-gradient(90deg,rgba(249,115,22,.03) 1px,transparent 1px),
                linear-gradient(45deg,transparent 40%,rgba(249,115,22,.02) 50%,transparent 60%),
                linear-gradient(-45deg,transparent 40%,rgba(239,68,68,.02) 50%,transparent 60%);
            background-size:60px 60px, 60px 60px, 120px 120px, 120px 120px;
            pointer-events:none;
            opacity:.6;
        }

        /* Energy beams */
        .energy-beam {
            position:absolute; width:2px; height:100px;
            background:linear-gradient(to bottom,transparent,rgba(249,115,22,.6),transparent);
            transform-origin:center;
            animation:data-stream 4s linear infinite;
        }

        /* Floating data particles */
        .data-particle {
            position:absolute; width:3px; height:3px;
            background:radial-gradient(circle,rgba(249,115,22,.8) 0%,transparent 70%);
            border-radius:50%;
            animation:data-stream 8s linear infinite;
        }

        /* Scanning lines */
        .scan-line {
            position:absolute; width:100%; height:1px;
            background:linear-gradient(90deg,transparent,rgba(249,115,22,.4),transparent);
            animation:data-stream 3s linear infinite;
        }

        .glass {
            background:rgba(255,255,255,.08);
            backdrop-filter:blur(20px); -webkit-backdrop-filter:blur(20px);
            border:1px solid rgba(255,255,255,.15);
        }
        .bg-grid {
            background-image:
                linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
                linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
            background-size:50px 50px;
        }

        /* ── Inputs ── */
        .inp {
            width:100%; padding:.75rem 1rem;
            background:rgba(255,255,255,.08);
            border:1px solid rgba(255,255,255,.18);
            border-radius:.75rem; color:#fff; outline:none;
            transition:all .28s cubic-bezier(.4,0,.2,1);
        }
        .inp::placeholder { color:rgba(255,255,255,.35); }
        .inp:focus {
            border-color:rgba(249,115,22,.65);
            box-shadow:0 0 0 3px rgba(249,115,22,.18), 0 8px 24px rgba(249,115,22,.18);
            transform:translateY(-1px);
        }
        select.inp option { background:#1f2937; }

        /* ── Upload zone ── */
        .upload-zone {
            border:2px dashed rgba(249,115,22,.38);
            border-radius:.75rem; padding:1.3rem;
            text-align:center; cursor:pointer;
            background:rgba(249,115,22,.03);
            transition:all .25s;
        }
        .upload-zone:hover,.upload-zone.drag-over {
            border-color:rgba(249,115,22,.75);
            background:rgba(249,115,22,.08);
        }
        #previewWrap { display:none; }
        #previewWrap.show { display:block; }
        #imgPreview { max-height:220px; width:100%; object-fit:cover; border-radius:.65rem; }

        /* ── Image preview card ── */
        .preview-card {
            position:relative; border-radius:.75rem; overflow:hidden;
            border:1px solid rgba(255,255,255,.12);
        }
        .preview-card .change-overlay {
            position:absolute; inset:0; background:rgba(0,0,0,.55);
            display:flex; align-items:center; justify-content:center;
            opacity:0; transition:opacity .2s; cursor:pointer;
        }
        .preview-card:hover .change-overlay { opacity:1; }

        /* ── Success modal ── */
        #successModal {
            display:none; position:fixed; inset:0; z-index:1000;
            background:rgba(0,0,0,.72); backdrop-filter:blur(6px);
            align-items:center; justify-content:center;
        }
        #successModal.active { display:flex; animation:overlayIn .25s ease-out; }
        #successModalBox {
            animation:modalIn .38s cubic-bezier(.34,1.56,.64,1);
            background:rgba(13,18,30,.98);
            border:1px solid rgba(249,115,22,.28);
            border-radius:1.5rem; padding:2.5rem;
            max-width:460px; width:90%; text-align:center;
            box-shadow:0 0 60px rgba(249,115,22,.15);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen">

<!-- Background -->
<div class="absolute inset-0 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-grid opacity-20"></div>
    
    <!-- Holographic grid overlay -->
    <div class="holo-grid"></div>

    <!-- Gradient orbs with morphing -->
    <div class="absolute top-0 left-0 w-96 h-96 bg-orange-600 rounded-full filter blur-3xl opacity-20 animate-float morph-orb"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-red-600 rounded-full filter blur-3xl opacity-20 animate-float-r glow-effect"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-amber-600 rounded-full filter blur-3xl opacity-10 animate-pulse-s energy-core"></div>
    <div class="absolute top-1/4 right-1/4 w-32 h-32 bg-orange-500 rounded-full filter blur-2xl opacity-15 animate-float-s hologram-effect"></div>
    <div class="absolute bottom-1/4 left-1/4 w-48 h-48 bg-red-500 rounded-full filter blur-2xl opacity-10 animate-float-sr morph-orb"></div>

    <!-- Energy beams -->
    <div class="energy-beam" style="top:10%;left:20%;transform:rotate(15deg);animation-delay:0s;"></div>
    <div class="energy-beam" style="top:30%;right:25%;transform:rotate(-25deg);animation-delay:1s;"></div>
    <div class="energy-beam" style="bottom:20%;left:40%;transform:rotate(45deg);animation-delay:2s;"></div>
    <div class="energy-beam" style="top:60%;right:15%;transform:rotate(-15deg);animation-delay:3s;"></div>

    <!-- Data particles -->
    <div class="data-particle" style="top:15%;left:10%;animation-delay:0s;"></div>
    <div class="data-particle" style="top:25%;right:20%;animation-delay:0.5s;"></div>
    <div class="data-particle" style="bottom:35%;left:30%;animation-delay:1s;"></div>
    <div class="data-particle" style="top:45%;right:40%;animation-delay:1.5s;"></div>
    <div class="data-particle" style="bottom:55%;left:50%;animation-delay:2s;"></div>
    <div class="data-particle" style="top:65%;right:60%;animation-delay:2.5s;"></div>

    <!-- Scanning lines -->
    <div class="scan-line" style="top:20%;animation-delay:0s;"></div>
    <div class="scan-line" style="top:40%;animation-delay:1s;"></div>
    <div class="scan-line" style="top:60%;animation-delay:2s;"></div>
    <div class="scan-line" style="top:80%;animation-delay:3s;"></div>

    <!-- Original particles -->
    <div class="particle p1"></div><div class="particle p2"></div>
    <div class="particle p3"></div><div class="particle p4"></div>
    <div class="particle p5"></div>

    <!-- Advanced geometric shapes -->
    <div class="absolute top-20 right-20 w-16 h-16 border-2 border-white/10 rotate-45 animate-rot-s"></div>
    <div class="absolute bottom-32 left-16 w-12 h-12 border-2 border-white/5 animate-rot-sr"></div>
    <div class="absolute top-3/4 right-1/6 hexagon-shape animate-rot-s"></div>
    <div class="absolute bottom-1/4 left-1/5 hexagon-shape-small animate-rot-sr"></div>
    
    <!-- New geometric elements -->
    <div class="absolute top-1/3 left-1/4 triangle-shape animate-float-s"></div>
    <div class="absolute bottom-1/3 right-1/4 triangle-shape animate-float-sr"></div>
    <div class="absolute top-1/6 right-1/3 diamond-shape animate-rot-s"></div>
    <div class="absolute bottom-1/6 left-1/3 diamond-shape animate-rot-sr"></div>
    
    <!-- Circle grid pattern -->
    <div class="absolute top-1/2 left-1/6 -translate-y-1/2">
        <div class="circle-grid">
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
        </div>
    </div>
    <div class="absolute bottom-1/4 right-1/5">
        <div class="circle-grid" style="transform:scale(0.8);">
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
            <div class="circle-dot"></div><div class="circle-dot"></div><div class="circle-dot"></div>
        </div>
    </div>

    <!-- Light rays with enhanced effects -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="light-ray lr1"></div>
        <div class="light-ray lr2"></div>
        <div class="light-ray lr3"></div>
    </div>

    <!-- Stars with enhanced visibility -->
    <div class="absolute inset-0">
        <div class="star star-1 text-flicker">✦</div><div class="star star-2">✧</div>
        <div class="star star-3 text-flicker" style="animation-delay:1s;">✦</div>
        <div class="star star-4">✧</div>
        <div class="star star-5 text-flicker" style="animation-delay:2s;">✦</div>
        <div class="star star-6">✧</div>
        <div class="star star-7">✦</div>
        <div class="star star-8 text-flicker" style="animation-delay:1.5s;">✧</div>
    </div>

    <!-- Connection lines with radar effect -->
    <svg class="absolute inset-0 w-full h-full" style="pointer-events:none">
        <defs>
            <radialGradient id="radarGradient">
                <stop offset="0%" stop-color="rgba(249,115,22,0.3)"/>
                <stop offset="100%" stop-color="rgba(249,115,22,0)"/>
            </radialGradient>
        </defs>
        <!-- Radar sweep -->
        <circle cx="50%" cy="30%" r="80" fill="none" stroke="rgba(249,115,22,0.1)" stroke-width="1" opacity="0.5"/>
        <line x1="50%" y1="30%" x2="50%" y2="30%" stroke="url(#radarGradient)" stroke-width="2" class="radar-sweep" transform-origin="50% 30%"/>
        
        <!-- Connection lines -->
        <line class="connection-line" x1="10%" y1="20%" x2="30%" y2="40%" style="animation-delay:0s"/>
        <line class="connection-line" x1="70%" y1="30%" x2="90%" y2="50%" style="animation-delay:1s"/>
        <line class="connection-line" x1="20%" y1="70%" x2="40%" y2="90%" style="animation-delay:2s"/>
        <line class="connection-line" x1="60%" y1="10%" x2="80%" y2="30%" style="animation-delay:3s"/>
    </svg>

    <!-- Enhanced pulse rings -->
    <div class="absolute top-1/2 left-1/4 pulse-ring pulse-ring-1 glow-effect"></div>
    <div class="absolute bottom-1/3 right-1/3 pulse-ring pulse-ring-2"></div>
    <div class="absolute top-1/4 right-1/2 pulse-ring pulse-ring-3 glow-effect"></div>
    
    <!-- Additional decorative elements -->
    <div class="absolute top-1/6 left-1/6 w-20 h-20 border border-orange-500/20 rounded-full animate-rot-s border-flow"></div>
    <div class="absolute bottom-1/6 right-1/6 w-16 h-16 border border-red-500/20 rounded-full animate-rot-sr border-flow"></div>
</div>

<div class="container mx-auto px-4 py-10 relative z-10">

    <!-- Header -->
    <div class="text-center mb-8 fade-in">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-orange-500 to-red-500 rounded-full mb-4 shadow-2xl">
            <i class="fas fa-search-minus text-white text-3xl"></i>
        </div>
        <h1 class="text-4xl font-bold text-white mb-2">Report Missing Item</h1>
        <p class="text-gray-400">Describe your lost item — it will appear on the <strong class="text-orange-300">Report Found</strong> page so finders can match it</p>
    </div>

    <!-- Back -->
    <div class="mb-7">
        <a href="index.php" class="inline-flex items-center text-gray-400 hover:text-white transition text-sm">
            <i class="fas fa-arrow-left mr-2"></i>Back to Landingpage
        </a>
    </div>

    <!-- Info banner -->
    <div class="max-w-2xl mx-auto mb-6 fade-in" style="animation-delay:.05s">
        <div class="flex items-start gap-3 bg-orange-500/10 border border-orange-500/25 rounded-xl p-4">
            <i class="fas fa-lightbulb text-orange-400 mt-0.5 flex-shrink-0"></i>
            <p class="text-sm text-orange-200 leading-relaxed">
                <strong>Tip:</strong> Uploading a photo of your item makes it much easier for finders to identify it.
                Your report will instantly show up on the <a href="report_found.php" class="underline text-orange-300 hover:text-white">Report Found Item</a> page.
            </p>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-2xl mx-auto fade-in" style="animation-delay:.1s">
        <div class="glass rounded-2xl p-8">

            <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500/30 text-red-200 px-4 py-3 rounded-xl mb-6 flex items-center gap-3">
                <i class="fas fa-exclamation-circle text-red-400 flex-shrink-0"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="report_missing.php" enctype="multipart/form-data" class="space-y-5" id="missingForm">

                <!-- Row 1: name + category -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-box mr-2 text-orange-400"></i>Item Name <span class="text-red-400">*</span>
                        </label>
                        <input type="text" name="item_name" required
                               class="inp" placeholder="e.g., iPhone 13, Wallet, Keys"
                               value="<?php echo isset($_POST['item_name']) ? htmlspecialchars($_POST['item_name']) : ''; ?>">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-tag mr-2 text-orange-400"></i>Category
                        </label>
                        <select name="category" class="inp" id="categorySelect" onchange="updatePreviewHint()">
                            <option value="">Select category…</option>
                            <?php
                            $cats = ['Electronics','Jewelry','Clothing','Documents','Keys','Wallet/Purse','Books','Others'];
                            foreach ($cats as $c) {
                                $sel = (isset($_POST['category']) && $_POST['category']===$c) ? 'selected' : '';
                                echo "<option value=\"$c\" $sel>$c</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                        <i class="fas fa-align-left mr-2 text-orange-400"></i>Description <span class="text-red-400">*</span>
                    </label>
                    <textarea name="description" required rows="4" class="inp resize-none"
                              placeholder="Color, brand, size, distinguishing features, contents…"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>

                <!-- Row 2: location + date -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-map-marker-alt mr-2 text-orange-400"></i>Last Seen Location
                        </label>
                        <input type="text" name="location"
                               class="inp" placeholder="e.g., Library, Cafeteria, Room 203"
                               value="<?php echo isset($_POST['location']) ? htmlspecialchars($_POST['location']) : ''; ?>">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-calendar mr-2 text-orange-400"></i>Date Lost
                        </label>
                        <input type="date" name="date_lost" class="inp"
                               value="<?php echo isset($_POST['date_lost']) ? htmlspecialchars($_POST['date_lost']) : date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- Row 3: owner name + contact -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-user mr-2 text-orange-400"></i>Your Name <span class="text-red-400">*</span>
                        </label>
                        <input type="text" name="owner_name" required
                               class="inp" placeholder="Your full name"
                               value="<?php echo isset($_POST['owner_name']) ? htmlspecialchars($_POST['owner_name']) : ''; ?>">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                            <i class="fas fa-phone mr-2 text-orange-400"></i>Phone Number <span class="text-red-400">*</span>
                        </label>
                        <input type="text" name="owner_contact" required
                               class="inp" placeholder="e.g., +1 234 567 890"
                               value="<?php echo isset($_POST['owner_contact']) ? htmlspecialchars($_POST['owner_contact']) : ''; ?>">
                    </div>
                </div>
                
                <!-- NEW EMAIL FIELD -->
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                        <i class="fas fa-envelope mr-2 text-orange-400"></i>Email Address <span class="text-red-400">*</span>
                    </label>
                    <input type="email" name="owner_email" id="modalEmail" required
                           class="inp" placeholder="your@email.com"
                           value="<?php echo isset($_POST['owner_email']) ? htmlspecialchars($_POST['owner_email']) : ''; ?>">
                </div>

                <!-- ── Photo upload ── -->
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                        <i class="fas fa-camera mr-2 text-orange-400"></i>Item Photo
                        <span class="text-gray-500 font-normal ml-1 text-xs">(Strongly recommended — helps finders identify your item)</span>
                    </label>

                    <!-- Category image preview hint -->
                    <div id="catHint" class="mb-3 rounded-xl overflow-hidden border border-white/10 relative" style="height:110px; display:none;">
                        <img id="catHintImg" src="" alt="Category preview"
                             class="w-full h-full object-cover opacity-60">
                        <div class="absolute inset-0 flex items-center justify-center">
                            <p class="text-white text-xs text-center bg-black/50 px-3 py-1.5 rounded-lg backdrop-blur">
                                <i class="fas fa-info-circle mr-1 text-orange-300"></i>
                                This category photo will be shown if you don't upload one
                            </p>
                        </div>
                    </div>

                    <div class="upload-zone" id="uploadZone"
                         onclick="document.getElementById('fileInput').click()"
                         ondragover="event.preventDefault();this.classList.add('drag-over')"
                         ondragleave="this.classList.remove('drag-over')"
                         ondrop="handleDrop(event)">
                        <i class="fas fa-cloud-upload-alt text-orange-400 text-2xl mb-2 block pointer-events-none"></i>
                        <p class="text-gray-300 text-sm pointer-events-none">Click to upload or drag &amp; drop</p>
                        <p class="text-gray-500 text-xs mt-1 pointer-events-none">PNG · JPG · WEBP — max 5 MB</p>
                        <input type="file" name="item_image" id="fileInput" accept="image/*"
                               class="hidden" onchange="previewImage(this)">
                    </div>

                    <!-- Live preview -->
                    <div id="previewWrap" class="mt-3">
                        <div class="preview-card" onclick="document.getElementById('fileInput').click()">
                            <img id="imgPreview" src="" alt="Preview">
                            <div class="change-overlay">
                                <span class="text-white text-sm font-semibold">
                                    <i class="fas fa-camera mr-2"></i>Change Photo
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center justify-between mt-2">
                            <p class="text-xs text-gray-400 flex items-center gap-1.5">
                                <i class="fas fa-check-circle text-green-400"></i>
                                <span id="previewFileName"></span>
                            </p>
                            <button type="button" onclick="clearPreview()"
                                    class="text-xs text-red-400 hover:text-red-300 transition flex items-center gap-1">
                                <i class="fas fa-trash-alt"></i> Remove
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Note -->
                <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-4 flex items-start gap-3">
                    <i class="fas fa-info-circle text-blue-400 mt-0.5 flex-shrink-0"></i>
                    <div class="text-xs text-blue-300 leading-relaxed space-y-1">
                        <p><strong class="text-blue-200">What happens next?</strong></p>
                        <p>Your item will appear on the <strong>Report Found Item</strong> page immediately. Anyone who finds something matching your description can click "I found this!" to contact you.</p>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-between pt-1">
                    <button type="submit"
                            class="bg-gradient-to-r from-orange-500 to-red-500 text-white font-bold py-3 px-7 rounded-xl hover:shadow-lg hover:shadow-orange-500/25 transition-all duration-300 hover:scale-105">
                        <i class="fas fa-paper-plane mr-2"></i>Report Missing Item
                    </button>
                    <a href="login.php" class="text-gray-400 hover:text-white transition text-sm">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ══ SUCCESS MODAL ══ -->
<?php if ($success): ?>
<div id="successModal" class="active">
    <div id="successModalBox">
        <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-red-500 rounded-full flex items-center justify-center mx-auto mb-4 shadow-xl">
            <i class="fas fa-check text-white text-2xl"></i>
        </div>
        <h3 class="text-xl font-bold text-white mb-2">Item Reported!</h3>
        <p class="text-gray-300 text-sm mb-2"><?php echo htmlspecialchars($success); ?></p>
        <p class="text-gray-500 text-xs mb-6">Finders can now see your item on the Report Found page and contact you directly.</p>
        <div class="flex gap-3 justify-center flex-wrap">
            <a href="report_found.php"
               class="bg-gradient-to-r from-green-500 to-emerald-500 text-white font-bold py-2 px-5 rounded-xl hover:shadow-lg transition-all duration-300 text-sm">
                <i class="fas fa-search-plus mr-2"></i>View Found Items
            </a>
            <button onclick="document.getElementById('successModal').classList.remove('active'); document.getElementById('missingForm').reset(); clearPreview();"
                    class="bg-gradient-to-r from-orange-500 to-red-500 text-white font-bold py-2 px-5 rounded-xl hover:shadow-lg transition-all duration-300 text-sm">
                <i class="fas fa-plus mr-2"></i>Report Another
            </button>
        </div>
    </div>
</div>
<?php endif; ?>


<script>
// Category fallback images (mirrors PHP $cat_images)
const CAT_IMAGES = {
    'Electronics':  'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?w=600&q=80',
    'Wallet/Purse': 'https://images.unsplash.com/photo-1627123424574-724758594e93?w=600&q=80',
    'Keys':         'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&q=80',
    'Jewelry':      'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?w=600&q=80',
    'Clothing':     'https://images.unsplash.com/photo-1489987707025-afc232f7ea0f?w=600&q=80',
    'Documents':    'https://images.unsplash.com/photo-1568667256549-094345857637?w=600&q=80',
    'Books':        'https://images.unsplash.com/photo-1495446815901-a7297e633e8d?w=600&q=80',
    'Others':       'https://images.unsplash.com/photo-1586769852836-bc069f19e1b6?w=600&q=80',
};

function updatePreviewHint() {
    const cat     = document.getElementById('categorySelect').value;
    const hint    = document.getElementById('catHint');
    const hintImg = document.getElementById('catHintImg');
    const preview = document.getElementById('previewWrap');

    if (cat && CAT_IMAGES[cat] && !preview.classList.contains('show')) {
        hintImg.src = CAT_IMAGES[cat];
        hint.style.display = 'block';
    } else {
        hint.style.display = 'none';
    }
}

function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imgPreview').src = e.target.result;
        document.getElementById('previewFileName').textContent = input.files[0].name;
        document.getElementById('previewWrap').classList.add('show');
        document.getElementById('catHint').style.display = 'none'; // hide hint when real photo chosen
    };
    reader.readAsDataURL(input.files[0]);
}

function clearPreview() {
    document.getElementById('imgPreview').src = '';
    document.getElementById('previewWrap').classList.remove('show');
    document.getElementById('previewFileName').textContent = '';
    const fi = document.getElementById('fileInput');
    if (fi) fi.value = '';
    updatePreviewHint(); // restore hint if category selected
}

function handleDrop(e) {
    e.preventDefault();
    document.getElementById('uploadZone').classList.remove('drag-over');
    const files = e.dataTransfer?.files;
    if (files && files[0] && files[0].type.startsWith('image/')) {
        try { const dt = new DataTransfer(); dt.items.add(files[0]); document.getElementById('fileInput').files = dt.files; } catch(_){}
        previewImage({ files });
    }
}

// Init hint in case of page reload with POST data
updatePreviewHint();
</script>
</body>
</html>
