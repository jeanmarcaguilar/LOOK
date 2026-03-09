<?php
/**
 * Simple QR Code Generator using built-in methods
 * Creates a basic QR-like pattern that can be used as placeholder
 */
function generateSimpleQRCode($text, $size = 400) {
    // Create image
    $image = imagecreatetruecolor($size, $size);
    
    if (!$image) {
        return null;
    }
    
    // Colors
    $white = imagecolorallocate($image, 255, 255, 255);
    $black = imagecolorallocate($image, 0, 0, 0);
    $blue = imagecolorallocate($image, 102, 126, 234);
    
    // Fill background
    imagefill($image, 0, 0, $white);
    
    // Draw border
    imagerectangle($image, 10, 10, $size - 10, $size - 10, $black);
    
    // Draw QR-like pattern
    $module_size = 15;
    $modules = floor(($size - 40) / $module_size);
    
    // Generate deterministic pattern based on text
    $hash = md5($text);
    $hash_length = strlen($hash);
    
    for ($row = 0; $row < $modules; $row++) {
        for ($col = 0; $col < $modules; $col++) {
            $x = 20 + ($col * $module_size);
            $y = 20 + ($row * $module_size);
            
            // Use hash to determine if module should be filled
            $char_index = ($row * $modules + $col) % $hash_length;
            $should_fill = (ord($hash[$char_index]) % 3) !== 0;
            
            if ($should_fill) {
                imagefilledrectangle($image, $x + 2, $y + 2, $x + $module_size - 2, $y + $module_size - 2, $black);
            }
        }
    }
    
    // Add center label
    $font_size = 3;
    $text_width = imagefontwidth($font_size);
    $text_len = strlen($text) * $text_width;
    $text_x = (int)(($size - $text_len) / 2);
    $text_y = $size - 25;
    
    imagestring($image, $font_size, $text_x, $text_y, substr($text, -20), $black);
    
    // Add "QR CODE" label
    $label = "QR CODE";
    $label_width = strlen($label) * $text_width;
    $label_x = (int)(($size - $label_width) / 2);
    $label_y = 20;
    
    imagestring($image, $font_size, $label_x, $label_y, $label, $blue);
    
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

// Test the function
$test_url = 'http://localhost/LOOK/scan_qr.php?token=test1234567890123456789012345678901234567';
$qr_result = generateSimpleQRCode($test_url);

if ($qr_result) {
    echo "<h2>✅ Simple QR Code Generated</h2>";
    echo "<p><strong>Filename:</strong> " . htmlspecialchars($qr_result['filename']) . "</p>";
    echo "<img src='data:image/png;base64," . $qr_result['data'] . "' style='border: 1px solid #ccc; max-width: 200px;'>";
} else {
    echo "<h2>❌ QR Code Generation Failed</h2>";
}
?>
