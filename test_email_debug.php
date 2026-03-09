<?php
// Test email functionality
require_once 'vendor/autoload.php';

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
    $mail->setFrom('jeanmarcaguilar829@gmail.com', 'LOOK System Test');
    $mail->addAddress('jeanmarcaguilar829@gmail.com', 'Test Recipient');
    $mail->addReplyTo('jeanmarcaguilar829@gmail.com', 'LOOK System');
    
    // Content
    $mail->isHTML(true);
    $mail->Subject = 'TEST: LOOK System Email Functionality';
    
    $mail->Body = "
    <html>
    <body style='font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 20px;'>
        <div style='max-width: 600px; margin: 0 auto; background-color: white; border-radius: 10px; padding: 30px; text-align: center;'>
            <h1 style='color: #10b981;'>📧 Email Test</h1>
            <p style='color: #333;'>This is a test email from the LOOK system to verify email functionality is working.</p>
        </div>
    </body>
    </html>";
    
    $mail->AltBody = 'This is a test email from the LOOK system to verify email functionality is working.';
    
    echo "Attempting to send test email...";
    $send_result = $mail->send();
    
    if ($send_result) {
        echo "✅ SUCCESS: Test email sent successfully!";
    } else {
        echo "❌ FAILED: Test email not sent.";
        echo "<br>PHPMailer Error: " . $mail->ErrorInfo;
    }
    
} catch (Exception $e) {
    echo "❌ EXCEPTION: " . $e->getMessage();
    echo "<br>Trace: " . $e->getTraceAsString();
}
?>
