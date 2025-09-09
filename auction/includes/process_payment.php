<?php
require __DIR__ . '/../config.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/auth.php';

header('Content-Type: application/json');

// Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get POST data (from fetch request)
$data = json_decode(file_get_contents('php://input'), true);

try {
    $pdo->beginTransaction();
    
    // Verify the bid belongs to the user and is unpaid
    $stmt = $pdo->prepare("SELECT b.*, p.name as product_name 
                          FROM bids b
                          JOIN products p ON b.product_id = p.id
                          WHERE b.id = ? AND b.user_id = ? AND b.is_winner = 1 AND b.is_paid = 0");
    $stmt->execute([$data['bid_id'], $_SESSION['user_id']]);
    $bid = $stmt->fetch();
    
    if (!$bid) {
        throw new Exception("Invalid bid or already paid");
    }
    
    // Process payment based on type
    if ($data['payment_type'] === 'stripe') {
        // Process Stripe payment
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
        
        $paymentIntent = \Stripe\PaymentIntent::create([
            'amount' => $data['amount'] * 100, // in cents
            'currency' => 'usd',
            'payment_method' => $data['payment_method'],
            'confirm' => true,
            'return_url' => SITE_URL . '/user/dashboard.php',
        ]);
        
        $transactionId = $paymentIntent->id;
    } elseif ($data['payment_type'] === 'paypal') {
        // PayPal transaction already completed client-side
        $transactionId = $data['transaction_id'];
    } else {
        throw new Exception("Invalid payment method");
    }
    
    // Update bid as paid
    $stmt = $pdo->prepare("UPDATE bids SET 
                          is_paid = 1,
                          payment_date = NOW(),
                          payment_method = ?,
                          transaction_id = ?
                          WHERE id = ?");
    $stmt->execute([$data['payment_type'], $transactionId, $data['bid_id']]);
    
    // Update product status if needed
    $stmt = $pdo->prepare("UPDATE products SET status = 'completed' 
                          WHERE id = (SELECT product_id FROM bids WHERE id = ?)");
    $stmt->execute([$data['bid_id']]);
    
    $pdo->commit();
    
    // Send confirmation email
    $user = getUserById($_SESSION['user_id']);
    $subject = "Payment Confirmation for {$bid['product_name']}";
    $message = "Thank you for your payment of $".number_format($data['amount'], 2)." for {$bid['product_name']}.\n\n";
    $message .= "Transaction ID: $transactionId\n";
    sendEmail($user['email'], $subject, $message);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>