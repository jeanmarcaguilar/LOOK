<?php
require 'db_connect.php';

/**
 * Send OTP via email using Gmail SMTP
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
    
    // Try to send using PHPMailer if available
    if (file_exists(__DIR__ . '/vendor/autoload.php')) {
        try {
            // Load PHPMailer classes
            require_once __DIR__ . '/vendor/autoload.php';
            
            if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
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
                $mail->addAddress($email, $full_name);
                
                // Content
                $mail->isHTML(true);
                $mail->Subject = 'LOOK System - Your Verification Code';
                
                $mail->Body = "
                <html>
                <head>
                    <title>LOOK System - OTP Verification</title>
                </head>
                <body style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); margin: 0; padding: 30px 20px; min-height: 100vh;'>
                    <div style='max-width: 600px; margin: 0 auto; background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,.2); border-radius: 1.5rem; overflow: hidden; box-shadow: 0 25px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.1);'>
                        <div style='background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; padding: 40px 30px; text-align: center; position: relative; overflow: hidden;'>
                            <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);'></div>
                            <div style='position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 120px; height: 120px; background: radial-gradient(circle,rgba(255,255,255,.1) 0%,transparent 70%); border-radius: 50%; animation: pulse 3s ease-in-out infinite;'></div>
                            <h1 style='margin: 0; font-size: 36px; font-weight: 700; letter-spacing: 2px; position: relative; z-index: 10;'>LOOK</h1>
                            <p style='margin: 8px 0 0 0; opacity: 0.9; font-size: 14px; text-transform: uppercase; letter-spacing: 3px; position: relative; z-index: 10;'>Lost Object Observation Kit</p>
                        </div>
                        
                        <div style='padding: 40px 30px; position: relative;'>
                            <div style='text-align: center; margin-bottom: 30px;'>
                                <div style='display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px;'>
                                    <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-right: 15px;'></div>
                                    <span style='color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;'>Two-Factor Authentication</span>
                                    <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-left: 15px;'></div>
                                </div>
                            </div>
                            
                            <h2 style='color: #fff; margin-bottom: 20px; font-size: 24px; font-weight: 600; text-align: center;'>Secure Verification Required</h2>
                            <p style='color: rgba(255,255,255,.8); font-size: 16px; line-height: 1.6; margin-bottom: 30px; text-align: center;'>
                                Hello {$full_name},<br><br>
                                You're attempting to access the LOOK System. For your security, please use the following verification code:
                            </p>
                            
                            <div style='background: linear-gradient(135deg,rgba(59,130,246,.2) 0%,rgba(37,99,235,.1) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 2px solid rgba(59,130,246,.3); border-radius: 1rem; padding: 30px; text-align: center; margin: 30px 0; position: relative; overflow: hidden;'>
                                <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(59,130,246,.5),transparent);'></div>
                                <div style='position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 150px; height: 150px; background: radial-gradient(circle,rgba(59,130,246,.1) 0%,transparent 70%); border-radius: 50%; animation: pulse 4s ease-in-out infinite;'></div>
                                <p style='margin: 0 0 15px 0; color: rgba(255,255,255,.9); font-size: 14px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600; position: relative; z-index: 10;'>Your Verification Code</p>
                                <div style='font-size: 48px; font-weight: 700; color: #fff; letter-spacing: 12px; margin: 15px 0; text-shadow: 0 0 20px rgba(59,130,246,.5); position: relative; z-index: 10; font-family: \"Courier New\", monospace;'>{$otp_code}</div>
                                <p style='margin: 15px 0 0 0; color: rgba(255,255,255,.7); font-size: 12px; position: relative; z-index: 10;'>
                                    <i class='fas fa-clock' style='margin-right: 5px;'></i>This code will expire in 5 minutes
                                </p>
                            </div>
                            
                            <div style='background: linear-gradient(135deg,rgba(239,68,68,.15) 0%,rgba(239,68,68,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(239,68,68,.3); border-radius: 0.75rem; padding: 20px; margin: 20px 0; position: relative;'>
                                <div style='display: flex; align-items: center;'>
                                    <div style='width: 40px; height: 40px; background: rgba(239,68,68,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0;'>
                                        <i class='fas fa-shield-alt' style='color: #f87171; font-size: 18px;'></i>
                                    </div>
                                    <div>
                                        <p style='margin: 0; color: #f87171; font-size: 14px; font-weight: 600; margin-bottom: 5px;'>
                                            Security Notice
                                        </p>
                                        <p style='margin: 0; color: rgba(248,113,113,.9); font-size: 13px; line-height: 1.5;'>
                                            Never share this code with anyone. Our staff will never ask for your verification code.
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <p style='color: rgba(255,255,255,.7); font-size: 14px; margin-top: 30px; text-align: center;'>
                                If you didn't request this code, please ignore this email or contact our support team immediately.
                            </p>
                        </div>
                        
                        <div style='background: linear-gradient(135deg,rgba(0,0,0,.3) 0%,rgba(0,0,0,.1) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 25px 30px; text-align: center; border-top: 1px solid rgba(255,255,255,.1); position: relative;'>
                            <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);'></div>
                            <p style='margin: 0; color: rgba(255,255,255,.6); font-size: 12px; line-height: 1.5; position: relative; z-index: 10;'>
                                © 2024 LOOK System. All rights reserved.<br>
                                <span style='color: rgba(255,255,255,.4);'>This is an automated message, please do not reply.</span>
                            </p>
                        </div>
                        <style>
                            @keyframes pulse {
                                0%, 100% { transform: scale(1); opacity: 0.1; }
                                50% { transform: scale(1.1); opacity: 0.2; }
                            }
                        </style>
                    </div>
                </body>
                </html>
                ";
                
                $mail->AltBody = "Hello {$full_name},\n\nYour LOOK System verification code is: {$otp_code}\n\nThis code will expire in 5 minutes.\n\nIf you didn't request this code, please ignore this email.";
                
                $mail->send();
                return true;
            }
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $e->getMessage());
        }
    }
    
    // Fallback to built-in mail
    $to = $email;
    $subject = "LOOK System - Your Verification Code";
    
    $message = "
    <html>
    <head>
        <title>LOOK System - OTP Verification</title>
    </head>
    <body style='font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%); margin: 0; padding: 30px 20px; min-height: 100vh;'>
            <div style='max-width: 600px; margin: 0 auto; background: linear-gradient(135deg,rgba(255,255,255,.1) 0%,rgba(255,255,255,.05) 100%); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,.2); border-radius: 1.5rem; overflow: hidden; box-shadow: 0 25px 80px rgba(0,0,0,.6), 0 0 0 1px rgba(255,255,255,.1);'>
                <div style='background: linear-gradient(135deg, #3B82F6 0%, #2563EB 100%); color: white; padding: 40px 30px; text-align: center; position: relative; overflow: hidden;'>
                    <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent);'></div>
                    <div style='position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 120px; height: 120px; background: radial-gradient(circle,rgba(255,255,255,.1) 0%,transparent 70%); border-radius: 50%; animation: pulse 3s ease-in-out infinite;'></div>
                    <h1 style='margin: 0; font-size: 36px; font-weight: 700; letter-spacing: 2px; position: relative; z-index: 10;'>LOOK</h1>
                    <p style='margin: 8px 0 0 0; opacity: 0.9; font-size: 14px; text-transform: uppercase; letter-spacing: 3px; position: relative; z-index: 10;'>Lost Object Observation Kit</p>
                </div>
                
                <div style='padding: 40px 30px; position: relative;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <div style='display: inline-flex; align-items: center; justify-content: center; margin-bottom: 20px;'>
                            <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-right: 15px;'></div>
                            <span style='color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;'>Two-Factor Authentication</span>
                            <div style='height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.3),transparent); width: 40px; margin-left: 15px;'></div>
                        </div>
                    </div>
                    
                    <h2 style='color: #fff; margin-bottom: 20px; font-size: 24px; font-weight: 600; text-align: center;'>Secure Verification Required</h2>
                    <p style='color: rgba(255,255,255,.8); font-size: 16px; line-height: 1.6; margin-bottom: 30px; text-align: center;'>
                        Hello {$full_name},<br><br>
                        You're attempting to access the LOOK System. For your security, please use the following verification code:
                    </p>
                    
                    <div style='background: linear-gradient(135deg,rgba(59,130,246,.2) 0%,rgba(37,99,235,.1) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 2px solid rgba(59,130,246,.3); border-radius: 1rem; padding: 30px; text-align: center; margin: 30px 0; position: relative; overflow: hidden;'>
                        <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(59,130,246,.5),transparent);'></div>
                        <div style='position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 150px; height: 150px; background: radial-gradient(circle,rgba(59,130,246,.1) 0%,transparent 70%); border-radius: 50%; animation: pulse 4s ease-in-out infinite;'></div>
                        <p style='margin: 0 0 15px 0; color: rgba(255,255,255,.9); font-size: 14px; text-transform: uppercase; letter-spacing: 2px; font-weight: 600; position: relative; z-index: 10;'>Your Verification Code</p>
                        <div style='font-size: 48px; font-weight: 700; color: #fff; letter-spacing: 12px; margin: 15px 0; text-shadow: 0 0 20px rgba(59,130,246,.5); position: relative; z-index: 10; font-family: \"Courier New\", monospace;'>{$otp_code}</div>
                        <p style='margin: 15px 0 0 0; color: rgba(255,255,255,.7); font-size: 12px; position: relative; z-index: 10;'>
                            <i class='fas fa-clock' style='margin-right: 5px;'></i>This code will expire in 5 minutes
                        </p>
                    </div>
                    
                    <div style='background: linear-gradient(135deg,rgba(239,68,68,.15) 0%,rgba(239,68,68,.05) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(239,68,68,.3); border-radius: 0.75rem; padding: 20px; margin: 20px 0; position: relative;'>
                        <div style='display: flex; align-items: center;'>
                            <div style='width: 40px; height: 40px; background: rgba(239,68,68,.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 15px; flex-shrink: 0;'>
                                <i class='fas fa-shield-alt' style='color: #f87171; font-size: 18px;'></i>
                            </div>
                            <div>
                                <p style='margin: 0; color: #f87171; font-size: 14px; font-weight: 600; margin-bottom: 5px;'>
                                    Security Notice
                                </p>
                                <p style='margin: 0; color: rgba(248,113,113,.9); font-size: 13px; line-height: 1.5;'>
                                    Never share this code with anyone. Our staff will never ask for your verification code.
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <p style='color: rgba(255,255,255,.7); font-size: 14px; margin-top: 30px; text-align: center;'>
                        If you didn't request this code, please ignore this email or contact our support team immediately.
                    </p>
                </div>
                
                <div style='background: linear-gradient(135deg,rgba(0,0,0,.3) 0%,rgba(0,0,0,.1) 100%); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 25px 30px; text-align: center; border-top: 1px solid rgba(255,255,255,.1); position: relative;'>
                    <div style='position: absolute; top: 0; left: 0; right: 0; height: 1px; background: linear-gradient(90deg,transparent,rgba(255,255,255,.2),transparent);'></div>
                    <p style='margin: 0; color: rgba(255,255,255,.6); font-size: 12px; line-height: 1.5; position: relative; z-index: 10;'>
                        © 2024 LOOK System. All rights reserved.<br>
                        <span style='color: rgba(255,255,255,.4);'>This is an automated message, please do not reply.</span>
                    </p>
                </div>
                <style>
                    @keyframes pulse {
                        0%, 100% { transform: scale(1); opacity: 0.1; }
                        50% { transform: scale(1.1); opacity: 0.2; }
                    }
                </style>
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
