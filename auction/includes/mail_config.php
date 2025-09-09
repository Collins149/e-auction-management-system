<?php
require __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function setupMailer() {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings (Gmail example)
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'sifaauctions@gmail.com'; // Your Gmail
        $mail->Password   = 'rniytczkteulwknz'; // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Enable debugging (remove in production)
        $mail->SMTPDebug = 2; // Shows client-server communication
        $mail->Debugoutput = function($str, $level) {
            error_log("PHPMailer debug: $str");
        };

        // Basic email settings
        $mail->setFrom('sifaauctions@gmail.com', 'Auction System'); // Must match your Gmail
        $mail->isHTML(true);
        
        return $mail;
    } catch (Exception $e) {
        error_log("Mailer setup failed: " . $e->getMessage());
        return null;
    }
}