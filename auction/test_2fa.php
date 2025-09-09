<?php

    require __DIR__ . '/vendor/autoload.php';
    
use PragmaRX\Google2FA\Google2FA;

$google2fa = new Google2FA();
$secret = $google2fa->generateSecretKey();
echo "2FA Secret Key: " . $secret;
?>