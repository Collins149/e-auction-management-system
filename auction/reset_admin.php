<?php
require 'includes/config.php';

// Admin credentials to reset
$username = 'admin';
$newPassword = 'admin123'; // You can change this to your preferred password

// Generate new secure hash
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    
    if (!$stmt->fetch()) {
        // Create admin if doesn't exist
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, 'admin')");
        $stmt->execute([$username, $hashedPassword, 'admin@example.com']);
        $action = "created";
    } else {
        // Update existing admin
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hashedPassword, $username]);
        $action = "updated";
    }

    // Display results
    echo "<h1>Admin Password Reset Successful</h1>";
    echo "<p>Admin account was $action with these credentials:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> $username</li>";
    echo "<li><strong>New Password:</strong> $newPassword</li>";
    echo "</ul>";
    echo "<p style='color: red; font-weight: bold;'>IMPORTANT: Delete this file immediately after use!</p>";

} catch (PDOException $e) {
    die("<h1>Error</h1><p>" . $e->getMessage() . "</p>");
}
?>