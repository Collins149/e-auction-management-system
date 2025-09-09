<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/vendor/autoload.php';

$mail = new PHPMailer\PHPMailer\PHPMailer(true);

try {
    $mail->SMTPDebug = 3;
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    
    $mail->setFrom(NOREPLY_EMAIL, 'Test');
    $mail->addAddress(SMTP_USER); // Send to yourself
    
    $mail->Subject = 'Simple Test';
    $mail->Body = 'This is a test email body';
    
    $mail->send();
    echo "Email sent successfully! Check your inbox.";
} catch (Exception $e) {
    echo "Error: {$mail->ErrorInfo}";
    error_log("Email test failed: " . $e->getMessage());
}