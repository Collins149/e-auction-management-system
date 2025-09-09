<?php
require __DIR__ . '/vendor/autoload.php';
require 'includes/config.php';
require 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        // ====== CHANGES START HERE ======
        if ($user['twofa_enabled']) {
            // Store user data temporarily WITHOUT logging in
            $_SESSION['2fa_required'] = true;
            $_SESSION['temp_user'] = $user; // Store entire user array
            
            header('Location: verify_2fa.php');
            exit();
        } else {
            // No 2FA required - log in directly
            loginUser($user);
            
            if (isAdmin()) {
                header('Location: admin/dashboard.php');
            } else {
                header('Location: index.php');
            }
            exit();
        }
        // ====== CHANGES END HERE ======
    } else {
        $error = 'Invalid username or password';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <h1>Auction Site</h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="register.php">Register</a>
        </nav>
    </header>

    <main>
        <div class="form-container">
            <h2>Login</h2>
            
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn">Login</button>
            </form>
            
            <p class="mt-2">Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </main>
</body>
</html>