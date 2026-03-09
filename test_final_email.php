<?php
// Final test of QR email attachment with corrected encoding
require 'qr_generator_ultimate.php';

echo "<h2>Final Email Attachment Test</h2>";

// Test data
$test_email = 'jeanmarcaguilar829@gmail.com';
$test_name = 'Final Test Student';
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';

// Generate QR code
$qr_image_data = generateUltimateQRCode($test_url);

if ($qr_image_data) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Code Generated</h3>";
    echo "<p><strong>Method:</strong> " . htmlspecialchars($qr_image_data['method']) . "</p>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
    echo "<p><strong>Base64 Size:</strong> " . strlen($qr_image_data['data']) . " characters</p>";
    echo "</div>";
    
    // Save test file to validate
    $image_binary = base64_decode($qr_image_data['data']);
    $test_file = 'test_final_qr.png';
    
    if (file_put_contents($test_file, $image_binary)) {
        echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>✅ File Validation</h3>";
        echo "<p><strong>Binary Size:</strong> " . strlen($image_binary) . " bytes</p>";
        
        $image_info = getimagesize($test_file);
        if ($image_info !== false) {
            echo "<p><strong>Image Type:</strong> " . $image_info['mime'] . "</p>";
            echo "<p><strong>Dimensions:</strong> " . $image_info[0] . "x" . $image_info[1] . "</p>";
            echo "<p><strong>✅ Valid PNG File</strong></p>";
        }
        
        echo "<p><a href='" . htmlspecialchars($test_file) . "' download>Download Test QR</a></p>";
        echo "</div>";
    }
    
    // Test email with corrected attachment
    echo "<h3>Testing Email with Corrected Attachment...</h3>";
    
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
                $mail->Subject = 'LOOK System - Final QR Test (Corrected)';
                
                $mail->Body = "
                <html>
                <body style='font-family: Arial, sans-serif; padding: 20px; background: #f4f4f4;'>
                    <div style='max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
                        <h2 style='color: #333; text-align: center;'>LOOK System - Final QR Test</h2>
                        <div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>
                            <h3 style='color: #155724; margin-top: 0;'>✅ Attachment Fix Applied</h3>
                            <p><strong>Encoding:</strong> Base64 (PHPMailer standard)</p>
                            <p><strong>Format:</strong> PNG (consistent filename and data)</p>
                            <p><strong>Method:</strong> " . ($qr_image_data['method'] ?? 'unknown') . "</p>
                        </div>
                        <p style='text-align: center; color: #666; font-size: 14px;'>
                            The QR code attachment should now preview correctly in all email clients.
                        </p>
                    </div>
                </body>
                </html>
                ";
                
                $mail->AltBody = "LOOK System - Final QR Test\n\nAttachment encoding fix applied.\n\nThe QR code should now preview correctly.";
                
                // Add attachment using base64 encoding (PHPMailer standard)
                $mail->addStringAttachment($qr_image_data['data'], $qr_image_data['filename'], 'base64', 'image/png');
                
                $mail->send();
                
                echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>✅ Email Sent Successfully</h3>";
                echo "<p><strong>To:</strong> " . htmlspecialchars($test_email) . "</p>";
                echo "<p><strong>Attachment:</strong> " . htmlspecialchars($qr_image_data['filename']) . "</p>";
                echo "<p><strong>Encoding:</strong> Base64 (PHPMailer standard)</p>";
                echo "<p><strong>File Size:</strong> " . strlen($image_binary) . " bytes</p>";
                echo "</div>";
                
                echo "<div style='background: #cce5ff; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>🔧 What Was Fixed</h3>";
                echo "<ul>";
                echo "<li><strong>Filename Extension:</strong> Changed back to .png (matches PNG data)</li>";
                echo "<li><strong>Attachment Encoding:</strong> Using base64 (PHPMailer standard)</li>";
                echo "<li><strong>Consistency:</strong> Filename and data format now match</li>";
                echo "</ul>";
                echo "<p><strong>Expected Result:</strong> QR code should now preview correctly in email clients.</p>";
                echo "</div>";
                
            } catch (Exception $e) {
                echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
                echo "<h3>❌ Email Sending Failed</h3>";
                echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
                echo "</div>";
            }
        }
    }
    
    // Clean up
    if (file_exists($test_file)) {
        unlink($test_file);
    }
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Code Generation Failed</h3>";
    echo "</div>";
}
?>
