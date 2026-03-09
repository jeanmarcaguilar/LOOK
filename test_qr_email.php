<?php
// Test QR code generation and email sending
require 'register_student.php';

// Test data
$test_email = 'jeanmarcaguilar829@gmail.com';
$test_name = 'Test Student';
$test_id = 'TEST001';
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';

echo "<h2>Testing QR Code Generation</h2>";

// Test QR image generation
$qr_result = generateQRImage($test_url);

if ($qr_result) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Image Generated Successfully</h3>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_result['filename']) . "</p>";
    echo "<p><strong>Data Size:</strong> " . strlen($qr_result['data']) . " bytes</p>";
    echo "<p><strong>Preview:</strong></p>";
    echo "<img src='data:image/png;base64," . $qr_result['data'] . "' style='border: 1px solid #ccc; max-width: 200px;'>";
    echo "</div>";
    
    // Test email sending
    echo "<h3>Testing Email Sending...</h3>";
    $email_sent = sendQREmail($test_email, $test_url, 'test1234567890123456789012345678901234567', $test_name, $test_id);
    
    if ($email_sent) {
        echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>✅ Email Sent Successfully</h3>";
        echo "<p>Check your inbox at: " . htmlspecialchars($test_email) . "</p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
        echo "<h3>❌ Email Sending Failed</h3>";
        echo "<p>Check PHP error logs for details</p>";
        echo "</div>";
    }
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Image Generation Failed</h3>";
    echo "<p>Google Charts API might be unavailable</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>Debug Information</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>GD Extension:</strong> " . (extension_loaded('gd') ? 'Loaded' : 'Not Available') . "</p>";
echo "<p><strong>allow_url_fopen:</strong> " . (ini_get('allow_url_fopen') ? 'Enabled' : 'Disabled') . "</p>";
echo "<p><strong>file_get_contents:</strong> " . (function_exists('file_get_contents') ? 'Available' : 'Not Available') . "</p>";
?>
