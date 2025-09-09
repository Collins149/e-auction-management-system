<?php



require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $userId = (int)$_POST['user_id'];
    $newRole = $_POST['new_role'] === 'admin' ? 'admin' : 'user';
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$newRole, $userId]);
        
        header("Location: users.php");
        exit();
    } catch (PDOException $e) {
        die("Error changing role: " . $e->getMessage());
    }
} else {
    header("Location: users.php");
    exit();
}
?>