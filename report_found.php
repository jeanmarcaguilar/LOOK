<?php
session_start();
require 'db_connect.php';
$success = '';
$error   = '';
$form_data = [];

// Check for stored form errors from previous submission
if (isset($_SESSION['form_error'])) {
    $error = $_SESSION['form_error'];
    $form_data = $_SESSION['form_data'] ?? [];
    unset($_SESSION['form_error']);
    unset($_SESSION['form_data']);
}

// ── Category fallback images ──────────────────────────────────────────────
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

$cat_colors = [
    'Electronics'  => ['c1'=>'#3b82f6','lbl'=>'#93c5fd'],
    'Wallet/Purse' => ['c1'=>'#f59e0b','lbl'=>'#fcd34d'],
    'Keys'         => ['c1'=>'#eab308','lbl'=>'#fde68a'],
    'Jewelry'      => ['c1'=>'#ec4899','lbl'=>'#fbcfe8'],
    'Clothing'     => ['c1'=>'#a855f7','lbl'=>'#d8b4fe'],
    'Documents'    => ['c1'=>'#14b8a6','lbl'=>'#99f6e4'],
    'Books'        => ['c1'=>'#22c55e','lbl'=>'#bbf7d0'],
    'Others'       => ['c1'=>'#6b7280','lbl'=>'#d1d5db'],
];

function getCatImg(string $cat, array $map): string { return $map[$cat] ?? $map['Others']; }
function getCatColor(string $cat, array $map): array { return $map[$cat] ?? $map['Others']; }

// ── Fetch ALL missing items (pagination is handled client-side) ────────────
$missing_items = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE status = 'lost' ORDER BY date_reported DESC");
    $stmt->execute();
    $missing_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = 'Database error: ' . $e->getMessage();
}

// ── Handle POST ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_name      = trim($_POST['item_name']      ?? '');
    $description    = trim($_POST['description']    ?? '');
    $location       = trim($_POST['location']       ?? '');
    $category       = trim($_POST['category']       ?? '');
    $finder_name    = trim($_POST['finder_name']    ?? '');
    $finder_contact = trim($_POST['finder_contact'] ?? '');
    $finder_email   = trim($_POST['finder_email']   ?? '');
    $original_id    = trim($_POST['original_missing_id'] ?? '');
    $image_path = '';
    
    if (isset($_FILES['item_image']) && $_FILES['item_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        $ext         = pathinfo($_FILES['item_image']['name'], PATHINFO_EXTENSION);
        $file_name   = time() . '_' . uniqid() . '.' . $ext;
        $target_file = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['item_image']['tmp_name'], $target_file)) $image_path = $target_file;
    }
    
    if (empty($item_name) || empty($description) || empty($finder_name) || empty($finder_contact) || empty($finder_email)) {
        $_SESSION['form_error'] = 'Please fill in all required fields.';
        $_SESSION['form_data'] = $_POST;
        header("Location: report_found.php");
        exit();
    } else {
        try {
            $matched_item = null;
            
            // If we have an original ID, use that directly
            if (!empty($original_id)) {
                $search_stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND status = 'lost'");
                $search_stmt->execute([$original_id]);
                $matched_item = $search_stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                // Otherwise search by name/description
                $search_stmt = $pdo->prepare("
                    SELECT * FROM items
                    WHERE status = 'lost'
                    AND (LOWER(item_name) LIKE LOWER(?) OR LOWER(description) LIKE LOWER(?))
                    ORDER BY date_reported DESC
                    LIMIT 1
                ");
                $search_term = "%$item_name%";
                $search_stmt->execute([$search_term, $search_term]);
                $matched_item = $search_stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if ($matched_item) {
                $update_stmt = $pdo->prepare("
                    UPDATE items
                    SET status = 'found',
                        finder_name = ?,
                        finder_contact = ?,
                        finder_email = ?,
                        location_found = ?,
                        date_reported = NOW()
                    WHERE id = ?
                ");
                $update_stmt->execute([
                    $finder_name,
                    $finder_contact,
                    $finder_email,
                    $location,
                    $matched_item['id']
                ]);
                
                if ($image_path) {
                    $img_stmt = $pdo->prepare("UPDATE items SET image_path = ? WHERE id = ?");
                    $img_stmt->execute([$image_path, $matched_item['id']]);
                }
                
                // ═══════════════════════════════════════════════════════
                // SEND EMAIL TO OWNER
                // ═══════════════════════════════════════════════════════
                $owner_email = null;
                $owner_name = null;
                
                // Get owner's email from students table if owner_student_id exists
                if (!empty($matched_item['owner_student_id'])) {
                    $owner_stmt = $pdo->prepare("SELECT full_name, contact_email FROM students WHERE id = ?");
                    $owner_stmt->execute([$matched_item['owner_student_id']]);
                    $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
                    if ($owner_data) {
                        $owner_email = $owner_data['contact_email'];
                        $owner_name = $owner_data['full_name'];
                    }
                }
                
                // If no student email, check if owner_email is stored in items table
                if (empty($owner_email) && !empty($matched_item['owner_email'])) {
                    $owner_email = $matched_item['owner_email'];
                    $owner_name = $matched_item['owner_name'] ?? 'Valued Student';
                }
                
                // Send email if owner email is available
                if (!empty($owner_email)) {
                    try {
                        require_once 'vendor/autoload.php';
                        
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
                        $mail->addAddress($owner_email, $owner_name);
                        $mail->addReplyTo('jeanmarcaguilar829@gmail.com', 'LOOK System');
                        
                        // Content
                        $mail->isHTML(true);
                        $mail->Subject = 'Great News! Your Lost Item Has Been Found - LOOK System';
                        
                        $email_body = "
                        <html>
                        <head>
                            <title>LOOK System - Your Lost Item Was Found!</title>
                        </head>
                        <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
                            <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                                <div style='background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 30px; text-align: center;'>
                                    <h1 style='margin: 0; font-size: 28px;'>Great News!</h1>
                                    <p style='margin: 10px 0 0 0; opacity: 0.9;'>Your Lost Item Has Been Found</p>
                                </div>
                                <div style='padding: 30px;'>
                                    <h2 style='color: #10b981; margin-bottom: 20px;'>Item Details:</h2>
                                    <div style='background-color: #f8fafc; padding: 15px; border-radius: 8px; margin-bottom: 20px;'>
                                        <p style='margin: 0 0 10px 0; font-size: 16px; font-weight: bold; color: #1f2937;'>
                                            📦 " . htmlspecialchars($matched_item['item_name']) . "
                                        </p>
                                        <p style='margin: 0 0 10px 0; color: #6b7280;'>
                                            <strong>Description:</strong> " . htmlspecialchars($matched_item['description']) . "
                                        </p>
                                        <p style='margin: 0 0 10px 0; color: #6b7280;'>
                                            <strong>Category:</strong> " . htmlspecialchars($matched_item['category'] ?? 'N/A') . "
                                        </p>
                                    </div>
                                    <h3 style='color: #10b981; margin-bottom: 15px;'>Finder Information:</h3>
                                    <div style='background-color: #ecfdf5; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #10b981;'>
                                        <p style='margin: 0 0 10px 0; color: #065f46;'>
                                            <strong>Name:</strong> " . htmlspecialchars($finder_name) . "
                                        </p>
                                        <p style='margin: 0 0 10px 0; color: #065f46;'>
                                            <strong>Contact:</strong> " . htmlspecialchars($finder_contact) . "
                                        </p>";
                                        
                                        if ($finder_email) {
                                            $email_body .= "
                                            <p style='margin: 0 0 10px 0; color: #065f46;'>
                                                <strong>Email:</strong> " . htmlspecialchars($finder_email) . "
                                            </p>";
                                        }
                                        
                                        if ($location) {
                                            $email_body .= "
                                            <p style='margin: 0 0 10px 0; color: #065f46;'>
                                                <strong>Found Location:</strong> " . htmlspecialchars($location) . "
                                            </p>";
                                        }
                                        
                                        $email_body .= "
                                    </div>
                                    <div style='background-color: #fef3c7; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;'>
                                        <h3 style='color: #d97706; margin-bottom: 10px;'>Next Steps:</h3>
                                        <p style='margin: 0; color: #92400e; line-height: 1.6;'>
                                            1. Contact the finder using the information above<br>
                                            2. Arrange to collect your item<br>
                                            3. Verify the item is yours before taking it
                                        </p>
                                    </div>
                                    <div style='text-align: center; padding: 20px; background-color: #f8fafc;'>
                                        <p style='margin: 0; color: #6b7280; font-size: 14px;'>
                                            This is an automated message from the LOOK Lost Object Observation Kit system.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </body>
                        </html>";
                        
                        $mail->Body = $email_body;
                        $mail->AltBody = "Good news! Your lost item '{$matched_item['item_name']}' has been found. Finder: $finder_name, Contact: $finder_contact. Location: $location";
                        
                        $mail->send();
                        
                    } catch (Exception $e) {
                        // Log error but don't stop the process
                        error_log("Email send failed: " . $e->getMessage());
                    }
                }
                // ═══════════════════════════════════════════════════════
                // END EMAIL SECTION
                // ═══════════════════════════════════════════════════════
                
                $notification_message = "Lost item found and updated: '{$matched_item['item_name']}' by $finder_name. Location: $location. Owner notified via email.";
                $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)")
                    ->execute(['admin@look.com', $notification_message]);
                
                $success = 'Great! The lost item has been marked as found. The owner has been notified via email.';
                $_SESSION['success_item_id'] = $matched_item['id'];
                
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO items
                    (item_name, description, location_found, category, image_path, status, finder_name, finder_contact, finder_email, date_reported)
                    VALUES (?, ?, ?, ?, ?, 'found', ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $item_name, $description, $location, $category, $image_path,
                    $finder_name, $finder_contact, $finder_email
                ]);
                
                $notification_message = "New found item reported: '$item_name' by $finder_name. Location: $location. Category: $category.";
                $pdo->prepare("INSERT INTO notifications (user_target, message) VALUES (?, ?)")
                    ->execute(['admin@look.com', $notification_message]);
                
                $success = 'Your found item has been reported successfully!';
                $_SESSION['success_item_id'] = null;
            }
            
        } catch (PDOException $e) {
            $_SESSION['form_error'] = 'Failed to report found item. Please try again.';
            $_SESSION['form_data'] = $_POST;
            header("Location: report_found.php");
            exit();
        }
    }
}

// Get the item ID to remove from the list (if success)
$success_item_id = $_SESSION['success_item_id'] ?? null;
unset($_SESSION['success_item_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report Found Item – LOOK</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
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
@keyframes cardIn   { from{opacity:0;transform:translateY(14px)} to{opacity:1;transform:translateY(0)} }
@keyframes cardOut  { from{opacity:1;transform:scale(1)} to{opacity:0;transform:scale(.9)} }
@keyframes morph-shape { 0%,100%{border-radius:60% 40% 30% 70%/60% 30% 70% 40%} 50%{border-radius:30% 60% 70% 40%/50% 60% 30% 60%} }
@keyframes glow-pulse { 0%,100%{box-shadow:0 0 20px rgba(16,185,129,.3)} 50%{box-shadow:0 0 40px rgba(16,185,129,.6)} }
@keyframes data-stream { 0%{transform:translateY(-100%);opacity:0} 10%{opacity:1} 90%{opacity:1} 100%{transform:translateY(100vh);opacity:0} }
@keyframes border-flow { 0%{background-position:0% 50%} 50%{background-position:100% 50%} 100%{background-position:0% 50%} }
/* ── SUCCESS MODAL SPECIFIC ANIMATIONS ── */
@keyframes successPop { 0%{transform:scale(0.5);opacity:0} 60%{transform:scale(1.08)} 80%{transform:scale(0.97)} 100%{transform:scale(1);opacity:1} }
@keyframes checkDraw  { 0%{stroke-dashoffset:100} 100%{stroke-dashoffset:0} }
@keyframes confettiFall {
    0%   { transform: translateY(-20px) rotate(0deg);   opacity: 1; }
    100% { transform: translateY(120px) rotate(720deg); opacity: 0; }
}
@keyframes successGlow { 0%,100%{box-shadow:0 0 30px rgba(16,185,129,.3),0 0 60px rgba(16,185,129,.1)} 50%{box-shadow:0 0 50px rgba(16,185,129,.5),0 0 100px rgba(16,185,129,.2)} }
@keyframes tickBounce  { 0%{transform:scale(0) rotate(-10deg)} 50%{transform:scale(1.2) rotate(5deg)} 70%{transform:scale(0.95) rotate(-2deg)} 100%{transform:scale(1) rotate(0deg)} }
@keyframes slideUpFade { from{opacity:0;transform:translateY(16px)} to{opacity:1;transform:translateY(0)} }
@keyframes shimmer     { 0%{background-position:-200% center} 100%{background-position:200% center} }
.fade-in          { animation:fadeIn .6s ease-out both; }
.animate-float    { animation:float   8s ease-in-out infinite; }
.animate-float-r  { animation:float-r 10s ease-in-out infinite; }
.animate-float-s  { animation:float-s 12s ease-in-out infinite; }
.animate-float-sr { animation:float-sr 14s ease-in-out infinite; }
.animate-pulse-s  { animation:pulse-s  4s ease-in-out infinite; }
.animate-rot-s    { animation:rot-s   20s linear infinite; }
.animate-rot-sr   { animation:rot-sr  25s linear infinite reverse; }
.morph-orb        { animation:morph-shape 8s ease-in-out infinite; }
.glow-effect      { animation:glow-pulse 3s ease-in-out infinite; }
.data-particle    { position:absolute;width:3px;height:3px;background:radial-gradient(circle,rgba(16,185,129,.8) 0%,transparent 70%);border-radius:50%;animation:data-stream 8s linear infinite; }
.energy-beam      { position:absolute;width:2px;height:100px;background:linear-gradient(to bottom,transparent,rgba(16,185,129,.6),transparent);transform-origin:center;animation:data-stream 4s linear infinite; }
.scan-line        { position:absolute;width:100%;height:1px;background:linear-gradient(90deg,transparent,rgba(16,185,129,.4),transparent);animation:data-stream 3s linear infinite; }
.border-flow      { background:linear-gradient(90deg,transparent,rgba(16,185,129,.3),transparent);background-size:200% 200%;animation:border-flow 3s linear infinite; }
.bg-grid {
    background-image:
        linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),
        linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);
    background-size:50px 50px;
}
.holo-grid {
    position:absolute; inset:0;
    background-image:
        linear-gradient(rgba(16,185,129,.03) 1px,transparent 1px),
        linear-gradient(90deg,rgba(16,185,129,.03) 1px,transparent 1px);
    background-size:60px 60px;
    pointer-events:none; opacity:.6;
}
.hexagon-shape       { width:16px;height:16px;clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%);background:rgba(255,255,255,.1); }
.hexagon-shape-small { width:12px;height:12px;clip-path:polygon(50% 0%,100% 25%,100% 75%,50% 100%,0% 75%,0% 25%);background:rgba(255,255,255,.08); }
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
.light-ray { position:absolute;width:200%;height:2px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.1),transparent);opacity:.5; }
.lr1{top:20%;left:-100%;animation:ray-move 8s linear infinite}
.lr2{top:50%;left:-100%;animation:ray-move 12s linear infinite 2s}
.lr3{top:80%;left:-100%;animation:ray-move 10s linear infinite 4s}
.glass {
    background:rgba(255,255,255,.07);
    backdrop-filter:blur(18px); -webkit-backdrop-filter:blur(18px);
    border:1px solid rgba(255,255,255,.13);
}
/* ── Item card ── */
.item-card {
    display:flex; flex-direction:column;
    background:rgba(255,255,255,.05);
    border:1px solid rgba(255,255,255,.1);
    border-radius:.875rem; overflow:hidden;
    transition:transform .28s, box-shadow .28s, background .28s;
    animation:cardIn .35s ease-out both;
}
.item-card:hover {
    background:rgba(255,255,255,.09);
    box-shadow:0 16px 44px rgba(0,0,0,.5);
    transform:translateY(-4px);
}
.item-card.removing {
    animation: cardOut .4s ease-in forwards;
}
.card-img {
    position:relative; width:100%; height:160px;
    overflow:hidden; flex-shrink:0; background:#111827;
}
.card-img img { width:100%;height:100%;object-fit:cover;display:block;transition:transform .45s ease; }
.item-card:hover .card-img img { transform:scale(1.07); }
.card-img::after {
    content:'';position:absolute;inset:auto 0 0 0;height:56px;
    background:linear-gradient(transparent,rgba(0,0,0,.65));pointer-events:none;
}
.badge-photo {
    position:absolute;top:8px;right:8px;z-index:2;
    background:rgba(0,0,0,.58);border:1px solid rgba(255,255,255,.2);
    border-radius:999px;padding:3px 9px;font-size:.6rem;color:#d1fae5;
    display:flex;align-items:center;gap:4px;backdrop-filter:blur(4px);
}
.badge-default {
    position:absolute;top:8px;right:8px;z-index:2;
    background:rgba(0,0,0,.5);border:1px solid rgba(255,255,255,.15);
    border-radius:999px;padding:3px 9px;font-size:.6rem;color:#e5e7eb;
    display:flex;align-items:center;gap:4px;backdrop-filter:blur(4px);
}
.badge-status {
    position:absolute;bottom:9px;left:9px;z-index:2;
    padding:2px 10px;border-radius:999px;font-size:.62rem;font-weight:600;
    backdrop-filter:blur(4px);color:#fff;background:rgba(234,88,12,.88);
}
.card-body { padding:.9rem;flex:1;display:flex;flex-direction:column; }
/* ── Inputs ── */
.inp {
    width:100%;padding:.75rem 1rem;
    background:rgba(255,255,255,.08);
    border:1px solid rgba(255,255,255,.18);
    border-radius:.75rem;color:#fff;outline:none;
    transition:all .28s cubic-bezier(.4,0,.2,1);
}
.inp::placeholder { color:rgba(255,255,255,.35); }
.inp:focus {
    border-color:rgba(16,185,129,.65);
    box-shadow:0 0 0 3px rgba(16,185,129,.18),0 8px 24px rgba(16,185,129,.18);
    transform:translateY(-1px);
}
select.inp option { background:#1f2937; }
/* ── Upload zone ── */
.upload-zone {
    border:2px dashed rgba(16,185,129,.38);border-radius:.75rem;padding:1.3rem;
    text-align:center;cursor:pointer;background:rgba(16,185,129,.03);transition:all .25s;
}
.upload-zone:hover,.upload-zone.drag-over { border-color:rgba(16,185,129,.75);background:rgba(16,185,129,.09); }
#previewWrap { display:none; }
#previewWrap.show { display:block; }
#imgPreview { max-height:190px;width:100%;object-fit:cover;border-radius:.65rem; }
/* ── Modal ── */
#modalOverlay {
    display:none;position:fixed;inset:0;z-index:1000;
    background:rgba(0,0,0,.8);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
    overflow-y:auto;padding:2rem 1rem;
}
#modalOverlay.active { display:flex;align-items:flex-start;justify-content:center;animation:overlayIn .25s ease-out; }
#modalBox {
    animation:modalIn .38s cubic-bezier(.34,1.56,.64,1);
    width:100%;max-width:700px;
    background:rgba(13,18,30,.98);
    border:1px solid rgba(255,255,255,.13);
    border-radius:1.5rem;padding:2.5rem;position:relative;
    box-shadow:0 40px 80px rgba(0,0,0,.7),0 0 0 1px rgba(16,185,129,.07);
}
.modal-close {
    position:absolute;top:1.2rem;right:1.2rem;
    width:2.2rem;height:2.2rem;border-radius:50%;
    background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.15);
    color:#9ca3af;display:flex;align-items:center;justify-content:center;
    cursor:pointer;transition:all .2s;
}
.modal-close:hover { background:rgba(239,68,68,.22);border-color:rgba(239,68,68,.4);color:#f87171;transform:rotate(90deg); }
#matchThumbBox {
    width:4.5rem;height:4.5rem;border-radius:.65rem;
    overflow:hidden;flex-shrink:0;
    border:1px solid rgba(255,255,255,.12);background:#1f2937;
}
#matchThumbBox img { width:100%;height:100%;object-fit:cover; }
/* ══════════════════════════════════════════
SUCCESS MODAL — Redesigned & Fixed
══════════════════════════════════════════ */
#successModal {
    display:none;position:fixed;inset:0;z-index:1100;
    background:rgba(0,0,0,.75);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);
    align-items:center;justify-content:center;padding:1rem;
}
#successModal.active { display:flex;animation:overlayIn .3s ease-out; }
#successModalBox {
    animation:modalIn .45s cubic-bezier(.34,1.56,.64,1);
    background:linear-gradient(145deg,rgba(10,24,18,.98),rgba(13,18,30,.98));
    border:1px solid rgba(16,185,129,.35);
    border-radius:2rem;padding:3rem 2.5rem;
    max-width:460px;width:100%;text-align:center;
    box-shadow:0 0 80px rgba(16,185,129,.2), 0 40px 80px rgba(0,0,0,.7);
    position:relative;overflow:hidden;
    animation:successGlow 3s ease-in-out infinite, modalIn .45s cubic-bezier(.34,1.56,.64,1);
}
/* Shimmer stripe across the card */
#successModalBox::before {
    content:'';position:absolute;inset:0;
    background:linear-gradient(135deg,transparent 40%,rgba(16,185,129,.05) 50%,transparent 60%);
    background-size:200% 200%;
    animation:shimmer 3s linear infinite;
    pointer-events:none;
}
/* Decorative ring behind the icon */
.success-icon-ring {
    position:relative;width:6rem;height:6rem;
    margin:0 auto 1.5rem;
}
.success-icon-ring .ring {
    position:absolute;inset:-6px;
    border-radius:50%;
    border:2px solid rgba(16,185,129,.25);
    animation:pulse-ring 2s ease-out infinite;
}
.success-icon-ring .ring-2 {
    position:absolute;inset:-14px;
    border-radius:50%;
    border:1px solid rgba(16,185,129,.12);
    animation:pulse-ring 2s ease-out infinite .5s;
}
.success-icon-inner {
    width:6rem;height:6rem;border-radius:50%;
    background:linear-gradient(135deg,#10b981,#059669);
    display:flex;align-items:center;justify-content:center;
    box-shadow:0 0 30px rgba(16,185,129,.5);
    animation:tickBounce .6s cubic-bezier(.34,1.56,.64,1) .1s both;
}
.success-icon-inner svg {
    width:2.4rem;height:2.4rem;
    stroke:#fff;stroke-width:3;fill:none;
    stroke-linecap:round;stroke-linejoin:round;
    stroke-dasharray:100;
    animation:checkDraw .5s ease-out .4s both;
}
/* Confetti dots */
.confetti-dot {
    position:absolute;width:8px;height:8px;border-radius:2px;
    animation:confettiFall 1.2s ease-in forwards;
}
.success-title {
    font-size:1.6rem;font-weight:800;color:#fff;
    margin-bottom:.5rem;letter-spacing:-.02em;
    animation:slideUpFade .4s ease-out .2s both;
}
.success-subtitle {
    color:#6ee7b7;font-size:.9rem;
    animation:slideUpFade .4s ease-out .3s both;
    margin-bottom:1.8rem;line-height:1.6;
}
/* Summary card inside modal */
.success-summary {
    background:rgba(16,185,129,.07);
    border:1px solid rgba(16,185,129,.2);
    border-radius:1rem;padding:1rem 1.2rem;
    margin-bottom:1.8rem;text-align:left;
    animation:slideUpFade .4s ease-out .4s both;
}
.success-summary .sum-row {
    display:flex;align-items:center;gap:.6rem;
    font-size:.8rem;color:#a7f3d0;padding:.3rem 0;
}
.success-summary .sum-row i {
    color:#34d399;width:1rem;text-align:center;flex-shrink:0;
}
.success-summary .sum-label { color:#6b7280;margin-right:.25rem; }
.success-btn {
    animation:slideUpFade .4s ease-out .5s both;
    display:inline-flex;align-items:center;gap:.6rem;
    background:linear-gradient(135deg,#10b981,#059669);
    color:#fff;font-weight:700;font-size:.95rem;
    padding:.85rem 2.5rem;border-radius:1rem;
    border:none;cursor:pointer;
    box-shadow:0 8px 24px rgba(16,185,129,.35);
    transition:all .25s cubic-bezier(.4,0,.2,1);
}
.success-btn:hover {
    transform:translateY(-2px) scale(1.03);
    box-shadow:0 14px 32px rgba(16,185,129,.45);
}
.success-btn:active { transform:scale(.98); }
/* ── Inline Validation Banner ── */
@keyframes shake {
    0%,100%{transform:translateX(0)}
    15%{transform:translateX(-7px)}
    30%{transform:translateX(7px)}
    45%{transform:translateX(-5px)}
    60%{transform:translateX(5px)}
    75%{transform:translateX(-3px)}
    90%{transform:translateX(3px)}
}
@keyframes bannerIn {
    from{opacity:0;transform:translateY(-10px) scale(.97)}
    to{opacity:1;transform:translateY(0) scale(1)}
}
#valBanner {
    display:none;
    background:linear-gradient(135deg,rgba(220,38,38,.18),rgba(185,28,28,.12));
    border:1px solid rgba(239,68,68,.5);
    border-radius:.875rem;padding:.85rem 1rem;
    margin-bottom:1.2rem;
}
#valBanner.show {
    display:flex;align-items:flex-start;gap:.75rem;
    animation:bannerIn .25s ease-out both;
}
#valBanner.shake { animation:shake .45s ease-out both; }
.val-banner-icon {
    width:2rem;height:2rem;border-radius:50%;flex-shrink:0;
    background:linear-gradient(135deg,#dc2626,#b91c1c);
    display:flex;align-items:center;justify-content:center;
    box-shadow:0 0 12px rgba(239,68,68,.4);
}
.val-banner-body { flex:1;min-width:0; }
.val-banner-title { font-size:.82rem;font-weight:700;color:#fca5a5;margin-bottom:.2rem; }
.val-banner-msg { font-size:.78rem;color:#fcd5d5;line-height:1.45; }
.val-banner-close {
    width:1.4rem;height:1.4rem;border-radius:50%;flex-shrink:0;
    background:rgba(239,68,68,.2);border:none;cursor:pointer;
    color:#fca5a5;display:flex;align-items:center;justify-content:center;
    transition:background .18s;
}
.val-banner-close:hover { background:rgba(239,68,68,.4); }
.inp.inp-error {
    border-color:rgba(239,68,68,.75) !important;
    box-shadow:0 0 0 3px rgba(239,68,68,.2) !important;
}
/* ══ PAGINATION ══ */
.pg-btn {
    display:inline-flex;align-items:center;justify-content:center;
    min-width:2.2rem;height:2.2rem;padding:0 .5rem;
    border-radius:.5rem;font-size:.82rem;font-weight:600;
    transition:all .2s cubic-bezier(.4,0,.2,1);
    cursor:pointer;border:1px solid transparent;
}
.pg-btn:hover:not(.pg-active):not(.pg-disabled) {
    background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;
    transform:translateY(-1px);
}
.pg-btn.pg-active {
    background:linear-gradient(135deg,#10b981,#059669);
    border-color:rgba(16,185,129,.5);color:#fff;
    box-shadow:0 4px 14px rgba(16,185,129,.35);
}
.pg-btn.pg-disabled { opacity:.3;cursor:not-allowed;pointer-events:none; }
.pg-btn.pg-ellipsis { cursor:default;pointer-events:none;color:#6b7280; }
/* hide/show cards */
.item-card[data-hidden="true"] { display:none !important; }
</style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 min-h-screen">
<!-- Background -->
<div class="absolute inset-0 pointer-events-none overflow-hidden">
    <div class="absolute inset-0 bg-grid opacity-20"></div>
    <div class="holo-grid"></div>
    <div class="absolute top-0 left-0 w-96 h-96 bg-green-600 rounded-full filter blur-3xl opacity-20 animate-float morph-orb"></div>
    <div class="absolute bottom-0 right-0 w-96 h-96 bg-emerald-600 rounded-full filter blur-3xl opacity-20 animate-float-r glow-effect"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-64 h-64 bg-cyan-600 rounded-full filter blur-3xl opacity-10 animate-pulse-s"></div>
    <div class="absolute top-1/4 right-1/4 w-32 h-32 bg-teal-500 rounded-full filter blur-2xl opacity-15 animate-float-s"></div>
    <div class="absolute bottom-1/4 left-1/4 w-48 h-48 bg-green-500 rounded-full filter blur-2xl opacity-10 animate-float-sr morph-orb"></div>
    <div class="energy-beam" style="top:10%;left:20%;transform:rotate(15deg);animation-delay:0s;"></div>
    <div class="energy-beam" style="top:30%;right:25%;transform:rotate(-25deg);animation-delay:1s;"></div>
    <div class="data-particle" style="top:15%;left:10%;animation-delay:0s;"></div>
    <div class="data-particle" style="top:25%;right:20%;animation-delay:.5s;"></div>
    <div class="data-particle" style="bottom:35%;left:30%;animation-delay:1s;"></div>
    <div class="scan-line" style="top:20%;animation-delay:0s;"></div>
    <div class="scan-line" style="top:60%;animation-delay:2s;"></div>
    <div class="particle p1"></div><div class="particle p2"></div>
    <div class="particle p3"></div><div class="particle p4"></div><div class="particle p5"></div>
    <div class="absolute top-20 right-20 w-16 h-16 border-2 border-white/10 rotate-45 animate-rot-s"></div>
    <div class="absolute bottom-32 left-16 w-12 h-12 border-2 border-white/5 animate-rot-sr"></div>
    <div class="absolute inset-0 overflow-hidden">
        <div class="light-ray lr1"></div><div class="light-ray lr2"></div><div class="light-ray lr3"></div>
    </div>
    <div class="absolute inset-0">
        <div class="star star-1">✦</div><div class="star star-2">✧</div>
        <div class="star star-3">✦</div><div class="star star-4">✧</div>
        <div class="star star-5">✦</div><div class="star star-6">✧</div>
        <div class="star star-7">✦</div><div class="star star-8">✧</div>
    </div>
    <svg class="absolute inset-0 w-full h-full" style="pointer-events:none">
        <line class="connection-line" x1="10%" y1="20%" x2="30%" y2="40%" style="animation-delay:0s"/>
        <line class="connection-line" x1="70%" y1="30%" x2="90%" y2="50%" style="animation-delay:1s"/>
        <line class="connection-line" x1="20%" y1="70%" x2="40%" y2="90%" style="animation-delay:2s"/>
    </svg>
    <div class="absolute top-1/2 left-1/4 pulse-ring pulse-ring-1"></div>
    <div class="absolute bottom-1/3 right-1/3 pulse-ring pulse-ring-2"></div>
    <div class="absolute top-1/4 right-1/2 pulse-ring pulse-ring-3"></div>
    <div class="absolute top-1/6 left-1/6 w-20 h-20 border border-green-500/20 rounded-full animate-rot-s border-flow"></div>
    <div class="absolute bottom-1/6 right-1/6 w-16 h-16 border border-emerald-500/20 rounded-full animate-rot-sr border-flow"></div>
</div>

<div class="container mx-auto px-4 py-10 relative z-10">
    <!-- Header -->
    <div class="text-center mb-8 fade-in">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-green-500 to-emerald-500 rounded-full mb-4 shadow-2xl">
            <i class="fas fa-search-plus text-white text-3xl"></i>
        </div>
        <h1 class="text-4xl font-bold text-white mb-2">Report Found Item</h1>
        <p class="text-gray-400">Help reunite found items with their owners</p>
    </div>
    
    <!-- Nav row -->
    <div class="mb-7 flex items-center justify-between flex-wrap gap-3">
        <a href="index.php" class="inline-flex items-center text-gray-400 hover:text-white transition text-sm">
            <i class="fas fa-arrow-left mr-2"></i>Back to Landingpage
        </a>
        <a href="report_missing.php"
           class="inline-flex items-center gap-2 px-4 py-2 bg-orange-500/20 hover:bg-orange-500/30 border border-orange-500/30 hover:border-orange-400/60 text-orange-300 hover:text-orange-200 text-sm rounded-full transition-all duration-300 hover:scale-105 font-medium">
            <i class="fas fa-search-minus"></i>Lost something? Report it here
        </a>
    </div>
    
    <!-- ══ MISSING ITEMS GRID ══ -->
    <div class="max-w-6xl mx-auto mb-10 fade-in" style="animation-delay:.1s">
        <div class="glass rounded-2xl p-6">
            <!-- Grid header -->
            <div class="flex items-center justify-between mb-6 flex-wrap gap-3">
                <h2 class="text-xl font-bold text-white flex items-center gap-3">
                    <i class="fas fa-search-minus text-orange-400"></i>
                    Recently Reported Missing Items
                </h2>
                <div class="flex items-center gap-3">
                    <span id="itemCountBadge" class="text-sm text-gray-400 bg-white/5 px-3 py-1 rounded-full">
                        <?php echo count($missing_items); ?> item<?php echo count($missing_items)!==1?'s':''; ?>
                    </span>
                    <a href="report_missing.php"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-500/20 hover:bg-orange-500/30 border border-orange-500/30 text-orange-300 text-xs rounded-full transition-all hover:scale-105 font-medium">
                        <i class="fas fa-plus"></i> Report missing item
                    </a>
                </div>
            </div>
            
            <?php if (empty($missing_items)): ?>
            <div class="empty-state">
                <div class="w-20 h-20 bg-white/5 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-box-open text-gray-500 text-3xl"></i>
                </div>
                <h3 class="text-white font-semibold mb-2">No missing items reported yet</h3>
                <p class="text-gray-400 text-sm mb-5">Be the first to report a missing item so finders can help!</p>
                <a href="report_missing.php"
                   class="inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-red-500 text-white font-bold py-2.5 px-6 rounded-xl hover:shadow-lg transition-all hover:scale-105 text-sm">
                    <i class="fas fa-search-minus"></i>Report a Missing Item
                </a>
            </div>
            <?php else: ?>
            <!-- Cards grid — all cards rendered, JS controls visibility -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5" id="cardsGrid">
                <?php foreach ($missing_items as $idx => $item):
                    $cat      = $item['category'] ?? '';
                    $hasPhoto = !empty($item['image_path']) && file_exists($item['image_path']);
                    $imgSrc   = $hasPhoto ? htmlspecialchars($item['image_path']) : getCatImg($cat, $cat_images);
                    $col      = getCatColor($cat, $cat_colors);
                ?>
                <div class="item-card" data-index="<?php echo $idx; ?>" data-item-id="<?php echo htmlspecialchars($item['id']); ?>">
                    <div class="card-img">
                        <img src="<?php echo $imgSrc; ?>"
                             alt="<?php echo htmlspecialchars($item['item_name']); ?>"
                             loading="lazy"
                             onerror="this.src='https://images.unsplash.com/photo-1586769852836-bc069f19e1b6?w=600&q=80'">
                        <?php if ($hasPhoto): ?>
                        <div class="badge-photo"><i class="fas fa-camera" style="font-size:.52rem"></i> Owner Photo</div>
                        <?php else: ?>
                        <div class="badge-default"><i class="fas fa-image" style="font-size:.52rem"></i> Category Photo</div>
                        <?php endif; ?>
                        <div class="badge-status"><i class="fas fa-exclamation-circle mr-1" style="font-size:.55rem"></i>Missing</div>
                    </div>
                    <div class="card-body">
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="font-semibold text-white text-sm leading-snug"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                            <?php if (!empty($cat)): ?>
                            <span class="flex-shrink-0 px-2 py-0.5 text-xs rounded-full"
                                  style="background:<?php echo $col['c1']; ?>28;border:1px solid <?php echo $col['c1']; ?>55;color:<?php echo $col['lbl']; ?>">
                                <?php echo htmlspecialchars($cat); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        <p class="text-gray-400 text-xs leading-relaxed flex-1 line-clamp-2 mb-3"><?php echo htmlspecialchars($item['description']); ?></p>
                        <div class="space-y-1 text-xs mb-3">
                            <?php if (!empty($item['location_found'])): ?>
                            <div class="flex items-center gap-2 text-gray-400">
                                <i class="fas fa-map-marker-alt text-orange-400 w-3 text-center flex-shrink:0"></i>
                                <?php echo htmlspecialchars($item['location_found']); ?>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($item['date_reported'])): ?>
                            <div class="flex items-center gap-2 text-gray-400">
                                <i class="fas fa-calendar text-orange-400 w-3 text-center flex-shrink:0"></i>
                                <?php echo date('M j, Y', strtotime($item['date_reported'])); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="pt-2 border-t border-white/10 flex items-center justify-between">
                            <span class="text-xs text-gray-600">#<?php echo $item['id']; ?></span>
                            <button
                                onclick="openModal(
                                    <?php echo (int)$item['id']; ?>,
                                    <?php echo htmlspecialchars(json_encode($item['item_name'])); ?>,
                                    <?php echo htmlspecialchars(json_encode($cat)); ?>,
                                    <?php echo htmlspecialchars(json_encode($item['description'])); ?>,
                                    <?php echo htmlspecialchars(json_encode($item['location_found'] ?? '')); ?>,
                                    <?php echo htmlspecialchars(json_encode($hasPhoto ? $item['image_path'] : getCatImg($cat, $cat_images))); ?>
                                )"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-500/20 hover:bg-green-500/30 border border-green-500/30 hover:border-green-400/60 text-green-300 hover:text-green-200 text-xs rounded-full transition-all duration-300 hover:scale-105 font-medium">
                                <i class="fas fa-check-circle"></i>I found this!
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- ══ PAGINATION BAR ══ -->
            <div id="paginationWrap" class="mt-8 pt-5 border-t border-white/10">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-3 mb-4">
                    <p id="pgInfo" class="text-xs text-gray-400"></p>
                    <div class="flex items-center gap-2 text-xs text-gray-400">
                        <span>Show</span>
                        <select id="pgSize" onchange="setPageSize(this.value)"
                                class="bg-white/8 border border-white/15 rounded-lg px-2 py-1 text-white text-xs focus:outline-none focus:ring-1 focus:ring-green-500/50 cursor-pointer">
                            <option value="6" selected>6</option>
                            <option value="9">9</option>
                            <option value="12">12</option>
                            <option value="24">24</option>
                        </select>
                        <span>per page</span>
                    </div>
                </div>
                <div class="flex items-center justify-center gap-1.5 flex-wrap" id="pgButtons"></div>
            </div>
            <?php endif; ?>
            
            <!-- Footer CTA -->
            <div class="mt-7 pt-5 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-sm text-gray-400 flex items-center gap-2">
                    <i class="fas fa-info-circle text-green-400"></i>
                    Found something that isn't listed above?
                </p>
                <button onclick="openModal(null,'','','','','https://images.unsplash.com/photo-1586769852836-bc069f19e1b6?w=600&q=80')"
                        class="bg-gradient-to-r from-green-500 to-emerald-500 text-white font-bold py-2.5 px-7 rounded-xl hover:shadow-lg hover:shadow-green-500/25 transition-all duration-300 hover:scale-105 text-sm">
                    <i class="fas fa-plus-circle mr-2"></i>Report a Different Found Item
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══ REPORT FORM MODAL ══ -->
<div id="modalOverlay" onclick="handleOverlayClick(event)">
    <div id="modalBox">
        <button class="modal-close" onclick="closeModal()" title="Close"><i class="fas fa-times text-sm"></i></button>
        <div class="flex items-center gap-4 mb-5">
            <div class="w-12 h-12 bg-gradient-to-br from-green-500 to-emerald-500 rounded-full flex items-center justify-center flex-shrink-0">
                <i class="fas fa-hand-holding-heart text-white text-lg"></i>
            </div>
            <div>
                <h2 class="text-xl font-bold text-white" id="modalTitle">Report Found Item</h2>
                <p class="text-gray-400 text-sm" id="modalSubtitle">Fill in the details below</p>
            </div>
        </div>
        
        <div id="matchBanner" class="hidden mb-5 rounded-xl p-4" style="background:rgba(16,185,129,.07);border:1px solid rgba(16,185,129,.22)">
            <div class="flex items-center gap-4">
                <div id="matchThumbBox"><img id="matchThumbImg" src="" alt=""></div>
                <div>
                    <p class="text-green-300 text-sm font-semibold">Reporting match for: <span id="matchItemName" class="text-white"></span></p>
                    <p class="text-gray-400 text-xs mt-0.5">Form pre-filled — update any details if needed.</p>
                </div>
            </div>
        </div>
        
        <!-- Inline validation banner - always inside the modal, no z-index issues -->
        <div id="valBanner">
            <div class="val-banner-icon">
                <i class="fas fa-exclamation-triangle text-white" style="font-size:.75rem"></i>
            </div>
            <div class="val-banner-body">
                <div class="val-banner-title" id="valBannerTitle">Required Field Missing</div>
                <div class="val-banner-msg" id="valBannerMsg">Please fill in all required fields.</div>
            </div>
            <button type="button" class="val-banner-close" onclick="hideValBanner()">
                <i class="fas fa-times" style="font-size:.65rem"></i>
            </button>
        </div>
        
        <form method="POST" action="report_found.php" enctype="multipart/form-data" class="space-y-5">
            <input type="hidden" name="original_missing_id" id="originalMissingId" value="">
            
            <!-- Found Item Details -->
            <div class="bg-gray-800/50 rounded-xl p-5 border border-gray-700">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                    <i class="fas fa-plus-circle mr-2 text-green-400"></i>
                    Found Item Details
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-box mr-2 text-green-400"></i>Item Name <span class="text-red-400">*</span></label>
                        <input type="text" name="item_name" id="modalItemName" required class="inp" placeholder="e.g., iPhone 13, Wallet, Keys">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-tag mr-2 text-green-400"></i>Category</label>
                        <select name="category" id="modalCategory" class="inp">
                            <option value="">Select category…</option>
                            <option value="Electronics">Electronics</option>
                            <option value="Jewelry">Jewelry</option>
                            <option value="Clothing">Clothing</option>
                            <option value="Documents">Documents</option>
                            <option value="Keys">Keys</option>
                            <option value="Wallet/Purse">Wallet / Purse</option>
                            <option value="Books">Books</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-align-left mr-2 text-green-400"></i>Description <span class="text-red-400">*</span></label>
                    <textarea name="description" id="modalDescription" required rows="3" class="inp resize-none" placeholder="Color, brand, condition, distinguishing features…"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-map-marker-alt mr-2 text-green-400"></i>Found Location <span class="text-red-400">*</span></label>
                        <input type="text" name="location" id="modalLocation" required class="inp" placeholder="e.g., Library, Cafeteria, Room 203">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-calendar mr-2 text-green-400"></i>Date Found</label>
                        <input type="date" name="date_found" class="inp" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
            </div>
            
            <!-- Finder Information -->
            <div class="bg-gray-800/50 rounded-xl p-5 border border-gray-700">
                <h3 class="text-lg font-semibold text-white mb-4 flex items-center">
                    <i class="fas fa-user-check mr-2 text-green-400"></i>
                    Your Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-user mr-2 text-green-400"></i>Your Name <span class="text-red-400">*</span></label>
                        <input type="text" name="finder_name" id="modalFinderName" required class="inp" placeholder="Your full name">
                    </div>
                    <div>
                        <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-phone mr-2 text-green-400"></i>Phone Number <span class="text-red-400">*</span></label>
                        <input type="text" name="finder_contact" id="modalFinderPhone" required class="inp" placeholder="e.g., +1 234 567 890">
                    </div>
                </div>
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5"><i class="fas fa-envelope mr-2 text-green-400"></i>Email Address <span class="text-red-400">*</span></label>
                    <input type="email" name="finder_email" id="modalEmail" required class="inp" placeholder="your@email.com">
                </div>
                <div>
                    <label class="block text-gray-200 text-sm font-semibold mb-1.5">
                        <i class="fas fa-camera mr-2 text-green-400"></i>Item Photo
                        <span class="text-gray-500 font-normal ml-1 text-xs">(Optional)</span>
                    </label>
                    <div class="upload-zone" id="uploadZone"
                         onclick="document.getElementById('fileInput').click()"
                         ondragover="event.preventDefault();this.classList.add('drag-over')"
                         ondragleave="this.classList.remove('drag-over')"
                         ondrop="handleDrop(event)">
                        <i class="fas fa-cloud-upload-alt text-green-400 text-2xl mb-2 block pointer-events-none"></i>
                        <p class="text-gray-300 text-sm pointer-events-none">Click to upload or drag &amp; drop</p>
                        <p class="text-gray-500 text-xs mt-1 pointer-events-none">PNG · JPG · WEBP — max 5 MB</p>
                        <input type="file" name="item_image" id="fileInput" accept="image/*" class="hidden" onchange="previewImage(this)">
                    </div>
                    <div id="previewWrap" class="mt-3 relative">
                        <img id="imgPreview" src="" alt="Preview">
                        <button type="button" onclick="clearPreview()"
                                class="absolute top-2 right-2 w-7 h-7 rounded-full bg-red-500/70 hover:bg-red-500 text-white flex items-center justify-center transition-all">
                            <i class="fas fa-times text-xs pointer-events-none"></i>
                        </button>
                        <p class="text-xs text-gray-400 mt-1.5 flex items-center gap-1.5">
                            <i class="fas fa-check-circle text-green-400"></i>
                            <span id="previewFileName"></span>
                        </p>
                    </div>
                </div>
                <div class="bg-blue-500/10 border border-blue-500/20 rounded-xl p-4 flex items-start gap-3">
                    <i class="fas fa-info-circle text-blue-400 mt-0.5 flex-shrink-0"></i>
                    <p class="text-xs text-blue-300 leading-relaxed">Keep the item safe until the owner claims it. We'll contact you when someone reports a matching item.</p>
                </div>
                <div class="flex items-center justify-between pt-1">
                    <button type="button" onclick="handleSubmit()" class="bg-gradient-to-r from-green-500 to-emerald-500 text-white font-bold py-3 px-7 rounded-xl hover:shadow-lg hover:shadow-green-500/30 transition-all duration-300 hover:scale-105">
                        <i class="fas fa-hand-holding-heart mr-2"></i>Submit Report
                    </button>
                    <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-white transition text-sm">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Validation handled inline inside #modalBox -->

<!-- ══ SUCCESS CONFIRMATION MODAL ══ -->
<?php if ($success): ?>
<div id="successModal" class="active">
    <div id="successModalBox">
        <!-- Confetti dots (JS will animate them) -->
        <div id="confettiContainer"></div>
        
        <!-- Animated icon -->
        <div class="success-icon-ring">
            <div class="ring"></div>
            <div class="ring-2"></div>
            <div class="success-icon-inner">
                <svg viewBox="0 0 24 24">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>
        </div>
        
        <h3 class="success-title">
            <?php echo strpos($success, 'marked as found') !== false ? '🎉 Item Matched!' : '✅ Report Submitted!'; ?>
        </h3>
        <p class="success-subtitle"><?php echo htmlspecialchars($success); ?></p>
        
        <!-- Summary card -->
        <div class="success-summary">
            <div class="sum-row">
                <i class="fas fa-clock"></i>
                <span><span class="sum-label">Submitted:</span><?php echo date('F j, Y · g:i A'); ?></span>
            </div>
            <?php if (!empty($_POST['item_name'])): ?>
            <div class="sum-row">
                <i class="fas fa-box"></i>
                <span><span class="sum-label">Item:</span><?php echo htmlspecialchars($_POST['item_name']); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($_POST['location'])): ?>
            <div class="sum-row">
                <i class="fas fa-map-marker-alt"></i>
                <span><span class="sum-label">Found at:</span><?php echo htmlspecialchars($_POST['location']); ?></span>
            </div>
            <?php endif; ?>
            <?php if (!empty($_POST['finder_name'])): ?>
            <div class="sum-row">
                <i class="fas fa-user-check"></i>
                <span><span class="sum-label">Reported by:</span><?php echo htmlspecialchars($_POST['finder_name']); ?></span>
            </div>
            <?php endif; ?>
            <div class="sum-row">
                <i class="fas fa-envelope"></i>
                <span><span class="sum-label">Owner notified via email</span></span>
            </div>
        </div>
        
        <button class="success-btn" onclick="closeSuccessModal()">
            <i class="fas fa-thumbs-up"></i>
            Done — Back to Listings
        </button>
    </div>
</div>
<?php endif; ?>

<script>
/* ═══════════════════════════════════════════════════════
PAGINATION
═══════════════════════════════════════════════════════ */
const cards      = Array.from(document.querySelectorAll('#cardsGrid .item-card'));
const totalItems = cards.length;
let currentPage  = 1;
let pageSize     = 6;

function setPageSize(val) {
    pageSize    = parseInt(val);
    currentPage = 1;
    renderPage();
}

function goToPage(page) {
    currentPage = page;
    renderPage();
    document.getElementById('cardsGrid').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderPage() {
    const totalPages = Math.ceil(totalItems / pageSize);
    const start      = (currentPage - 1) * pageSize;
    const end        = start + pageSize;
    
    cards.forEach((card, i) => {
        card.setAttribute('data-hidden', (i < start || i >= end) ? 'true' : 'false');
        if (i >= start && i < end) {
            card.style.animationDelay = ((i - start) * 0.06) + 's';
            card.style.animation = 'none';
            card.offsetHeight;
            card.style.animation = '';
        }
    });
    
    const showing_from = Math.min(start + 1, totalItems);
    const showing_to   = Math.min(end, totalItems);
    document.getElementById('pgInfo').textContent =
        `Showing ${showing_from}–${showing_to} of ${totalItems} items`;
    
    buildButtons(totalPages);
    document.getElementById('paginationWrap').style.display =
        (totalPages <= 1) ? 'none' : 'block';
}

function buildButtons(totalPages) {
    const wrap = document.getElementById('pgButtons');
    wrap.innerHTML = '';
    
    function btn(label, page, extraClass = '') {
        const b = document.createElement('button');
        b.className = 'pg-btn ' + extraClass;
        b.innerHTML = label;
        if (page !== null) b.onclick = () => goToPage(page);
        wrap.appendChild(b);
    }
    
    btn('<i class="fas fa-chevron-left text-xs"></i>', currentPage - 1,
        currentPage === 1 ? 'pg-disabled text-gray-500' : 'text-gray-300');
    
    const pages = new Set();
    pages.add(1);
    pages.add(totalPages);
    for (let p = Math.max(1, currentPage - 1); p <= Math.min(totalPages, currentPage + 1); p++) pages.add(p);
    
    const sorted = [...pages].sort((a, b) => a - b);
    let prev = 0;
    sorted.forEach(p => {
        if (p - prev > 1) btn('…', null, 'pg-ellipsis text-gray-500 text-sm');
        btn(p, p, p === currentPage ? 'pg-active' : 'text-gray-300');
        prev = p;
    });
    
    btn('<i class="fas fa-chevron-right text-xs"></i>', currentPage + 1,
        currentPage === totalPages ? 'pg-disabled text-gray-500' : 'text-gray-300');
}

if (totalItems > 0) renderPage();

/* ═══════════════════════════════════════════════════════
INLINE VALIDATION BANNER (inside the modal — no z-index issues)
═══════════════════════════════════════════════════════ */
const ALL_FIELDS = ['modalItemName','modalDescription','modalLocation','modalFinderName','modalFinderPhone','modalEmail'];
let validationTimeout = null;

function showValBanner(title, message, fieldId) {
    if (validationTimeout) clearTimeout(validationTimeout);
    
    const banner = document.getElementById('valBanner');
    document.getElementById('valBannerTitle').textContent = title;
    document.getElementById('valBannerMsg').textContent   = message;
    
    ALL_FIELDS.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('inp-error');
    });
    
    if (fieldId) {
        const el = document.getElementById(fieldId);
        if (el) {
            el.classList.add('inp-error');
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            setTimeout(() => el.focus(), 350);
        }
    }
    
    if (banner.classList.contains('show')) {
        banner.classList.remove('shake');
        void banner.offsetWidth;
        banner.classList.add('shake');
    } else {
        banner.classList.add('show');
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function hideValBanner() {
    if (validationTimeout) clearTimeout(validationTimeout);
    const banner = document.getElementById('valBanner');
    banner.classList.remove('show', 'shake');
    ALL_FIELDS.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.remove('inp-error');
    });
}

function handleSubmit() {
    if (validateForm()) {
        const form = document.querySelector('#modalBox form');
        if (form) form.submit();
    }
}

function validateForm() {
    const fields = [
        { id: 'modalItemName',    label: 'Item Name'     },
        { id: 'modalDescription', label: 'Description'   },
        { id: 'modalLocation',    label: 'Found Location' },
        { id: 'modalFinderName',  label: 'Your Name'     },
        { id: 'modalFinderPhone', label: 'Phone Number'  },
        { id: 'modalEmail',       label: 'Email Address' },
    ];
    
    for (const f of fields) {
        const val = (document.getElementById(f.id)?.value || '').trim();
        if (!val) {
            showValBanner('Required Field Missing', `${f.label} is required. Please fill it in before submitting.`, f.id);
            return false;
        }
    }
    
    const emailVal = (document.getElementById('modalEmail')?.value || '').trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
        showValBanner('Invalid Email', 'Please enter a valid email address (e.g. you@example.com).', 'modalEmail');
        return false;
    }
    
    const lengthChecks = [
        { id:'modalItemName',    label:'Item Name',      max:100 },
        { id:'modalDescription', label:'Description',    max:500 },
        { id:'modalLocation',    label:'Found Location', max:200 },
        { id:'modalFinderName',  label:'Your Name',      max:100 },
        { id:'modalFinderPhone', label:'Phone Number',   max:100 },
        { id:'modalEmail',       label:'Email Address',  max:100 },
    ];
    for (const c of lengthChecks) {
        const el = document.getElementById(c.id);
        if (el && el.value.trim().length > c.max) {
            showValBanner('Input Too Long', `${c.label} must be less than ${c.max} characters.`, c.id);
            return false;
        }
    }
    
    hideValBanner();
    return true;
}

/* ═══════════════════════════════════════════════════════
REPORT FORM MODAL
═══════════════════════════════════════════════════════ */
function openModal(itemId, itemName, category, description, location, imageUrl) {
    hideValBanner();
    
    document.getElementById('modalItemName').value     = '';
    document.getElementById('modalCategory').value     = '';
    document.getElementById('modalDescription').value  = '';
    document.getElementById('modalLocation').value     = '';
    document.getElementById('originalMissingId').value = '';
    document.getElementById('modalFinderName').value   = '';
    document.getElementById('modalFinderPhone').value  = '';
    document.getElementById('modalEmail').value        = '';
    
    document.getElementById('modalTitle').textContent    = 'Report Found Item';
    document.getElementById('modalSubtitle').textContent = 'Fill in the details below';
    document.getElementById('matchBanner').classList.add('hidden');
    clearPreview();
    
    if (itemId !== null) {
        document.getElementById('modalItemName').value     = itemName    || '';
        document.getElementById('modalDescription').value  = description || '';
        document.getElementById('modalLocation').value     = location    || '';
        document.getElementById('originalMissingId').value = itemId;
        
        const sel = document.getElementById('modalCategory');
        for (let i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === category) { sel.selectedIndex = i; break; }
        }
        
        document.getElementById('matchItemName').textContent = itemName;
        document.getElementById('matchThumbImg').src         = imageUrl || '';
        document.getElementById('matchBanner').classList.remove('hidden');
        document.getElementById('modalTitle').textContent    = 'I Found This Item!';
        document.getElementById('modalSubtitle').textContent = 'Provide your contact info to return it';
    }
    
    document.getElementById('modalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('modalOverlay').classList.remove('active');
    document.body.style.overflow = '';
    hideValBanner();
}

function handleOverlayClick(e) {
    if (e.target === document.getElementById('modalOverlay')) closeModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

/* ═══════════════════════════════════════════════════════
IMAGE UPLOAD
═══════════════════════════════════════════════════════ */
function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imgPreview').src = e.target.result;
        document.getElementById('previewFileName').textContent = input.files[0].name;
        document.getElementById('previewWrap').classList.add('show');
    };
    reader.readAsDataURL(input.files[0]);
}

function clearPreview() {
    document.getElementById('imgPreview').src = '';
    document.getElementById('previewWrap').classList.remove('show');
    document.getElementById('previewFileName').textContent = '';
    const fi = document.getElementById('fileInput');
    if (fi) fi.value = '';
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

/* ═══════════════════════════════════════════════════════
SUCCESS MODAL — confetti + close + REMOVE ITEM FROM LIST
═══════════════════════════════════════════════════════ */
function closeSuccessModal() {
    const modal = document.getElementById('successModal');
    modal.style.transition = 'opacity .3s ease-out';
    modal.style.opacity    = '0';
    setTimeout(() => {
        modal.classList.remove('active');
        modal.style.opacity = '';
        document.body.style.overflow = '';
        closeModal();
    }, 300);
}

// Launch confetti on page load if success modal is open
window.addEventListener('DOMContentLoaded', () => {
    const successModal = document.getElementById('successModal');
    if (successModal && successModal.classList.contains('active')) {
        document.body.style.overflow = 'hidden';
        spawnConfetti();
        
        // Remove the matched item from the list after success
        <?php if ($success_item_id): ?>
        setTimeout(() => {
            removeItemFromList(<?php echo (int)$success_item_id; ?>);
        }, 1500);
        <?php endif; ?>
    }
    
    // Handle stored form errors
    <?php if (!empty($error) && !empty($form_data)): ?>
    let isRestoring = true;
    validationTimeout = setTimeout(() => {
        if (isRestoring) {
            openModal(
                <?php echo !empty($form_data['original_missing_id']) ? $form_data['original_missing_id'] : 'null'; ?>,
                <?php echo htmlspecialchars(json_encode($form_data['item_name'] ?? '')); ?>,
                <?php echo htmlspecialchars(json_encode($form_data['category'] ?? '')); ?>,
                <?php echo htmlspecialchars(json_encode($form_data['description'] ?? '')); ?>,
                <?php echo htmlspecialchars(json_encode($form_data['location'] ?? '')); ?>,
                ''
            );
            document.getElementById('modalFinderName').value = <?php echo htmlspecialchars(json_encode($form_data['finder_name'] ?? '')); ?>;
            document.getElementById('modalFinderPhone').value = <?php echo htmlspecialchars(json_encode($form_data['finder_contact'] ?? '')); ?>;
            document.getElementById('modalEmail').value = <?php echo htmlspecialchars(json_encode($form_data['finder_email'] ?? '')); ?>;
            
            showValBanner('Form Error', '<?php echo htmlspecialchars($error); ?>', null);
            isRestoring = false;
        }
    }, 100);
    <?php endif; ?>
});

// NEW FUNCTION: Remove item from the list after successful submission
function removeItemFromList(itemId) {
    const card = document.querySelector(`.item-card[data-item-id="${itemId}"]`);
    if (card) {
        card.classList.add('removing');
        
        setTimeout(() => {
            card.remove();
            
            const newCards = Array.from(document.querySelectorAll('#cardsGrid .item-card'));
            if (newCards.length > 0) {
                currentPage = 1;
                pageSize = parseInt(document.getElementById('pgSize')?.value || 6);
                
                const totalPages = Math.ceil(newCards.length / pageSize);
                const start = 0;
                const end = Math.min(pageSize, newCards.length);
                
                newCards.forEach((c, i) => {
                    c.setAttribute('data-hidden', (i < start || i >= end) ? 'true' : 'false');
                    if (i >= start && i < end) {
                        c.style.animationDelay = (i * 0.06) + 's';
                        c.style.animation = 'none';
                        c.offsetHeight;
                        c.style.animation = '';
                    }
                });
                
                const badge = document.getElementById('itemCountBadge');
                if (badge) {
                    badge.textContent = `${newCards.length} item${newCards.length !== 1 ? 's' : ''}`;
                }
                
                document.getElementById('pgInfo').textContent =
                    `Showing 1–${end} of ${newCards.length} items`;
                
                const wrap = document.getElementById('pgButtons');
                if (wrap) {
                    wrap.innerHTML = '';
                    function btn(label, page, extraClass = '') {
                        const b = document.createElement('button');
                        b.className = 'pg-btn ' + extraClass;
                        b.innerHTML = label;
                        if (page !== null) b.onclick = () => goToPage(page);
                        wrap.appendChild(b);
                    }
                    btn('<i class="fas fa-chevron-left text-xs"></i>', 0, 'pg-disabled text-gray-500');
                    if (totalPages > 0) btn(1, 1, 'pg-active');
                    btn('<i class="fas fa-chevron-right text-xs"></i>', totalPages > 1 ? 2 : null,
                        totalPages <= 1 ? 'pg-disabled text-gray-500' : 'text-gray-300');
                }
            } else {
                const grid = document.getElementById('cardsGrid');
                const pagination = document.getElementById('paginationWrap');
                const badge = document.getElementById('itemCountBadge');
                
                if (grid) grid.innerHTML = '';
                if (pagination) pagination.style.display = 'none';
                if (badge) badge.textContent = '0 items';
            }
        }, 400);
    }
}

function spawnConfetti() {
    const container = document.getElementById('confettiContainer');
    if (!container) return;
    const colors = ['#10b981','#34d399','#6ee7b7','#fbbf24','#f59e0b','#a78bfa','#60a5fa','#f472b6'];
    for (let i = 0; i < 18; i++) {
        const dot = document.createElement('div');
        dot.className = 'confetti-dot';
        const size = Math.random() * 8 + 4;
        dot.style.cssText = `
            width:${size}px; height:${size}px;
            background:${colors[Math.floor(Math.random() * colors.length)]};
            left:${Math.random() * 100}%;
            top:${Math.random() * 30}%;
            border-radius:${Math.random() > .5 ? '50%' : '2px'};
            animation-delay:${Math.random() * 0.5}s;
            animation-duration:${1.0 + Math.random() * 0.8}s;
        `;
        container.appendChild(dot);
        setTimeout(() => dot.remove(), 2000);
    }
}
</script>
</body>
</html>