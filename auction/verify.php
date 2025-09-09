<?php

require __DIR__ . '/vendor/autoload.php';


require 'includes/config.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE verification_token = ? AND token_expires > NOW()");
    $stmt->execute([$token]);
    
    if ($userId = $stmt->fetchColumn()) {
        $pdo->prepare("UPDATE users SET email_verified = TRUE, verification_token = NULL WHERE id = ?")
            ->execute([$userId]);
        header('Location: login.php?verified=1');
    } else {
        header('Location: login.php?error=invalid_token');
    }
    exit();
}
?>