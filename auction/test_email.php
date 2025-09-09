<?php


require 'mail_config.php';

try {
    // Recipients
    $mail->setFrom('from@example.com', 'Auction System');
    $mail->addAddress('mumokatala@gmail.com', 'Test User');     // Add a recipient
    
    // Content
    $mail->isHTML(true);                                  // Set email format to HTML
    $mail->Subject = 'Test Notification from Auction System';
    $mail->Body    = 'This is a test email to verify PHPMailer is working';
    $mail->AltBody = 'This is a test email to verify PHPMailer is working';
    
    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}