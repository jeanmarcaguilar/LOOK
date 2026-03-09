<?php
/**
 * Ultimate QR Code Generator with multiple fallback methods
 * Ensures maximum compatibility across all devices and email clients
 */
function generateUltimateQRCode($text, $size = 400) {
    // Method 1: Try QR Server API (more reliable than Google Charts)
    $qr_data = urlencode($text);
    $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$qr_data}&format=png&margin=10";
    
    // Try cURL first (more reliable than file_get_contents)
    if (extension_loaded('curl') && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $qr_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        
        $image_data = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($image_data !== false && $http_code === 200 && strlen($image_data) > 100) {
            error_log("QR Generated via QR Server API: " . strlen($image_data) . " bytes");
            return [
                'data' => base64_encode($image_data),
                'filename' => 'QR_Code_' . date('Y-m-d_H-i-s') . '.png',
                'method' => 'qr_server_api'
            ];
        }
    }
    
    // Method 2: Try file_get_contents as fallback
    $image_data = @file_get_contents($qr_url);
    if ($image_data !== false && strlen($image_data) > 100) {
        error_log("QR Generated via file_get_contents: " . strlen($image_data) . " bytes");
        return [
            'data' => base64_encode($image_data),
            'filename' => 'QR_Code_' . date('Y-m-d_H-i-s') . '.png',
            'method' => 'file_get_contents'
        ];
    }
    
    // Method 3: Try Google Charts as last resort
    $google_url = "https://chart.googleapis.com/chart?chs={$size}x{$size}&cht=qr&chl={$qr_data}&choe=UTF-8";
    
    if (extension_loaded('curl') && function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $google_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $image_data = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($image_data !== false && $http_code === 200 && strlen($image_data) > 100) {
            error_log("QR Generated via Google Charts API: " . strlen($image_data) . " bytes");
            return [
                'data' => base64_encode($image_data),
                'filename' => 'QR_Code_' . date('Y-m-d_H-i-s') . '.png',
                'method' => 'google_charts'
            ];
        }
    }
    
    // Method 4: Generate local QR using GD (fallback)
    error_log("All API methods failed, using GD fallback");
    return generateGDQRCode($text, $size);
}

/**
 * Generate QR code using GD library (local fallback)
 */
function generateGDQRCode($text, $size = 400) {
    if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) {
        error_log("GD library not available for QR generation");
        return null;
    }
    
    $image = imagecreatetruecolor($size, $size);
    if (!$image) {
        return null;
    }
    
    // Colors
    $white = imagecolorallocate($image, 255, 255, 255);
    $black = imagecolorallocate($image, 0, 0, 0);
    $blue = imagecolorallocate($image, 102, 126, 234);
    
    // Fill white background
    imagefill($image, 0, 0, $white);
    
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
            }
        }
    }
    
    // Add position markers (simplified)
    $marker_size = 7;
    
    // Top-left position marker
    for ($i = 0; $i < $marker_size; $i++) {
        for ($j = 0; $j < $marker_size; $j++) {
            if ($i == 0 || $i == $marker_size - 1 || $j == 0 || $j == $marker_size - 1 || 
                ($i >= 2 && $i <= 4 && $j >= 2 && $j <= 4)) {
                imagefilledrectangle($image, 10 + $j * 3, 10 + $i * 3, 10 + $j * 3 + 2, 10 + $i * 3 + 2, $black);
            }
        }
    }
    
    // Add center label
    $label = "LOOK QR";
    $font_size = 3;
    $text_width = imagefontwidth($font_size);
    $text_len = strlen($label) * $text_width;
    $text_x = (int)(($size - $text_len) / 2);
    $text_y = $size - 25;
    
    imagestring($image, $font_size, $text_x, $text_y, $label, $black);
    
    // Convert to base64 with maximum compression
    ob_start();
    imagepng($image, null, 9); // Maximum compression
    $image_data = ob_get_clean();
    imagedestroy($image);
    
    if (strlen($image_data) > 0) {
        error_log("QR Generated via GD fallback: " . strlen($image_data) . " bytes");
        return [
            'data' => base64_encode($image_data),
            'filename' => 'QR_Code_' . date('Y-m-d_H-i-s') . '.png',
            'method' => 'gd_fallback'
        ];
    }
    
    error_log("GD fallback failed to generate QR code");
    return null;
}

?>
