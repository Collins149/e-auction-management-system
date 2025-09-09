<?php

require __DIR__ . '/vendor/autoload.php';

require 'includes/config.php';
require 'includes/auth.php';
require 'vendor/autoload.php';

use PragmaRX\Google2FA\Google2FA;

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$google2fa = new Google2FA();
$secret = $google2fa->generateSecretKey();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['code'];
    
    if ($google2fa->verifyKey($secret, $code)) {
        $stmt = $pdo->prepare("UPDATE users SET twofa_secret = ?, twofa_enabled = TRUE WHERE id = ?");
        $stmt->execute([$secret, $_SESSION['user_id']]);
        header('Location: dashboard.php?2fa=success');
        exit();
    } else {
        $error = "Invalid verification code";
    }
}

$qrCodeUrl = $google2fa->getQRCodeUrl(
    'Auction Site',
    $_SESSION['user_email'],
    $secret
);

// Display QR code and form
?>
<!DOCTYPE html>
<html>
<head>
    <title>Setup 2FA</title>
</head>
<body>
    <h1>Setup Two-Factor Authentication</h1>
    <?php if (isset($error)): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>
    <p>Scan this QR code with your authenticator app:</p>
    <img src="https://chart.googleapis.com/chart?chs=200x200&cht=qr&chl=<?= urlencode($qrCodeUrl) ?>">
    <form method="POST">
        <label>Enter verification code:</label>
        <input type="text" name="code" required>
        <input type="hidden" name="secret" value="<?= $secret ?>">
        <button type="submit">Verify</button>
    </form>
</body>
</html>