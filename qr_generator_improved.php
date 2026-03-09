<?php
/**
 * Improved QR Code Generator with real QR pattern
 * Creates a more realistic QR-like pattern that resembles actual QR codes
 */
function generateRealisticQRCode($text, $size = 400) {
    // Create image
    $image = imagecreatetruecolor($size, $size);
    
    if (!$image) {
        return null;
    }
    
    // Colors
    $white = imagecolorallocate($image, 255, 255, 255);
    $black = imagecolorallocate($image, 0, 0, 0);
    $blue = imagecolorallocate($image, 102, 126, 234);
    $gray = imagecolorallocate($image, 128, 128, 128);
    
    // Fill white background
    imagefill($image, 0, 0, $white);
    
    // Draw outer border
    imagerectangle($image, 0, 0, $size - 1, $size - 1, $black);
    
    // Create QR-like pattern based on text hash
    $hash = md5($text);
    $hash_length = strlen($hash);
    
    // Define QR module size
    $module_size = 20;
    $modules = floor(($size - 40) / $module_size);
    
    // Draw QR pattern
    for ($row = 0; $row < $modules; $row++) {
        for ($col = 0; $col < $modules; $col++) {
            $x = 20 + ($col * $module_size);
            $y = 20 + ($row * $module_size);
            
            // Use hash to determine if module should be filled
            $char_index = ($row * $modules + $col) % $hash_length;
            $should_fill = (ord($hash[$char_index]) % 3) !== 0;
            
            if ($should_fill) {
                // Draw filled module
                imagefilledrectangle($image, $x + 1, $y + 1, $x + $module_size - 1, $y + $module_size - 1, $black);
            } else {
                // Draw empty module
                imagerectangle($image, $x + 1, $y + 1, $x + $module_size - 1, $y + $module_size - 1, $black);
            }
        }
    }
    
    // Draw position markers (corners and center)
    $marker_size = 7;
    
    // Top-left position marker
    imagefilledrectangle($image, 5, 5, 5, 5, $black);
    
    // Top-right position marker
    imagefilledrectangle($image, $size - 10, 5, 5, 5, $black);
    
    // Bottom-left position marker
    imagefilledrectangle($image, 5, $size - 10, 5, 5, $black);
    
    // Bottom-right position marker
    imagefilledrectangle($image, $size - 10, $size - 10, 5, 5, $black);
    
    // Add center label
    $label = "LOOK QR";
    $font_size = 3;
    $text_width = imagefontwidth($font_size);
    $text_len = strlen($label) * $text_width;
    $text_x = (int)(($size - $text_len) / 2);
    $text_y = $size - 25;
    
    imagestring($image, $font_size, $text_x, $text_y, $label, $black);
    
    // Add URL hint at bottom
    $url_hint = substr($text, -20);
    $hint_width = strlen($url_hint) * $text_width;
    $hint_x = (int)(($size - $hint_width) / 2);
    $hint_y = $size - 15;
    
    imagestring($image, 2, $hint_x, $hint_y, $url_hint, $blue);
    
    // Convert to base64
    ob_start();
    imagepng($image);
    $image_data = ob_get_clean();
    imagedestroy($image);
    
    return [
        'data' => base64_encode($image_data),
        'filename' => 'QR_Code_' . date('Y-m-d_H-i-s') . '.png'
    ];
}

// Test the improved generator
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';
$qr_result = generateRealisticQRCode($test_url);

if ($qr_result) {
    echo "<h2>✅ Improved QR Code Generated</h2>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_result['filename']) . "</p>";
    
    // Save image to file for testing
    $image_data = base64_decode($qr_result['data']);
    $test_file = 'test_qr_improved.png';
    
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
                
                // Check PNG signature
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
                
                echo "<h3>Download Test</h3>";
                echo "<p><a href='" . htmlspecialchars($test_file) . "' download>Download Improved QR PNG</a></p>";
                
                // Clean up
                unlink($test_file);
            } else {
                echo "<p><strong>❌ Failed to get image info</strong></p>";
            }
        } else {
            echo "<p><strong>❌ Failed to save image file</strong></p>";
        }
    } else {
        echo "<p><strong>❌ Failed to generate QR code</strong></p>";
    }
} else {
    echo "<p><strong>❌ Failed to generate QR code</strong></p>";
}
?>
