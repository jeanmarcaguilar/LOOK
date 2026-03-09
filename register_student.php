<?php
require 'auth_helper.php';
requireRole('admin');
require 'db_connect.php';
require 'otp_helper_gmail.php';
require 'qr_generator_ultimate.php';

$success = '';
$error   = '';

/**
 * Send QR code via email to student.
 * generateUltimateQRCode() returns ['data' => base64_encoded_string, 'filename' => ..., 'method' => ...]
 * PHPMailer's addStringAttachment() needs RAW binary, so we base64_decode() first.
 */
function sendQREmail($email, $qr_url, $qr_token, $full_name, $student_id) {
    $_SESSION['qr_display'] = [
        'email'      => $email,
        'name'       => $full_name,
        'student_id' => $student_id,
        'qr_url'     => $qr_url,
        'qr_token'   => $qr_token,
        'time'       => date('Y-m-d H:i:s')
    ];

    // generateUltimateQRCode returns base64-encoded data
    $qr_result = generateUltimateQRCode($qr_url, 400);

    // Decode to raw binary so the attachment is a proper PNG file
    $qr_raw_binary = $qr_result ? base64_decode($qr_result['data']) : null;
    $qr_filename   = $qr_result ? $qr_result['filename'] : ('QR_Code_' . date('Y-m-d_H-i-s') . '.png');

    error_log("LOOK QR: method=" . ($qr_result['method'] ?? 'none')
        . " encoded_size=" . ($qr_result ? strlen($qr_result['data']) : 0)
        . " decoded_size=" . ($qr_raw_binary ? strlen($qr_raw_binary) : 0) . " bytes");

    $html_body = "
    <html><head><title>LOOK System - QR Code Registration</title></head>
    <body style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); margin: 0; padding: 30px 20px; min-height: 100vh;'>
      <div style='max-width: 600px; margin: 0 auto; background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,.2); border-radius: 1.5rem; overflow: hidden; box-shadow: 0 25px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.1);'>
        <div style='background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; padding: 40px 30px; text-align: center; position: relative; overflow: hidden;'>
          <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);'></div>
          <div style='position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 120px; height: 120px; background: radial-gradient(circle,rgba(255,255,255,.1) 0%,transparent 70%); border-radius: 50%; animation: pulse 3s ease-in-out infinite;'></div>
          <h1 style='margin: 0; font-size: 36px; font-weight: 700; letter-spacing: 2px; position: relative; z-index: 10;'>LOOK</h1>
          <p style='margin: 8px 0 0 0; opacity: 0.9; font-size: 14px; text-transform: uppercase; letter-spacing: 3px; position: relative; z-index: 10;'>Lost Object Observation Kit</p>
        </div>
        
        <div style='padding: 40px 30px; position: relative;'>
          <div style='text-align: center; margin-bottom: 30px;'>
            <div style='display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px;'>
              <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-right: 15px;'></div>
              <span style='color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;'>QR Code Registration</span>
              <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-left: 15px;'></div>
            </div>
          </div>
          
          <h2 style='color: #fff; margin-bottom: 20px; font-size: 24px; font-weight: 600; text-align: center;'>Registration Successful!</h2>
          <p style='color: rgba(255,255,255,.8); font-size: 16px; line-height: 1.6; margin-bottom: 30px; text-align: center;'>
            Dear {$full_name},<br><br>
            You have been successfully registered in the LOOK System.
            Your QR code is <strong style='color: #3B82F6;'>attached to this email as a PNG image file</strong>.
          </p>

          <div style='background: linear-gradient(135deg,rgba(34,197,94,.15) 0%,rgba(34,197,94,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(34,197,94,.3); border-radius: 0.75rem; padding: 20px; margin: 20px 0; position: relative;'>
            <div style='display: flex; align-items: center;'>
              <div style='width: 40px; height: 40px; background: rgba(34,197,94,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0;'>
                <i class='fas fa-qrcode' style='color: #22c55e; font-size: 18px;'></i>
              </div>
              <div>
                <p style='margin: 0; color: #22c55e; font-size: 14px; font-weight: 600; margin-bottom: 5px;'>
                  QR Code PNG Attached
                </p>
                <p style='margin: 0; color: rgba(34,197,94,.9); font-size: 13px; line-height: 1.5;'>
                  Open the <strong>.png attachment</strong> on any device to view, save to your gallery, or print it.
                </p>
              </div>
            </div>
          </div>

          <div style='background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 2px solid rgba(255,255,255,.2); border-radius: 1rem; padding: 25px; margin: 25px 0; position: relative; overflow: hidden;'>
            <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);'></div>
            <p style='margin: 0 0 15px 0; color: rgba(255,255,255,.9); font-size: 14px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600; position: relative; z-index: 10; text-align: center;'>Student Information</p>
            
            <div style='display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;'>
              <div style='background: rgba(255,255,255,.05); border-radius: 0.5rem; padding: 12px;'>
                <p style='margin: 0 0 5px 0; color: rgba(255,255,255,.7); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;'>Student ID</p>
                <p style='margin: 0; color: #fff; font-size: 14px; font-weight: 600;'>{$student_id}</p>
              </div>
              <div style='background: rgba(255,255,255,.05); border-radius: 0.5rem; padding: 12px;'>
                <p style='margin: 0 0 5px 0; color: rgba(255,255,255,.7); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;'>Full Name</p>
                <p style='margin: 0; color: #fff; font-size: 14px; font-weight: 600;'>{$full_name}</p>
              </div>
            </div>
            
            <div style='background: rgba(255,255,255,.05); border-radius: 0.5rem; padding: 12px; margin-bottom: 15px;'>
              <p style='margin: 0 0 5px 0; color: rgba(255,255,255,.7); font-size: 11px; text-transform: uppercase; letter-spacing: 1px;'>Email Address</p>
              <p style='margin: 0; color: #fff; font-size: 14px; font-weight: 600;'>{$email}</p>
            </div>
            
            <div style='background: rgba(59,130,246,.1); border: 1px solid rgba(59,130,246,.3); border-radius: 0.5rem; padding: 15px; margin-top: 20px; position: relative; z-index: 10;'>
              <p style='margin: 0 0 8px 0; color: rgba(255,255,255,.9); font-size: 11px; text-transform: uppercase; letter-spacing: 1px; text-align: center;'>QR Code Token</p>
              <div style='font-size: 13px; font-weight: 700; color: #3B82F6; font-family: \"Courier New\", monospace; background: rgba(0,0,0,.2); padding: 10px; border-radius: 0.5rem; word-break: break-all; text-align: center; letter-spacing: 1px;'>{$qr_token}</div>
            </div>
            
            <div style='background: linear-gradient(135deg,rgba(59,130,246,.15) 0%,rgba(59,130,246,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(59,130,246,.3); border-radius: 0.5rem; padding: 15px; margin-top: 15px; position: relative;'>
              <div style='display: flex; align-items: center;'>
                <div style='width: 32px; height: 32px; background: rgba(59,130,246,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px; flex-shrink: 0;'>
                  <i class='fas fa-link' style='color: #3B82F6; font-size: 14px;'></i>
                </div>
                <div style='flex: 1; min-width: 0;'>
                  <p style='margin: 0 0 5px 0; color: #3B82F6; font-size: 12px; font-weight: 600;'>QR URL</p>
                  <a href='{$qr_url}' style='color: rgba(255,255,255,.9); font-size: 12px; word-break: break-all; text-decoration: none; transition: color 0.2s;' onmouseover='this.style.color=\"#3B82F6\"' onmouseout='this.style.color=\"rgba(255,255,255,.9)\"'>{$qr_url}</a>
                </div>
              </div>
            </div>
          </div>

          <div style='background: linear-gradient(135deg,rgba(251,191,36,.15) 0%,rgba(251,191,36,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(251,191,36,.3); border-radius: 0.75rem; padding: 20px; margin: 20px 0; position: relative;'>
            <div style='display: flex; align-items: center; margin-bottom: 15px;'>
              <div style='width: 40px; height: 40px; background: rgba(251,191,36,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0;'>
                <i class='fas fa-mobile-alt' style='color: #fbbf24; font-size: 18px;'></i>
              </div>
              <div>
                <p style='margin: 0; color: #fbbf24; font-size: 14px; font-weight: 600; margin-bottom: 5px;'>
                  What to do with the attached PNG
                </p>
                <p style='margin: 0; color: rgba(251,191,36,.9); font-size: 13px; line-height: 1.5;'>
                  Follow these steps to use your QR code effectively
                </p>
              </div>
            </div>
            <ol style='color: rgba(255,255,255,.8); font-size: 13px; padding-left: 20px; margin: 0; line-height: 1.8;'>
              <li style='margin-bottom: 8px;'><strong style='color: #fbbf24;'>Open</strong> the attached .png file from this email</li>
              <li style='margin-bottom: 8px;'><strong style='color: #fbbf24;'>Save</strong> it to your phone's photo gallery or download to your computer</li>
              <li style='margin-bottom: 8px;'><strong style='color: #fbbf24;'>Print</strong> it out and cut to size</li>
              <li style='margin-bottom: 8px;'><strong style='color: #fbbf24;'>Stick</strong> it on your phone, laptop, bag, notebook, or any valuable item</li>
              <li><strong style='color: #fbbf24;'>If lost</strong>, anyone who finds it can scan the QR to reach you</li>
            </ol>
          </div>

          <div style='background: linear-gradient(135deg,rgba(34,197,94,.15) 0%,rgba(34,197,94,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(34,197,94,.3); border-radius: 0.75rem; padding: 20px; margin: 20px 0; position: relative;'>
            <div style='display: flex; align-items: center;'>
              <div style='width: 40px; height: 40px; background: rgba(34,197,94,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0;'>
                <i class='fas fa-check-circle' style='color: #22c55e; font-size: 18px;'></i>
              </div>
              <div>
                <p style='margin: 0; color: #22c55e; font-size: 14px; font-weight: 600; margin-bottom: 5px;'>
                  Email attachment works on ALL devices
                </p>
                <p style='margin: 0; color: rgba(34,197,94,.9); font-size: 13px; line-height: 1.5;'>
                  Android phones & tablets • iPhones & iPads • Windows & Mac computers • PNG format — tap, save to gallery, print
                </p>
              </div>
            </div>
          </div>
        </div>
        
        <div style='background: linear-gradient(135deg,rgba(0,0,0,.3) 0%,rgba(0,0,0,.1) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 25px 30px; text-align: center; border-top: 1px solid rgba(255,255,255,.1); position: relative;'>
          <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);'></div>
          <p style='margin: 0; color: rgba(255,255,255,.6); font-size: 12px; line-height: 1.5; position: relative; z-index: 10;'>
            © 2024 LOOK System. All rights reserved.<br>
            <span style='color: rgba(255,255,255,.4);'>This is an automated message, please do not reply.</span>
          </p>
        </div>
        <style>
          @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 0.1; }
            50% { transform: scale(1.1); opacity: 0.2; }
          }
        </style>
      </div>
    </body></html>";

    $alt_body = "Dear {$full_name},\n\nYou have been registered in the LOOK System.\n\nStudent ID: {$student_id}\nQR Token: {$qr_token}\nQR URL: {$qr_url}\n\nYour QR code PNG image is attached. Open it, save to your gallery, and print it.\n\nThank you.";

    // ── PHPMailer ──────────────────────────────────────────────────────────
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        try {
            require_once __DIR__ . '/vendor/autoload.php';
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->isSMTP();
                $mail->Host       = 'smtp.gmail.com';
                $mail->SMTPAuth   = true;
                $mail->Username   = 'jeanmarcaguilar829@gmail.com';
                $mail->Password   = 'rlzgyxbnmwunjznf';
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = 587;
                $mail->CharSet    = 'UTF-8';

                $mail->setFrom('jeanmarcaguilar829@gmail.com', 'LOOK System');
                $mail->addAddress($email, $full_name);
                $mail->isHTML(true);
                $mail->Subject = 'LOOK System - Your QR Code (PNG Attached)';
                $mail->Body    = $html_body;
                $mail->AltBody = $alt_body;

                if ($qr_raw_binary) {
                    // Pass RAW binary bytes — PHPMailer will handle base64 encoding internally.
                    // Do NOT pass the already-encoded string here, that causes double encoding
                    // which corrupts the file and makes it "unsupported" on all devices.
                    $mail->addStringAttachment(
                        $qr_raw_binary,  // raw binary PNG bytes
                        $qr_filename,    // e.g. QR_Code_2024-01-01_12-00-00.png
                        'base64',        // PHPMailer encodes it properly
                        'image/png',     // correct MIME type — opens on ALL devices
                        'attachment'
                    );
                    error_log("LOOK: PNG attachment added OK, raw size=" . strlen($qr_raw_binary));
                }

                $mail->send();
                error_log("LOOK: Email sent to {$email}");
                return true;
            }
        } catch (Exception $e) {
            error_log("LOOK PHPMailer Error: " . $e->getMessage());
        }
    }

    // ── Fallback: raw mail() with multipart/mixed ──────────────────────────
    $boundary = 'LOOK_' . md5(uniqid(microtime(), true));
    $headers  = "From: LOOK System <noreply@look.com>\r\n"
              . "Reply-To: noreply@look.com\r\n"
              . "MIME-Version: 1.0\r\n"
              . "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";

    $body  = "--{$boundary}\r\n"
           . "Content-Type: text/html; charset=UTF-8\r\n"
           . "Content-Transfer-Encoding: 7bit\r\n\r\n"
           . $html_body . "\r\n";

    if ($qr_raw_binary) {
        $b64   = chunk_split(base64_encode($qr_raw_binary)); // encode raw binary manually
        $body .= "--{$boundary}\r\n"
               . "Content-Type: image/png; name=\"{$qr_filename}\"\r\n"
               . "Content-Transfer-Encoding: base64\r\n"
               . "Content-Disposition: attachment; filename=\"{$qr_filename}\"\r\n\r\n"
               . $b64 . "\r\n";
    }

    $body .= "--{$boundary}--";
    @mail($email, 'LOOK System - Your QR Code (PNG Attached)', $body, $headers);
    return true;
}

// ── Notifications ──────────────────────────────────────────────────────────
try {
    $unread_count = $pdo->query("SELECT COUNT(*) FROM notifications WHERE user_target='admin@look.com' AND is_read=FALSE")->fetchColumn();
} catch (PDOException $e) { $unread_count = 0; }

try {
    $recent_notifications = $pdo->query("SELECT * FROM notifications WHERE user_target='admin@look.com' ORDER BY created_at DESC LIMIT 5")->fetchAll();
} catch (PDOException $e) { $recent_notifications = []; }

// ── Form POST ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');
    $full_name  = trim($_POST['full_name']  ?? '');
    $course     = trim($_POST['course']     ?? '');
    $email      = trim($_POST['email']      ?? '');
    $phone      = trim($_POST['phone']      ?? '');

    if (empty($student_id) || empty($full_name) || empty($email)) {
        $error = "Student ID, Full Name, and Email are required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM students WHERE student_id_number=?");
            $chk->execute([$student_id]);
            if ($chk->fetch()) {
                $error = "Student ID already exists in the system.";
            } else {
                $qr_token = bin2hex(random_bytes(32));
                $stmt = $pdo->prepare("INSERT INTO students (student_id_number,full_name,course_year,contact_email,contact_phone,qr_token) VALUES(?,?,?,?,?,?)");
                if ($stmt->execute([$student_id, $full_name, $course, $email, $phone, $qr_token])) {
                    $success = "Student registered successfully!";
                    $qr_url  = "http://localhost/LOOK/scan_qr.php?token=" . $qr_token;
                    $qr_data = ['student_id' => $student_id, 'full_name' => $full_name, 'qr_url' => $qr_url, 'qr_token' => $qr_token];
                    sendQREmail($email, $qr_url, $qr_token, $full_name, $student_id);
                } else {
                    $error = "Error registering student. Please try again.";
                }
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - LOOK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
    <style>
        @keyframes fadeIn  { from{opacity:0;transform:translateY(20px)} to{opacity:1;transform:translateY(0)} }
        @keyframes slideIn { from{transform:translateX(-100%)} to{transform:translateX(0)} }
        .fade-in { animation: fadeIn .6s ease-out; }
        .sidebar-item { transition: all .3s cubic-bezier(.4,0,.2,1); }
        .sidebar-item:hover { background:linear-gradient(90deg,rgba(59,130,246,.1) 0%,transparent 100%); border-left:4px solid #3B82F6; padding-left:2rem; }
        .sidebar-item.active { background:linear-gradient(90deg,rgba(59,130,246,.15) 0%,transparent 100%); border-left:4px solid #3B82F6; }
        .mobile-menu-btn { display:none; }
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,.5); backdrop-filter:blur(5px); }
        .modal.show { display:flex; align-items:center; justify-content:center; animation:fadeIn .3s ease-out; }
        .modal-content { background:white; padding:2rem; border-radius:1rem; box-shadow:0 25px 50px -12px rgba(0,0,0,.25); max-width:500px; width:90%; max-height:90vh; overflow-y:auto; position:relative; }
        .modal-header { display:flex; align-items:center; margin-bottom:1.5rem; }
        .modal-icon { width:3rem; height:3rem; border-radius:.75rem; display:flex; align-items:center; justify-content:center; margin-right:1rem; }
        .modal-close { position:absolute; top:1rem; right:1rem; background:none; border:none; font-size:1.5rem; cursor:pointer; color:#6b7280; }
        @media (max-width:768px) {
            .mobile-menu-btn { display:block; }
            .sidebar { transform:translateX(-100%); position:fixed; z-index:50; transition:transform .3s ease; }
            .sidebar.open { transform:translateX(0); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">

<button class="mobile-menu-btn fixed top-4 left-4 z-50 bg-blue-600 text-white p-3 rounded-lg shadow-lg">
    <i class="fas fa-bars text-lg"></i>
</button>

<div class="flex h-screen overflow-hidden">

    <!-- Modal -->
    <div id="validationModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()">&times;</button>
            <div class="modal-header">
                <div id="modalIcon" class="modal-icon"><i id="modalIconEl" class="text-white text-xl"></i></div>
                <div>
                    <h3 id="modalTitle" class="text-xl font-bold text-gray-800"></h3>
                    <p  id="modalMsg"   class="text-gray-600 mt-1"></p>
                </div>
            </div>
            <div class="flex justify-end">
                <button onclick="closeModal()" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded-lg transition">Close</button>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <aside id="sidebar" class="sidebar w-72 bg-gradient-to-b from-gray-900 to-gray-800 text-white shadow-2xl flex flex-col h-screen">
        <div class="p-6 border-b border-gray-700">
            <div class="flex items-center space-x-3">
                <img src="logo.avif" alt="LOOK Logo" class="w-12 h-12 object-contain rounded-lg shadow-lg">
                <div><h1 class="text-2xl font-bold">LOOK</h1><p class="text-xs text-gray-400">Lost Object Observation Kit</p></div>
            </div>
        </div>
        <nav class="flex-1 px-4 py-6 overflow-y-auto">
            <a href="admin_dashboard.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-home w-6 mr-4"></i><span class="font-medium">Dashboard</span></a>
            <a href="register_student.php" class="sidebar-item active flex items-center px-4 py-4 mb-2 rounded-lg text-white"><i class="fas fa-user-plus w-6 mr-4"></i><span class="font-medium">Register Student</span></a>
            <a href="students_list.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-users w-6 mr-4"></i><span class="font-medium">All Students</span></a>
            <a href="manage_items.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-box w-6 mr-4"></i><span class="font-medium">Manage Items</span></a>
            <a href="scan_qr.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-qrcode w-6 mr-4"></i><span class="font-medium">Scan QR Code</span></a>
            <a href="reports.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-chart-bar w-6 mr-4"></i><span class="font-medium">Reports</span></a>
            <a href="notifications.php" class="sidebar-item flex items-center px-4 py-4 mb-2 rounded-lg text-gray-300 hover:text-white relative">
                <i class="fas fa-bell w-6 mr-4"></i><span class="font-medium">Notifications</span>
                <?php if ($unread_count > 0): ?><span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span><?php endif; ?>
            </a>
        </nav>
        <div class="p-6 border-t border-gray-700">
            <div class="flex items-center space-x-3 mb-4 px-4">
                <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-full w-10 h-10 flex items-center justify-center shadow-lg"><i class="fas fa-user text-white text-sm"></i></div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold truncate"><?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                    <p class="text-xs text-gray-400">Admin</p>
                </div>
            </div>
            <a href="logout.php" class="sidebar-item flex items-center px-4 py-3 rounded-lg text-gray-300 hover:text-white"><i class="fas fa-sign-out-alt w-6 mr-4"></i><span class="font-medium">Logout</span></a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-content flex-1 flex flex-col overflow-y-auto">

        <header class="bg-white shadow-lg border-b border-gray-200">
            <div class="px-4 md:px-8 py-6 flex flex-col md:flex-row items-center justify-between">
                <div class="mb-4 md:mb-0">
                    <h2 class="text-3xl font-bold text-gray-800">Student Registration</h2>
                    <p class="text-sm text-gray-600 mt-1">Register new students and generate QR codes</p>
                </div>
                <div class="flex items-center space-x-4">
                    <div class="relative">
                        <button onclick="toggleNotif()" class="relative p-3 text-gray-600 hover:bg-gray-100 rounded-lg transition">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unread_count > 0): ?><span class="absolute top-2 right-2 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span><?php else: ?><span class="absolute top-2 right-2 w-2 h-2 bg-gray-400 rounded-full"></span><?php endif; ?>
                        </button>
                        <div id="notifDrop" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-xl border border-gray-200 z-50">
                            <div class="p-4 border-b border-gray-200 flex items-center justify-between">
                                <h3 class="text-lg font-semibold text-gray-800">Notifications</h3>
                                <?php if ($unread_count > 0): ?><span class="bg-red-500 text-white text-xs px-2 py-1 rounded-full"><?php echo $unread_count; ?> unread</span><?php endif; ?>
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                <?php if (empty($recent_notifications)): ?>
                                    <div class="p-6 text-center text-gray-500"><i class="fas fa-bell-slash text-3xl mb-3"></i><p class="text-sm">No notifications yet</p></div>
                                <?php else: foreach ($recent_notifications as $n): ?>
                                    <div class="p-4 border-b border-gray-100 hover:bg-gray-50 cursor-pointer <?php echo $n['is_read']?'':'bg-blue-50'; ?>" onclick="markRead(<?php echo $n['id']; ?>)">
                                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($n['message']); ?></p>
                                        <p class="text-xs text-gray-500 mt-1"><?php echo date('M j, g:i A', strtotime($n['created_at'])); ?><?php if(!$n['is_read']): ?> <span class="ml-1 px-1 bg-blue-100 text-blue-600 rounded">New</span><?php endif; ?></p>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                            <div class="p-4 border-t border-gray-200"><a href="notifications.php" class="text-blue-600 text-sm font-medium">View All</a></div>
                        </div>
                    </div>
                    <button class="p-3 text-gray-600 hover:bg-gray-100 rounded-lg transition"><i class="fas fa-cog text-lg"></i></button>
                </div>
            </div>
        </header>

        <main class="flex-1 p-4 md:p-8 bg-gray-50">

            <!-- Info Card -->
            <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-100 fade-in">
                <div class="flex items-start space-x-4">
                    <div class="bg-blue-100 rounded-xl p-3"><i class="fas fa-info-circle text-blue-600 text-2xl"></i></div>
                    <div class="flex-1">
                        <h3 class="text-xl font-bold text-gray-800 mb-2">LOOK System - Student Registration</h3>
                        <p class="text-gray-600 mb-4">Lost Object Observation Kit - A dependable solution for recovering lost property</p>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-gray-50 rounded-lg p-3"><i class="fas fa-qrcode text-blue-500 mb-2 block"></i><p class="text-sm font-medium text-gray-700">QR Code Tagging</p></div>
                            <div class="bg-gray-50 rounded-lg p-3"><i class="fas fa-bell text-green-500 mb-2 block"></i><p class="text-sm font-medium text-gray-700">Instant Notifications</p></div>
                            <div class="bg-gray-50 rounded-lg p-3"><i class="fas fa-search text-purple-500 mb-2 block"></i><p class="text-sm font-medium text-gray-700">Efficient Matching</p></div>
                            <div class="bg-gray-50 rounded-lg p-3"><i class="fas fa-shield-alt text-orange-500 mb-2 block"></i><p class="text-sm font-medium text-gray-700">Privacy Protected</p></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

                <!-- Registration Form -->
                <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 fade-in">
                    <div class="flex items-center mb-6">
                        <div class="bg-blue-600 rounded-xl p-3 mr-4"><i class="fas fa-user-plus text-white text-xl"></i></div>
                        <div><h2 class="text-xl font-bold text-gray-800">Register New Student</h2><p class="text-sm text-gray-600">Fill in the student information</p></div>
                    </div>

                    <?php if ($error): ?><script>document.addEventListener('DOMContentLoaded',()=>showModal('error','Validation Error',<?php echo json_encode($error);?>));</script><?php endif; ?>
                    <?php if ($success): ?><script>document.addEventListener('DOMContentLoaded',()=>showModal('success','Registration Successful',<?php echo json_encode($success);?>));</script><?php endif; ?>

                    <?php if (isset($_SESSION['qr_display'])): ?>
                    <div class="bg-blue-50 border border-blue-200 rounded-2xl p-5 mb-6 fade-in">
                        <div class="flex items-center mb-3"><i class="fas fa-envelope mr-3 text-blue-500 text-lg"></i><span class="font-semibold text-blue-800">QR Code Email Sent!</span></div>
                        <div class="text-sm text-gray-700 space-y-1">
                            <p><strong>To:</strong> <?php echo htmlspecialchars($_SESSION['qr_display']['email']); ?></p>
                            <p><strong>Student:</strong> <?php echo htmlspecialchars($_SESSION['qr_display']['name']); ?></p>
                            <p><strong>ID:</strong> <?php echo htmlspecialchars($_SESSION['qr_display']['student_id']); ?></p>
                            <p><strong>Sent:</strong> <?php echo htmlspecialchars($_SESSION['qr_display']['time']); ?></p>
                        </div>
                        <div class="mt-3 bg-green-50 border border-green-200 rounded-lg p-3">
                            <p class="text-sm text-green-700"><i class="fas fa-paperclip mr-1"></i>A <strong>.png image file</strong> is attached — tap it to open on any phone, tablet, or computer.</p>
                        </div>
                    </div>
                    <?php unset($_SESSION['qr_display']); ?>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-id-card mr-2 text-blue-500"></i>Student ID Number *</label>
                                <input type="text" name="student_id" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., 2023-12345" value="<?php echo htmlspecialchars($_POST['student_id']??''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-user mr-2 text-blue-500"></i>Full Name *</label>
                                <input type="text" name="full_name" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="Juan Dela Cruz" value="<?php echo htmlspecialchars($_POST['full_name']??''); ?>">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-graduation-cap mr-2 text-blue-500"></i>Course &amp; Year</label>
                            <input type="text" name="course" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="e.g., BSIT 3rd Year" value="<?php echo htmlspecialchars($_POST['course']??''); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-envelope mr-2 text-blue-500"></i>Email Address *</label>
                            <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="student@school.edu" value="<?php echo htmlspecialchars($_POST['email']??''); ?>">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2"><i class="fas fa-phone mr-2 text-blue-500"></i>Contact Phone</label>
                            <input type="tel" name="phone" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="+63 912 345 6789" value="<?php echo htmlspecialchars($_POST['phone']??''); ?>">
                        </div>
                        <div class="flex justify-end">
                            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded-lg transition">
                                <i class="fas fa-qrcode mr-2"></i>Register &amp; Generate QR Code
                            </button>
                        </div>
                    </form>
                </div>

                <!-- QR Display -->
                <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-100 fade-in">
                    <div class="flex items-center mb-6">
                        <div class="bg-green-600 rounded-xl p-3 mr-4"><i class="fas fa-qrcode text-white text-xl"></i></div>
                        <div><h2 class="text-xl font-bold text-gray-800">QR Code Generation</h2><p class="text-sm text-gray-600">Unique scannable code for student items</p></div>
                    </div>

                    <?php if (isset($qr_data)): ?>
                    <div class="text-center">
                        <div class="bg-green-50 border border-green-200 rounded-2xl p-6 mb-4">
                            <div class="bg-green-500 text-white rounded-xl p-3 inline-block mb-3"><i class="fas fa-check-circle text-2xl"></i></div>
                            <h3 class="text-xl font-bold text-green-800 mb-4">Registration Successful!</h3>
                            <div class="space-y-2 text-left">
                                <div class="flex justify-between items-center bg-white rounded-lg p-3"><span class="font-semibold text-gray-700">Student ID:</span><span><?php echo htmlspecialchars($qr_data['student_id']); ?></span></div>
                                <div class="flex justify-between items-center bg-white rounded-lg p-3"><span class="font-semibold text-gray-700">Name:</span><span><?php echo htmlspecialchars($qr_data['full_name']); ?></span></div>
                                <div class="flex justify-between items-center bg-white rounded-lg p-3"><span class="font-semibold text-gray-700 shrink-0 mr-2">QR Token:</span><span class="text-xs font-mono bg-gray-100 px-2 py-1 rounded break-all"><?php echo htmlspecialchars($qr_data['qr_token']); ?></span></div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="bg-gray-50 rounded-2xl p-4 inline-block border-2 border-gray-200">
                                <canvas id="qrCanvas" width="200" height="200" style="display:none;"></canvas>
                                <img id="qrImage" src="" alt="Student QR Code" class="rounded-lg shadow-md">
                            </div>
                            <p class="text-xs text-gray-500 mt-2"><i class="fas fa-check-circle text-green-500 mr-1"></i>Real scannable QR — works on all QR scanner apps</p>
                        </div>

                        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-4 text-left">
                            <p class="text-sm font-semibold text-blue-800 mb-2"><i class="fas fa-mobile-alt mr-2"></i>Email attachment works on ALL devices:</p>
                            <ul class="text-xs text-blue-700 space-y-1">
                                <li>&#x2705; Android phones &amp; tablets</li>
                                <li>&#x2705; iPhones &amp; iPads</li>
                                <li>&#x2705; Windows &amp; Mac computers</li>
                                <li>&#x2705; PNG format — tap, save to gallery, print</li>
                            </ul>
                        </div>

                        <div class="bg-yellow-50 border border-yellow-200 rounded-2xl p-5 text-left mb-4">
                            <h4 class="font-bold text-yellow-800 mb-2"><i class="fas fa-print mr-2"></i>Instructions for student:</h4>
                            <ul class="text-sm text-yellow-700 space-y-1">
                                <li><i class="fas fa-check-circle mr-2 text-yellow-600"></i>Open email → tap the .png attachment</li>
                                <li><i class="fas fa-check-circle mr-2 text-yellow-600"></i>Save to photo gallery or download to computer</li>
                                <li><i class="fas fa-check-circle mr-2 text-yellow-600"></i>Print and stick on valuable items</li>
                                <li><i class="fas fa-check-circle mr-2 text-yellow-600"></i>Anyone can scan it to identify the owner</li>
                            </ul>
                        </div>

                        <div class="space-y-3">
                            <button onclick="window.print()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 px-6 rounded-lg transition"><i class="fas fa-print mr-2"></i>Print QR Code</button>
                            <button onclick="downloadQR()" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-6 rounded-lg transition"><i class="fas fa-download mr-2"></i>Download QR Code as PNG</button>
                            <a href="register_student.php" class="block w-full bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-6 rounded-lg text-center transition"><i class="fas fa-plus mr-2"></i>Register Another Student</a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center text-gray-500 py-16">
                        <div class="bg-gray-100 rounded-full w-24 h-24 mx-auto mb-6 flex items-center justify-center"><i class="fas fa-qrcode text-4xl text-gray-400"></i></div>
                        <h3 class="text-xl font-semibold text-gray-600 mb-3">QR Code Preview</h3>
                        <p class="text-gray-500 mb-2">QR code will appear here after registration</p>
                        <p class="text-sm text-gray-400">The QR code PNG will also be emailed automatically</p>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </main>
    </div>
</div>

<script>
// Sidebar
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); }
document.querySelector('.mobile-menu-btn').addEventListener('click', toggleSidebar);
document.addEventListener('click', function(e) {
    const sb = document.getElementById('sidebar');
    if (window.innerWidth < 768 && !sb.contains(e.target) && !document.querySelector('.mobile-menu-btn').contains(e.target) && sb.classList.contains('open'))
        sb.classList.remove('open');
});

// Notifications
function toggleNotif() { document.getElementById('notifDrop').classList.toggle('hidden'); }
function markRead(id) {
    const f = document.createElement('form'); f.method='POST'; f.action='notifications.php';
    f.innerHTML=`<input type="hidden" name="notification_id" value="${id}">`;
    document.body.appendChild(f); f.submit();
}
document.addEventListener('click', function(e) {
    const d = document.getElementById('notifDrop');
    if (!d.contains(e.target) && !e.target.closest('[onclick="toggleNotif()"]')) d.classList.add('hidden');
});

// Modal
function showModal(type, title, message) {
    const icon = document.getElementById('modalIcon'), iconEl = document.getElementById('modalIconEl');
    icon.className   = type==='error' ? 'modal-icon bg-red-500'   : 'modal-icon bg-green-500';
    iconEl.className = type==='error' ? 'fas fa-exclamation-circle text-white text-xl' : 'fas fa-check-circle text-white text-xl';
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalMsg').textContent   = message;
    document.getElementById('validationModal').classList.add('show');
}
function closeModal() { document.getElementById('validationModal').classList.remove('show'); }
document.addEventListener('click', e => { if (e.target===document.getElementById('validationModal')) closeModal(); });
document.addEventListener('keydown', e => { if (e.key==='Escape') closeModal(); });

// QR Code (JavaScript-generated, real scannable code for on-screen display + download)
<?php if (isset($qr_data)): ?>
const QR_URL  = <?php echo json_encode($qr_data['qr_url']); ?>;
const QR_NAME = <?php echo json_encode($qr_data['full_name']); ?>;
const QR_ID   = <?php echo json_encode($qr_data['student_id']); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const canvas = document.getElementById('qrCanvas');
    const img    = document.getElementById('qrImage');
    QRCode.toCanvas(canvas, QR_URL, { width:200, margin:2, color:{dark:'#000000',light:'#FFFFFF'} }, function(err) {
        if (err) { console.error(err); return; }
        img.src = canvas.toDataURL('image/png');
    });
});

function downloadQR() {
    const canvas = document.getElementById('qrCanvas');
    QRCode.toCanvas(canvas, QR_URL, { width:500, margin:3, color:{dark:'#000000',light:'#FFFFFF'} }, function(err) {
        if (err) { alert('Error generating QR code.'); return; }
        canvas.toBlob(function(blob) {
            const url = URL.createObjectURL(blob);
            const a   = document.createElement('a');
            a.href     = url;
            a.download = 'QR_Code_' + QR_NAME.replace(/\s+/g,'_') + '_' + QR_ID + '.png';
            document.body.appendChild(a); a.click();
            document.body.removeChild(a); URL.revokeObjectURL(url);
            showToast('QR Code downloaded as PNG — works on all devices!');
        }, 'image/png');
    });
}
<?php else: ?>
function downloadQR() { alert('No QR code available. Please register a student first.'); }
<?php endif; ?>

function showToast(msg) {
    const t = document.createElement('div');
    t.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 flex items-center max-w-sm';
    t.innerHTML = '<i class="fas fa-check-circle mr-2 shrink-0"></i><span>' + msg + '</span>';
    document.body.appendChild(t);
    setTimeout(() => { t.style.transition='opacity .5s'; t.style.opacity='0'; setTimeout(()=>t.remove(),500); }, 3500);
}
</script>
</body>
</html>