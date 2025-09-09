<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

// Server settings (Gmail example)
$mail->isSMTP();
$mail->Host       = 'smtp.gmail.com';
$mail->SMTPAuth   = true;
$mail->Username   = 'sifaauctions@gmail.com'; // Your full Gmail
$mail->Password   = 'rniytczkteulwknz'; // 16-char app password
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port       = 587;

// Basic email settings
$mail->setFrom('sifaauctions@gmail.com', 'Auction System');
$mail->isHTML(true);