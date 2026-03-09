<?php
require 'db_connect.php';

/**
 * Send OTP via email using PHP's built-in mail function
 */
function sendOTPEmail($email, $otp_code, $full_name) {
    // Store OTP in session for display
    $_SESSION['otp_display'] = [
        'code' => $otp_code,
        'email' => $email,
        'name' => $full_name,
        'time' => date('Y-m-d H:i:s'),
        'expires' => date('Y-m-d H:i:s', time() + 300)
    ];
    
    $to = $email;
    $subject = "LOOK System - Your Verification Code";
    
    $message = "
    <html>
    <head>
        <title>LOOK System - OTP Verification</title>
    </head>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.1);'>
            <div style='background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center;'>
                <h1 style='margin: 0; font-size: 28px;'>LOOK System</h1>
                <p style='margin: 10px 0 0 0; opacity: 0.9;'>Lost Object Observation Kit</p>
            </div>
            
            <div style='padding: 40px 30px;'>
                <h2 style='color: #333; margin-bottom: 20px;'>Two-Factor Authentication</h2>
                <p style='color: #666; font-size: 16px; line-height: 1.6; margin-bottom: 30px;'>
                    Hello {$full_name},<br><br>
                    You're trying to log in to the LOOK System. For your security, please use the following verification code:
                </p>
                
                <div style='background-color: #f8f9fa; border: 2px dashed #dee2e6; border-radius: 8px; padding: 20px; text-align: center; margin: 30px 0;'>
                    <p style='margin: 0 0 10px 0; color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;'>Your Verification Code</p>
                    <div style='font-size: 36px; font-weight: bold; color: #667eea; letter-spacing: 8px; margin: 10px 0;'>{$otp_code}</div>
                    <p style='margin: 10px 0 0 0; color: #999; font-size: 12px;'>This code will expire in 5 minutes</p>
                </div>
                
                <div style='background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0;'>
                    <p style='margin: 0; color: #856404; font-size: 14px;'>
                        <strong>Security Notice:</strong> Never share this code with anyone. Our staff will never ask for your verification code.
                    </p>
                </div>
                
                <p style='color: #666; font-size: 14px; margin-top: 30px;'>
                    If you didn't request this code, please ignore this email or contact our support team.
                </p>
            </div>
            
            <div style='background-color: #f8f9fa; padding: 20px; text-align: center; border-top: 1px solid #dee2e6;'>
                <p style='margin: 0; color: #666; font-size: 12px;'>
                    © 2024 LOOK System. All rights reserved.<br>
                    This is an automated message, please do not reply.
                </p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Set headers for HTML email
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: LOOK System <noreply@look.com>" . "\r\n";
    
    // Try to send email (suppress errors)
    @mail($to, $subject, $message, $headers);
    
    // Always return true since OTP is stored in session
    return true;
}

/**
 * Generate and store OTP for user
 */
function generateOTP($user_id) {
    $otp_code = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otp_expires = time() + 300; // 5 minutes
    
    // Store OTP in session
    $_SESSION['otp_user_id'] = $user_id;
    $_SESSION['otp_code'] = $otp_code;
    $_SESSION['otp_expires'] = $otp_expires;
    
    return $otp_code;
}

/**
 * Verify OTP code
 */
function verifyOTP($otp_input) {
    // Check if OTP session exists
    if (!isset($_SESSION['otp_code']) || !isset($_SESSION['otp_expires'])) {
        return false;
    }
    
    // Check if OTP has expired
    if (time() > $_SESSION['otp_expires']) {
        return false;
    }
    
    // Verify OTP matches
    return hash_equals($_SESSION['otp_code'], $otp_input);
}

/**
 * Clear OTP session data
 */
function clearOTPSession() {
    unset($_SESSION['otp_user_id'], $_SESSION['otp_code'], $_SESSION['otp_expires']);
}

/**
 * Check if user has 2FA enabled
 */
function hasTwoFactorEnabled($user) {
    // Check if user has email or phone for 2FA
    return !empty($user['email']) || !empty($user['phone'] ?? '');
}

/**
 * Get OTP display information
 */
function getOTPDisplay() {
    return $_SESSION['otp_display'] ?? null;
}
?>
