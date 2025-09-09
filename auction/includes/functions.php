<?php
require_once 'notification_functions.php'; // Include the notification functions

function getActiveAuctions($category = null) {
    global $pdo;
    
    $sql = "SELECT p.*, u.username as seller_name 
           FROM items p
           JOIN users u ON p.user_id = u.id
           WHERE p.status = 'active' AND p.end_time > NOW()";
    
    $params = [];
    
    if ($category) {
        $sql .= " AND p.category = ?";
        $params[] = $category;
    }
    
    $sql .= " ORDER BY p.end_time ASC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching active auctions: " . $e->getMessage());
        return [];
    }
}

function getProductById($productId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT p.*, u.username as seller_name 
                             FROM items p
                             JOIN users u ON p.user_id = u.id
                             WHERE p.item_id = ?");
        $stmt->execute([$productId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching product: " . $e->getMessage());
        return false;
    }
}

function getBidsForProduct($productId, $userId = null) {
    global $pdo;
    
    try {
        $sql = "SELECT 
                b.*, 
                u.username,
                b.is_winner,
                (b.amount = (SELECT MAX(amount) FROM bids WHERE product_id = b.product_id)) as is_highest,
                (b.user_id = ?) as is_current_user
                FROM bids b
                JOIN users u ON b.user_id = u.id
                WHERE b.product_id = ?
                ORDER BY b.amount DESC";
                
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId ?? 0, $productId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching bids: " . $e->getMessage());
        return [];
    }
}

function getUserById($id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching user: " . $e->getMessage());
        return false;
    }
}

function placeBid($productId, $userId, $amount) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Get current highest bid
        $currentBid = getHighestBid($productId);
        $currentBidder = getHighestBidder($productId);
        
        // 2. Insert new bid
        $stmt = $pdo->prepare("INSERT INTO bids (product_id, user_id, amount) VALUES (?, ?, ?)");
        $stmt->execute([$productId, $userId, $amount]);
        
        // 3. Update product price
        $stmt = $pdo->prepare("UPDATE items SET current_price = ? WHERE item_id = ?");
        $stmt->execute([$amount, $productId]);
        
        // 4. Initialize notifier
        require_once __DIR__ . '/notification_functions.php';
        $notifier = new AuctionNotifications($pdo);
        
        // 5. Always send bid confirmation
        $notifier->sendBidConfirmation($productId, $userId, $amount);
        
        // 6. Send outbid notification if needed
        if ($currentBid > 0 && $currentBidder && $currentBidder != $userId) {
            $notifier->sendOutbidNotification($productId, $currentBidder, $amount);
        }
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Bid placement error: " . $e->getMessage());
        return false;
    }
}

function getHighestBidder($productId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM bids WHERE product_id = ? ORDER BY amount DESC LIMIT 1");
        $stmt->execute([$productId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['user_id'] ?? null;
    } catch (PDOException $e) {
        error_log("Error getting highest bidder: " . $e->getMessage());
        return null;
    }
}

function searchProducts($query, $category = null) {
    global $pdo;
    
    $sql = "SELECT p.*, u.username as seller_name 
           FROM items p
           JOIN users u ON p.user_id = u.id
           WHERE p.status = 'active' AND p.end_time > NOW()";
    
    $params = [];
    
    if (!empty($query)) {
        $sql .= " AND (p.item_name LIKE ? OR p.description LIKE ?)";
        $searchTerm = "%$query%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($category)) {
        $sql .= " AND p.category = ?";
        $params[] = $category;
    }
    
    $sql .= " ORDER BY p.end_time ASC";
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error searching products: " . $e->getMessage());
        return [];
    }
}

function getCategories() {
    return [
        'vehicle' => 'Vehicles',
        'electronic' => 'Electronics',
        'furniture' => 'Furniture'
    ];
}

function getCategoryName($categoryKey) {
    $categories = getCategories();
    return $categories[$categoryKey] ?? 'Unknown Category';
}

function getHighestBid($productId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT MAX(amount) as max_amount FROM bids WHERE product_id = ?");
        $stmt->execute([$productId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['max_amount'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting highest bid: " . $e->getMessage());
        return 0;
    }
}

function getUserBids($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT b.*, p.name as product_name, p.end_time, p.image_path
                              FROM bids b
                              JOIN items p ON b.product_id = p.item_id
                              WHERE b.user_id = ?
                              ORDER BY b.created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching user bids: " . $e->getMessage());
        return [];
    }
}

function getSellerProducts($userId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching seller products: " . $e->getMessage());
        return [];
    }
}

function generateAuctionsReport($filters = []) {
    global $pdo;
    
    try {
        // First update all auction statuses
        if (!function_exists('updateAuctionStatuses')) {
            throw new Exception("updateAuctionStatuses function missing");
        }
        updateAuctionStatuses();
        
        $sql = "SELECT 
                p.item_id,
                p.item_name as name,
                p.description,
                p.starting_price,
                p.current_price,
                p.category,
                p.status,
                p.created_at,
                p.end_time,
                u.username as seller,
                COUNT(b.id) as bid_count,
                MAX(b.amount) as highest_bid,
                (SELECT username FROM users 
                 JOIN bids ON users.id = bids.user_id 
                 WHERE bids.product_id = p.item_id 
                 ORDER BY bids.amount DESC 
                 LIMIT 1) as highest_bidder,
                (SELECT username FROM users 
                 JOIN bids ON users.id = bids.user_id 
                 WHERE bids.product_id = p.item_id 
                 AND bids.is_winner = TRUE
                 LIMIT 1) as winner
            FROM items p
            LEFT JOIN users u ON p.user_id = u.id
            LEFT JOIN bids b ON p.item_id = b.product_id";
        
        $where = [];
        $params = [];
        
        // Apply filters
        if (!empty($filters['status'])) {
            $where[] = "p.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['category'])) {
            $where[] = "p.category = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['date_from'])) {
            $where[] = "p.created_at >= ?";
            $params[] = $filters['date_from'] . ' 00:00:00';
        }
        
        if (!empty($filters['date_to'])) {
            $where[] = "p.created_at <= ?";
            $params[] = $filters['date_to'] . ' 23:59:59';
        }
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        
        $sql .= " GROUP BY p.item_id ORDER BY p.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        if (!$stmt->execute($params)) {
            throw new Exception("Failed to execute query");
        }
        
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ensure all expected fields exist in each result
        foreach ($results as &$row) {
            $row['highest_bidder'] = $row['highest_bidder'] ?? 'None';
            $row['winner'] = $row['winner'] ?? null;
            $row['bid_count'] = $row['bid_count'] ?? 0;
        }
        
        return $results;
        
    } catch (Exception $e) {
        error_log("Report generation error: " . $e->getMessage());
        return [];
    }
}

function timeLeft($endTime) {
    if (empty($endTime)) return 'No end time set';
    
    $now = new DateTime();
    $end = new DateTime($endTime);
    
    if ($end < $now) return 'Ended';
    
    $interval = $now->diff($end);
    $parts = [];
    if ($interval->d > 0) $parts[] = $interval->d . 'd';
    if ($interval->h > 0) $parts[] = $interval->h . 'h';
    if ($interval->i > 0) $parts[] = $interval->i . 'm';
    
    return implode(' ', $parts) ?: 'Less than 1m';
}

function updateAuctionStatuses() {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        // 1. Get all auctions that have ended but not yet processed
        $stmt = $pdo->prepare("SELECT item_id FROM items 
                             WHERE status = 'active' AND end_time <= NOW()");
        $stmt->execute();
        $endedAuctions = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // 2. Update their status
        $stmt = $pdo->prepare("UPDATE items SET status = 'ended' 
                             WHERE status = 'active' AND end_time <= NOW()");
        $stmt->execute();
        
        // 3. Identify winners and send notifications
        $notifier = new AuctionNotifications($pdo);
        
        foreach ($endedAuctions as $auctionId) {
            // Mark the winning bid
            $stmt = $pdo->prepare("UPDATE bids b
                                 SET b.is_winner = TRUE
                                 WHERE b.product_id = ?
                                 AND b.amount = (
                                     SELECT MAX(amount) 
                                     FROM bids 
                                     WHERE product_id = ?
                                 )");
            $stmt->execute([$auctionId, $auctionId]);
            
            // Send notifications
            $notifier->sendAuctionEndedNotifications($auctionId);
            $notifier->sendWinningNotification($auctionId);
        }
        
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error updating auction statuses: " . $e->getMessage());
        return false;
    }
}

function getAuctionParticipants($productId) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT DISTINCT user_id FROM bids WHERE product_id = ?");
        $stmt->execute([$productId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Error getting auction participants: " . $e->getMessage());
        return [];
    }
}