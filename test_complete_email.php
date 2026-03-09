<?php
// Complete test of QR generation and email sending
require 'qr_generator_ultimate.php';

echo "<h2>Complete QR Email Test</h2>";

// Test data
$test_email = 'jeanmarcaguilar829@gmail.com';
$test_name = 'Test Student';
$test_id = 'TEST001';
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';
$test_token = 'test1234567890123456789012345678901234567';

echo "<h3>Test Data</h3>";
echo "<p><strong>Email:</strong> " . htmlspecialchars($test_email) . "</p>";
echo "<p><strong>Name:</strong> " . htmlspecialchars($test_name) . "</p>";
echo "<p><strong>ID:</strong> " . htmlspecialchars($test_id) . "</p>";
echo "<p><strong>URL:</strong> " . htmlspecialchars($test_url) . "</p>";

// Generate QR code
$qr_image_data = generateUltimateQRCode($test_url);

if ($qr_image_data) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Code Generated</h3>";
    echo "<p><strong>Method:</strong> " . htmlspecialchars($qr_image_data['method']) . "</p>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
    echo "<p><strong>Base64 Size:</strong> " . strlen($qr_image_data['data']) . " characters</p>";
    echo "</div>";
    
    // Save and validate test file
    $image_binary = base64_decode($qr_image_data['data']);
    $test_file = 'test_complete_qr.png';
    
    if (file_put_contents($test_file, $image_binary)) {
        echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>✅ File Saved and Validated</h3>";
        echo "<p><strong>File:</strong> " . htmlspecialchars($test_file) . "</p>";
        echo "<p><strong>Binary Size:</strong> " . strlen($image_binary) . " bytes</p>";
        echo "<p><strong>File Size:</strong> " . filesize($test_file) . " bytes</p>";
        
        // Validate file
        $image_info = getimagesize($test_file);
        if ($image_info !== false) {
            echo "<p><strong>Image Type:</strong> " . $image_info['mime'] . "</p>";
            echo "<p><strong>Dimensions:</strong> " . $image_info[0] . "x" . $image_info[1] . "</p>";
            echo "<p><strong>✅ Valid Image File</strong></p>";
        }
        
        // Check PNG signature
        $file_handle = fopen($test_file, 'rb');
        if ($file_handle) {
            $header = fread($file_handle, 8);
            fclose($file_handle);
            
            if (bin2hex($header) === '89504e470d0a1a0a') {
                echo "<p><strong>✅ Valid PNG Signature</strong></p>";
            } else {
                echo "<p><strong>❌ Invalid PNG Signature</strong></p>";
            }
        }
        
        echo "<p><a href='" . htmlspecialchars($test_file) . "' download>Download Test QR</a></p>";
        echo "</div>";
    }
    
    // Test email sending with improved attachment
    echo "<h3>Testing Email with Improved Attachment...</h3>";
    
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
                $mail->Subject = 'LOOK System - QR Code Test (Improved)';
                
                $mail->Body = "
                <html>
                <body style='font-family: Arial, sans-serif; padding: 20px; background: #f4f4f4;'>
                    <div style='max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                        <h2 style='color: #333; text-align: center;'>LOOK System - QR Code Test</h2>
                        <div style='background: #e3f2fd; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                            <h3 style='color: #1976d2; margin-top: 0;'>Student Information</h3>
                            <p><strong>Name:</strong> {$test_name}</p>
                            <p><strong>ID:</strong> {$test_id}</p>
                            <p><strong>Token:</strong> <code style='background: #f5f5f5; padding: 2px 4px; border-radius: 3px;'>{$test_token}</code></p>
                        </div>
                        <div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                            <h3 style='color: #856404; margin-top: 0;'>QR Code Information</h3>
                            <p><strong>Generation Method:</strong> " . ($qr_image_data['method'] ?? 'unknown') . "</p>
                            <p><strong>Filename:</strong> " . ($qr_image_data['filename'] ?? 'unknown') . "</p>
                            <p><strong>File Size:</strong> " . strlen($image_binary) . " bytes</p>
                            <p><strong>Image Type:</strong> PNG</p>
                        </div>
                        <p style='text-align: center; color: #666; font-size: 14px;'>
                            The QR code image is attached to this email. It should be compatible with all devices and email clients.
                        </p>
                    </div>
                </body>
                </html>
                ";
                
                $mail->AltBody = "LOOK System - QR Code Test\n\nStudent: {$test_name}\nID: {$test_id}\nToken: {$test_token}\n\nThe QR code image is attached to this email. It should be compatible with all devices and email clients.";
                
                // Add attachment using binary method for maximum compatibility
                $mail->addStringAttachment($image_binary, $qr_image_data['filename'], 'binary', 'image/png');
                
                $mail->send();
                
                echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>✅ Email Sent Successfully</h3>";
                echo "<p><strong>To:</strong> " . htmlspecialchars($test_email) . "</p>";
                echo "<p><strong>Attachment:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
                echo "<p><strong>Attachment Size:</strong> " . strlen($image_binary) . " bytes</p>";
                echo "<p><strong>Encoding:</strong> Binary (maximum compatibility)</p>";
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
    if (file_exists($test_file)) {
        unlink($test_file);
    }
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Code Generation Failed</h3>";
    echo "<p>All QR generation methods failed</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>Compatibility Notes</h3>";
echo "<ul>";
echo "<li><strong>Binary Attachment:</strong> Uses binary encoding instead of base64 for better email client compatibility</li>";
echo "<li><strong>QR Server API:</strong> More reliable than Google Charts API</li>";
echo "<li><strong>Multiple Fallbacks:</strong> GD library fallback if APIs fail</li>";
echo "<li><strong>Valid PNG Format:</strong> Ensures proper PNG signature and structure</li>";
echo "<li><strong>Universal Compatibility:</strong> Should work on iOS, Android, Windows, Mac, and all email clients</li>";
echo "</ul>";
?>
