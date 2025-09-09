
<?php
require '../includes/config.php';
require '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_POST['bid_id'])) {  // Added missing parenthesis
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

try {
    // Verify the bid exists and is unpaid
    $stmt = $pdo->prepare("SELECT * FROM bids WHERE id = ? AND is_winner = 1 AND is_paid = 0");
    $stmt->execute([$_POST['bid_id']]);
    $bid = $stmt->fetch();

    if (!$bid) {
        throw new Exception("Invalid or already paid bid");
    }

    // Verify payment with Stripe/PayPal (in production)
    // This is where you'd verify the transaction with the payment provider's API

    // Mark as paid
    $update = $pdo->prepare("UPDATE bids SET 
        is_paid = 1,
        payment_date = NOW(),
        payment_method = ?,
        transaction_id = ?
        WHERE id = ?");
    
    $update->execute([
        $_POST['method'],
        $_POST['transaction_id'],
        $_POST['bid_id']
    ]);

    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}