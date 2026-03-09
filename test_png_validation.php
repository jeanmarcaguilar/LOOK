<?php
// Test PNG image validation
require 'qr_generator.php';

echo "<h2>PNG Image Validation Test</h2>";

// Generate a test QR code
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';
$qr_result = generateSimpleQRCode($test_url);

if ($qr_result) {
    echo "<h3>✅ QR Code Generated</h3>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_result['filename']) . "</p>";
    
    // Save image to file for testing
    $image_data = base64_decode($qr_result['data']);
    $test_file = 'test_qr_code.png';
    
    if (file_put_contents($test_file, $image_data)) {
        echo "<p><strong>✅ Image saved to: " . htmlspecialchars($test_file) . "</strong></p>";
        
        // Validate the saved file
        if (file_exists($test_file)) {
            $image_info = getimagesize($test_file);
            if ($image_info !== false) {
                echo "<p><strong>Image Info:</strong></p>";
                echo "<p>Width: " . $image_info[0] . "px</p>";
                echo "<p>Height: " . $image_info[1] . "px</p>";
                echo "<p>MIME Type: " . $image_info['mime'] . "</p>";
                
                // Check if it's a valid PNG using simpler method
                $file_handle = fopen($test_file, 'rb');
                if ($file_handle) {
                    $header = fread($file_handle, 8);
                    fclose($file_handle);
                    
                    if (bin2hex($header) === '89504e47') {
                        echo "<p><strong>✅ Valid PNG Signature</strong></p>";
                    } else {
                        echo "<p><strong>❌ Invalid PNG Signature</strong></p>";
                        echo "<p>Header: " . bin2hex($header) . "</p>";
                    }
                }
                
                // Test downloading the file
                echo "<h3>Download Test</h3>";
                echo "<p><a href='" . htmlspecialchars($test_file) . "' download>Download Test PNG</a></p>";
                
                // Clean up
                unlink($test_file);
            } else {
                echo "<p><strong>❌ Failed to get image info</strong></p>";
            }
        } else {
            echo "<p><strong>❌ Failed to save image file</strong></p>";
        }
    } else {
        echo "<p><strong>❌ Failed to decode image data</strong></p>";
    }
} else {
    echo "<p><strong>❌ Failed to generate QR code</strong></p>";
}
?>
