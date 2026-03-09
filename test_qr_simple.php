<?php
// Simple QR generation test without auth requirements
echo "<h2>Testing QR Code Generation</h2>";

// Test data
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';

echo "<h3>Test URL: " . htmlspecialchars($test_url) . "</h3>";

// Test QR image generation
$qr_data = urlencode($test_url);
$qr_size = 400;

// Generate QR code using Google Charts API
$chart_url = "https://chart.googleapis.com/chart?chs={$qr_size}x{$qr_size}&cht=qr&chl={$qr_data}&choe=UTF-8";

echo "<h3>Google Charts URL: " . htmlspecialchars($chart_url) . "</h3>";

// Try to fetch the QR code image
$image_data = @file_get_contents($chart_url);

if ($image_data !== false) {
    echo "<div style='background: #d4edda; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>✅ QR Image Generated Successfully</h3>";
    echo "<p><strong>Image Size:</strong> " . strlen($image_data) . " bytes</p>";
    
    $filename = 'QR_Code_test_' . date('Y-m-d_H-i-s') . '.png';
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($filename) . "</p>";
    
    // Show preview
    echo "<p><strong>Preview:</strong></p>";
    echo "<img src='data:image/png;base64," . base64_encode($image_data) . "' style='border: 1px solid #ccc; max-width: 200px;'>";
    echo "</div>";
    
    // Test base64 encoding
    $base64_data = base64_encode($image_data);
    echo "<h3>Base64 Test</h3>";
    echo "<p>First 100 chars: " . substr($base64_data, 0, 100) . "...</p>";
    
} else {
    echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-radius: 5px;'>";
    echo "<h3>❌ QR Image Generation Failed</h3>";
    echo "<p>Google Charts API might be unavailable or blocked</p>";
    echo "<p>Check if 'allow_url_fopen' is enabled in php.ini</p>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>PHP Configuration</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>GD Extension:</strong> " . (extension_loaded('gd') ? 'Loaded' : 'Not Available') . "</p>";
echo "<p><strong>allow_url_fopen:</strong> " . (ini_get('allow_url_fopen') ? 'Enabled' : 'Disabled') . "</p>";
echo "<p><strong>file_get_contents:</strong> " . (function_exists('file_get_contents') ? 'Available' : 'Not Available') . "</p>";
echo "<p><strong>cURL Extension:</strong> " . (extension_loaded('curl') ? 'Loaded' : 'Not Available') . "</p>";
?>
