<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotAdmin();

// Validate user ID
$user_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($user_id === false || $user_id === null) {
    $_SESSION['error'] = "Invalid user ID specified";
    header("Location: users.php");
    exit();
}

try {
    // Get user details
    $stmt = $pdo->prepare("SELECT id, username, is_active FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['error'] = "User not found";
        header("Location: users.php");
        exit();
    }

    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validate CSRF token if you have one
        // if (!validateCsrfToken($_POST['csrf_token'])) {
        //     $_SESSION['error'] = "Invalid request";
        //     header("Location: users.php");
        //     exit();
        // }
        
        $action = filter_input(INPUT_POST, 'action', FILTER_SANITIZE_STRING);
        
        if (!in_array($action, ['deactivate', 'activate'])) {
            $_SESSION['error'] = "Invalid action";
            header("Location: users.php");
            exit();
        }
        
        $new_status = $action === 'deactivate' ? 0 : 1;
        
        $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->execute([$new_status, $user_id]);
        
        $action_text = $new_status ? 'reactivated' : 'deactivated';
        $_SESSION['success'] = "User '{$user['username']}' has been $action_text successfully";
        header("Location: users.php");
        exit();
    }
} catch (PDOException $e) {
    error_log("Database error in deactivate_user.php: " . $e->getMessage());
    $_SESSION['error'] = "A database error occurred";
    header("Location: users.php");
    exit();
}

$pageTitle = $user['is_active'] ? "Deactivate User" : "Reactivate User";
require __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <h1><?= $user['is_active'] ? "Deactivate User" : "Reactivate User" ?></h1>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <div class="confirmation-box">
        <p>Are you sure you want to <?= $user['is_active'] ? "deactivate" : "reactivate" ?> the user:</p>
        <p><strong>ID:</strong> <?= $user['id'] ?></p>
        <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
        <p><strong>Current Status:</strong> 
            <span class="status-badge status-<?= $user['is_active'] ? 'active' : 'inactive' ?>">
                <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
            </span>
        </p>
        
        <form method="POST">
            <input type="hidden" name="action" value="<?= $user['is_active'] ? 'deactivate' : 'activate' ?>">
            <!-- Add CSRF token if you're using one -->
            <!-- <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>"> -->
            
            <button type="submit" class="btn btn-danger">
                <?= $user['is_active'] ? "Deactivate User" : "Reactivate User" ?>
            </button>
            <a href="users.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>