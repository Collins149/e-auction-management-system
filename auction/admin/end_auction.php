<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productId = (int)$_POST['product_id'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Mark auction as ended
        $stmt = $pdo->prepare("UPDATE products SET status = 'ended', review_status = 'pending' WHERE id = ?");
        $stmt->execute([$productId]);
        
        // 2. Find the winning bid
        $stmt = $pdo->prepare("SELECT * FROM bids WHERE product_id = ? ORDER BY amount DESC LIMIT 1");
        $stmt->execute([$productId]);
        $winningBid = $stmt->fetch();
        
        if ($winningBid) {
            // 3. Mark bid as winner
            $stmt = $pdo->prepare("UPDATE bids SET is_winner = TRUE WHERE id = ?");
            $stmt->execute([$winningBid['id']]);
            
            // 4. Mark other bids as not winning
            $stmt = $pdo->prepare("UPDATE bids SET is_winner = FALSE WHERE product_id = ? AND id != ?");
            $stmt->execute([$productId, $winningBid['id']]);
            
            // 5. Notify winner (you'll need to implement this function)
            notifyWinner($winningBid['user_id'], $productId);
        }
        
        $pdo->commit();
        
        $_SESSION['success'] = "Auction ended successfully. Winner notified.";
        header("Location: products.php");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error ending auction: " . $e->getMessage();
        header("Location: products.php");
        exit();
    }
} else {
    $_SESSION['error'] = "Invalid request";
    header("Location: products.php");
    exit();
}

function notifyWinner($userId, $productId) {
    global $pdo;
    // Implement your notification system (email, in-app, etc.)
    // Example:
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
    $stmt->execute([$userId, "You won an auction! Please leave a review.", "auction_won"]);
}
?>