<?php
require __DIR__ . '/vendor/autoload.php';
require 'includes/config.php';
require 'includes/auth.php';

use PragmaRX\Google2FA\Google2FA;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Redirect if 2FA is not required
if (!isset($_SESSION['2fa_required'])) {  // Added missing parenthesis
    header('Location: login.php');
    exit();
}

$google2fa = new Google2FA();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']);
    
    // Get stored user data from session
    $user = $_SESSION['temp_user'];
    $secret = $user['twofa_secret'];
    
    // Verify 2FA code
    if ($google2fa->verifyKey($secret, $code)) {
        // Successful verification - log user in
        loginUser($user);
        
        // Clear temporary session data
        unset($_SESSION['2fa_required'], $_SESSION['temp_user']);
        
        // Redirect based on role
        if (isAdmin()) {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit();
    } else {
        $error = "Invalid verification code. Please try again.";
    }
}


z
?>
<!DOCTYPE html>
<html lang="en">
<head
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify 2FA Code - Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <h1>Auction Site</h1>
    </header>

    <main>
        <div class="form-container">
            <h2>Two-Factor Authentication</h2>
            
            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="code">Enter 6-digit code from your authenticator app:</label>
                    <input type="text" id="code" name="code" pattern="\d{6}" title="6-digit code" required>
                </div>
                
                <button type="submit" class="btn">Verify</button>
            </form>
            
            <p class="mt-2">
                <a href="login.php">Back to Login</a>
            </p>
        </div>
    </main>
</body>
</html>