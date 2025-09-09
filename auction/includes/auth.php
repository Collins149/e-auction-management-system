<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && 
           (!isset($_SESSION['2fa_required']) || isset($_SESSION['2fa_verified']));
}

function isAdmin() {
    if (!isLoggedIn()) return false;
    
    // Fetch fresh admin status from database for security
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        return ($user && $user['role'] === 'admin');
    } catch (PDOException $e) {
        error_log("Admin check failed: " . $e->getMessage());
        return false;
    }
}

function loginUser($user) {
    // Store temporary session until 2FA completes
    $_SESSION['temp_user'] = $user;
    
    if ($user['twofa_enabled'] ?? false) {
        $_SESSION['2fa_required'] = true;
        header('Location: verify_2fa.php');
        exit();
    } else {
        completeLogin($user);
    }
}

function completeLogin($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = [
        'id' => $user['id'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role'] ?? 'user',
        'twofa_enabled' => $user['twofa_enabled'] ?? false
    ];
    unset($_SESSION['2fa_required'], $_SESSION['temp_user']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        // Store requested URL for redirect after login
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: login.php");
        exit();
    }
}

function redirectIfNotAdmin() {
    redirectIfNotLoggedIn();
    
    if (!isAdmin()) {
        $_SESSION['error'] = "Admin access required";
        header("Location: index.php");
        exit();
    }
}

function enforce2FA() {
    if (isLoggedIn() && ($_SESSION['user']['twofa_enabled'] ?? false)) {
        if (!isset($_SESSION['2fa_verified'])) {
            $_SESSION['2fa_required'] = true;
            $_SESSION['temp_user'] = $_SESSION['user'];
            unset($_SESSION['user_id'], $_SESSION['user']);
            header('Location: verify_2fa.php');
            exit();
        }
    }
}

// New: Secure session regeneration
function regenerateSession() {
    session_regenerate_id(true);
    $_SESSION['last_activity'] = time();
}

// New: Check session activity timeout (30 minutes)
function checkSessionTimeout() {
    $timeout = 1800; // 30 minutes in seconds
    if (isset($_SESSION['last_activity']) && 
        (time() - $_SESSION['last_activity']) > $timeout) {
        session_unset();
        session_destroy();
        header("Location: login.php?timeout=1");
        exit();
    }
    $_SESSION['last_activity'] = time();
}
?>