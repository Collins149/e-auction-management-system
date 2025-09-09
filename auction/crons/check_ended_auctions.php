<?php
require 'notification_functions.php';

// Get auctions that ended but haven't been processed
$stmt = $pdo->query("SELECT id FROM auctions 
                    WHERE end_time < NOW() 
                    AND status = 'active'");
$endedAuctions = $stmt->fetchAll();

foreach ($endedAuctions as $auction) {
    // Mark auction as completed
    $pdo->prepare("UPDATE auctions SET status = 'ended' WHERE id = ?")
        ->execute([$auction['id']]);
    
    // Notify participants
    $notifier->sendAuctionEndedNotifications($auction['id']);
    
    // Notify winner
    $notifier->sendWinningNotification($auction['id']);
}
