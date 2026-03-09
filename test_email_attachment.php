<?php
// Test email attachment with QR code
require 'qr_generator_final.php';

echo "<h2>Testing Email QR Code Attachment</h2>";

// Test data
$test_email = 'jeanmarcaguilar829@gmail.com';
$test_name = 'Test Student';
$test_id = 'TEST001';
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';
$test_token = 'test1234567890123456789012345678901234567';

// Generate QR code
$qr_image_data = generateFixedQRCode($test_url);

if ($qr_image_data) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Code Generated</h3>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
    echo "<p><strong>Base64 Data Size:</strong> " . strlen($qr_image_data['data']) . " characters</p>";
    echo "</div>";
    
    // Save test file
    $image_binary = base64_decode($qr_image_data['data']);
    $test_file = 'test_email_qr.png';
    
    if (file_put_contents($test_file, $image_binary)) {
        echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>✅ Test File Saved</h3>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($test_file) . "</p>";
        echo "<p><strong>File Size:</strong> " . filesize($test_file) . " bytes</p>";
        
        // Validate file
        $image_info = getimagesize($test_file);
        if ($image_info !== false) {
            echo "<p><strong>Image Type:</strong> " . $image_info['mime'] . "</p>";
            echo "<p><strong>Dimensions:</strong> " . $image_info[0] . "x" . $image_info[1] . "</p>";
        }
        
        echo "<p><a href='" . htmlspecialchars($test_file) . "' download>Download Test QR</a></p>";
        echo "</div>";
        
        // Test email sending
        echo "<h3>Testing Email with Attachment...</h3>";
        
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
                    $mail->addAddress($test_email, $test_name);
                    
                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'LOOK System - QR Code Attachment Test';
                    
                    $mail->Body = "
                    <html>
                    <body style='font-family: Arial, sans-serif; padding: 20px;'>
                        <h2>QR Code Attachment Test</h2>
                        <p>This is a test email with QR code attachment.</p>
                        <p><strong>Student:</strong> {$test_name}</p>
                        <p><strong>ID:</strong> {$test_id}</p>
                        <p><strong>Token:</strong> {$test_token}</p>
                        <p>The QR code image should be attached to this email.</p>
                    </body>
                    </html>
                    ";
                    
                    $mail->AltBody = "QR Code Attachment Test\n\nStudent: {$test_name}\nID: {$test_id}\nToken: {$test_token}\n\nThe QR code image should be attached to this email.";
                    
                    // Add attachment
                    $mail->addStringAttachment($qr_image_data['data'], $qr_image_data['filename'], 'base64', 'image/png');
                    
                    $mail->send();
                    
                    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                    echo "<h3>✅ Email Sent Successfully</h3>";
                    echo "<p>Check your inbox at: " . htmlspecialchars($test_email) . "</p>";
                    echo "<p>The QR code should be attached as: " . htmlspecialchars($qr_image_data['filename']) . "</p>";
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
        
        // Clean up
        unlink($test_file);
        
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>❌ Failed to Save Test File</h3>";
        echo "</div>";
    }
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Code Generation Failed</h3>";
    echo "</div>";
}
?>
