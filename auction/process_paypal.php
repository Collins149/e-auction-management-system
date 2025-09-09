<?php
require '../includes/config.php';
require '../includes/functions.php';

header('Content-Type: application/json');

// 1. Verify payment
$paymentId = $_POST['paymentID'];
$payerId = $_POST['payerID'];

$apiContext = new \PayPal\Rest\ApiContext(
    new \PayPal\Auth\OAuthTokenCredential(
        PAYPAL_CLIENT_ID,
        PAYPAL_SECRET
    )
);

$payment = \PayPal\Api\Payment::get($paymentId, $apiContext);
$execution = new \PayPal\Api\PaymentExecution();
$execution->setPayerId($payerId);

try {
    // 2. Execute payment
    $result = $payment->execute($execution, $apiContext);
    
    // 3. Update database
    $stmt = $pdo->prepare("UPDATE bids SET 
        is_paid = 1,
        payment_date = NOW(),
        payment_method = 'paypal',
        transaction_id = ?
        WHERE id = ?");
    
    $stmt->execute([$paymentId, $_POST['bid_id']]);

    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}