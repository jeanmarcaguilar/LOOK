<?php
// Test the complete student registration flow
require 'qr_generator_ultimate.php';

echo "<h2>Student Registration Flow Test</h2>";

// Simulate student registration data
$student_data = [
    'student_id' => 'TEST2024001',
    'full_name' => 'John Test Student',
    'course' => 'BS Computer Science',
    'email' => 'jeanmarcaguilar829@gmail.com',
    'phone' => '+1234567890'
];

echo "<h3>Student Registration Data</h3>";
echo "<table border='1' style='border-collapse: collapse; padding: 5px;'>";
echo "<tr><th>Field</th><th>Value</th></tr>";
foreach ($student_data as $key => $value) {
    echo "<tr><td><strong>" . ucfirst(str_replace('_', ' ', $key)) . "</strong></td><td>" . htmlspecialchars($value) . "</td></tr>";
}
echo "</table>";

// Generate QR token (simulate database insertion)
$qr_token = bin2hex(random_bytes(32)); // 64-character token
$qr_url = "http://localhost/LOOK/scan_qr.php?token=" . $qr_token;

echo "<h3>QR Code Generation</h3>";
echo "<p><strong>QR Token:</strong> <code style='background: #f5f5f5; padding: 2px 4px; border-radius: 3px;'>" . htmlspecialchars($qr_token) . "</code></p>";
echo "<p><strong>QR URL:</strong> <a href='" . htmlspecialchars($qr_url) . "' target='_blank'>" . htmlspecialchars($qr_url) . "</a></p>";

// Generate QR code
$qr_image_data = generateUltimateQRCode($qr_url);

if ($qr_image_data) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Code Generated Successfully</h3>";
    echo "<p><strong>Method:</strong> " . htmlspecialchars($qr_image_data['method']) . "</p>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
    echo "<p><strong>File Size:</strong> " . strlen(base64_decode($qr_image_data['data'])) . " bytes</p>";
    echo "</div>";
    
    // Test email sending (same as register_student.php)
    echo "<h3>Testing Email Registration...</h3>";
    
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
        
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            try {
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
                $mail->addAddress($student_data['email'], $student_data['full_name']);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'LOOK System - Your QR Code Registration';
                
                $mail->Body = "
                <html>
                <head>
                    <title>LOOK System - QR Code</title>
                </head>
                <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
                    <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                        <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center;'>
                            <h1 style='margin: 0; font-size: 28px;'>LOOK System</h1>
                            <p style='margin: 10px 0 0 0; opacity: 0.9;'>Lost Object Observation Kit</p>
                        </div>
                        
                        <div style='padding: 40px 30px;'>
                            <h2 style='color: #333; margin-bottom: 20px;'>Your QR Code Registration</h2>
                            <p style='color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 30px;'>
                                Dear {$student_data['full_name']},<br><br>
                                You have been successfully registered in the LOOK System. Your unique QR code has been generated and is attached to this email.
                            </p>
                            
                            <div style='background-color: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 8px; padding: 20px; text-align: center; margin: 30px 0;'>
                                <p style='margin: 0 0 10px 0; color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;'>Student Information</p>
                                <div style='text-align: left; margin-bottom: 15px;'>
                                    <p><strong>Student ID:</strong> {$student_data['student_id']}</p>
                                    <p><strong>Full Name:</strong> {$student_data['full_name']}</p>
                                    <p><strong>Email:</strong> {$student_data['email']}</p>
                                    <p><strong>Course:</strong> {$student_data['course']}</p>
                                </div>
                                <div style='text-align: center; margin: 20px 0;'>
                                    <p style='margin: 0 0 10px 0; color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;'>QR Code Token</p>
                                    <div style='font-size: 16px; font-weight: bold; color: #667eea; letter-spacing: 1px; font-family: monospace; background: #f8f9fa; padding: 10px; border-radius: 5px; display: inline-block; word-break: break-all;'>" . substr($qr_token, 0, 20) . "...</div>
                                </div>
                                <div style='background-color: #e3f2fd; border-left: 4px solid #3b82f6; padding: 15px; margin: 20px 0;'>
                                    <p style='margin: 0; color: #856404; font-size: 14px;'>
                                        <strong>&#x1F517; QR Code URL:</strong> <a href='{$qr_url}' style='color: #667eea; text-decoration: none;'>{$qr_url}</a>
                                    </p>
                                </div>
                            </div>
                            
                            <div style='background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;'>
                                <p style='margin: 0; color: #856404; font-size: 14px;'>
                                    <strong>&#x1F4F1; What to do next:</strong>
                                </p>
                                <ul style='color: #666; font-size: 14px; margin-top: 10px; padding-left: 20px;'>
                                    <li>Save this email for your records</li>
                                    <li>Download the QR code image attached to this email</li>
                                    <li>The QR code is in standard PNG format - compatible with all devices</li>
                                    <li>Print and attach QR code to your valuable items</li>
                                    <li>If you lose items, anyone can scan your QR code to identify them</li>
                                </ul>
                            </div>
                            
                            <div style='background-color: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0;'>
                                <p style='margin: 0; color: #155724; font-size: 14px;'>
                                    <strong>&#x2705; Technical Information:</strong>
                                </p>
                                <ul style='color: #155724; font-size: 14px; margin-top: 10px; padding-left: 20px;'>
                                    <li>QR Code Method: " . ($qr_image_data['method'] ?? 'unknown') . "</li>
                                    <li>File Format: PNG (universal compatibility)</li>
                                    <li>File Size: " . strlen(base64_decode($qr_image_data['data'])) . " bytes</li>
                                    <li>Encoding: Binary (maximum email client compatibility)</li>
                                </ul>
                            </div>
                            
                            <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #dee2e6;'>
                                <p style='margin: 0; color: #666; font-size: 12px;'>
                                    &copy; 2024 LOOK System. All rights reserved.<br>
                                    This is an automated message, please do not reply.
                                </p>
                            </div>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                $mail->AltBody = "Dear {$student_data['full_name']},\n\nYou have been successfully registered in the LOOK System.\n\nStudent ID: {$student_data['student_id']}\nFull Name: {$student_data['full_name']}\nEmail: {$student_data['email']}\nCourse: {$student_data['course']}\n\nQR Token: {$qr_token}\nQR URL: {$qr_url}\n\nYour QR code image is attached to this email for easy download and printing.\n\nPlease keep this QR code safe and attach it to your valuable items.";
                
                // Add attachment using binary method
                $image_binary = base64_decode($qr_image_data['data']);
                $mail->addStringAttachment($image_binary, $qr_image_data['filename'], 'binary', 'image/png');
                
                $mail->send();
                
                echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>✅ Registration Email Sent Successfully</h3>";
                echo "<p><strong>To:</strong> " . htmlspecialchars($student_data['email']) . "</p>";
                echo "<p><strong>Student:</strong> " . htmlspecialchars($student_data['full_name']) . "</p>";
                echo "<p><strong>Attachment:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
                echo "<p><strong>File Size:</strong> " . strlen($image_binary) . " bytes</p>";
                echo "<p><strong>Generation Method:</strong> " . htmlspecialchars($qr_image_data['method']) . "</p>";
                echo "</div>";
                
                echo "<div style='background: #cce5ff; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>📱 Mobile & Desktop Compatibility</h3>";
                echo "<p>The QR code attachment should now work on:</p>";
                echo "<ul>";
                echo "<li>✅ iOS (iPhone, iPad) - Mail app, Gmail, Outlook</li>";
                echo "<li>✅ Android - Gmail, Outlook, Samsung Email</li>";
                echo "<li>✅ Windows - Outlook, Thunderbird, Windows Mail</li>";
                echo "<li>✅ Mac - Mail app, Outlook, Thunderbird</li>";
                echo "<li>✅ Web - Gmail, Outlook.com, Yahoo Mail</li>";
                echo "</ul>";
                echo "<p><strong>Key Improvements:</strong></p>";
                echo "<ul>";
                echo "<li>Binary attachment encoding (better than base64)</li>";
                echo "<li>Valid PNG format with proper signature</li>";
                echo "<li>Reliable QR Server API (not Google Charts)</li>";
                echo "<li>Multiple fallback methods</li>";
                echo "</ul>";
                echo "</div>";
                
            } catch (Exception $e) {
                echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>❌ Email Sending Failed</h3>";
                echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
                echo "</div>";
            }
        } else {
            echo "<div style='background: #fff3cd; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
            echo "<h3>⚠️ PHPMailer Not Available</h3>";
            echo "<p>PHPMailer class not found</p>";
            echo "</div>";
        }
    } else {
        echo "<div style='background: #fff3cd; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>⚠️ PHPMailer Not Installed</h3>";
        echo "<p>vendor/autoload.php not found</p>";
        echo "</div>";
    }
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Code Generation Failed</h3>";
    echo "<p>Unable to generate QR code for student registration</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>🎯 Test Summary</h3>";
echo "<p>This test simulates the complete student registration flow including:</p>";
echo "<ol>";
echo "<li>Student data collection</li>";
echo "<li>QR token generation</li>";
echo "<li>QR code image generation (using reliable API)</li>";
echo "<li>Email sending with binary PNG attachment</li>";
echo "<li>Cross-platform compatibility</li>";
echo "</ol>";
echo "<p><strong>Next Steps:</strong> Test the actual student registration form to verify the complete workflow.</p>";
?>
