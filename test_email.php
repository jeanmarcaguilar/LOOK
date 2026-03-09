<?php
require 'otp_helper.php';

// Test email sending
$test_email = 'test@example.com'; // Change this to your email for testing
$test_otp = '123456';
$test_name = 'Test User';

echo "Testing OTP email functionality...<br>";

$result = sendOTPEmail($test_email, $test_otp, $test_name);

if ($result) {
    echo "✅ Email sent successfully to: " . htmlspecialchars($test_email) . "<br>";
    echo "Check your inbox for the OTP code: " . htmlspecialchars($test_otp) . "<br>";
} else {
    echo "❌ Failed to send email. Check your mail server configuration.<br>";
    echo "Note: This requires a working mail server (like XAMPP's Mercury or SMTP settings).<br>";
}

echo "<br><strong>Important:</strong> For this to work in production, you need to:<br>";
echo "1. Configure PHP mail settings in php.ini<br>";
echo "2. Set up an SMTP server (like Mercury in XAMPP)<br>";
echo "3. Or use a third-party email service like SendGrid or PHPMailer<br>";
?>
