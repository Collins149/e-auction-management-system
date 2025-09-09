<<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['user_id'])) {
    $_SESSION['error'] = "Invalid request";
    header("Location: users.php");
    exit();
}

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if ($userId === false || $userId <= 0) {
    $_SESSION['error'] = "Invalid user ID";
    header("Location: users.php");
    exit();
}

if ($userId == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account";
    header("Location: users.php");
    exit();
}

try {
    $pdo->beginTransaction();
    
    // Disable foreign key checks temporarily
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Delete dependent records
    $stmt = $pdo->prepare("DELETE FROM bids WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE user_id = ?");
    $stmt->execute([$userId]);
    
    // Delete the user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    if ($stmt->rowCount() > 0) {
        $pdo->commit();
        $_SESSION['success'] = "User and all associated data deleted successfully";
    } else {
        $pdo->rollBack();
        $_SESSION['error'] = "User not found or already deleted";
    }
} catch (PDOException $e) {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1"); // Ensure re-enable if error occurs
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    error_log("Delete User Error: " . $e->getMessage());
}

header("Location: users.php");
exit();
?>