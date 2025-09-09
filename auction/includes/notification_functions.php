<?php
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/config.php';

class AuctionNotifications {
    private $pdo;
    private $mailer;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->initializeMailer();
    }
    
    private function initializeMailer() {
        $this->mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Enable verbose debugging (temporarily)
        $this->mailer->SMTPDebug = 2;
        $this->mailer->Debugoutput = function($str, $level) {
            error_log("PHPMailer: $str");
        };

        $this->mailer->isSMTP();
        $this->mailer->Host = SMTP_HOST;
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = SMTP_USER;
        $this->mailer->Password = SMTP_PASS;
        $this->mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port = SMTP_PORT;
        $this->mailer->setFrom(NOREPLY_EMAIL, 'Auction System');
        $this->mailer->isHTML(true);
    }

    private function getProductDetails($productId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, u.username as seller_name, u.email as seller_email 
                FROM products p
                JOIN users u ON p.user_id = u.id
                WHERE p.id = ?
            ");
            $stmt->execute([$productId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting product details: " . $e->getMessage());
            return false;
        }
    }

    private function getUserDetails($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, email, username as name 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting user details: " . $e->getMessage());
            return false;
        }
    }

    private function getAuctionDetails($auctionId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, MAX(b.amount) as final_price, b.user_id as winner_id 
                FROM products p 
                LEFT JOIN bids b ON p.id = b.product_id 
                WHERE p.id = ?
                GROUP BY p.id
            ");
            $stmt->execute([$auctionId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting auction details: " . $e->getMessage());
            return false;
        }
    }

    private function getAuctionParticipants($auctionId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT user_id 
                FROM bids 
                WHERE product_id = ?
            ");
            $stmt->execute([$auctionId]);
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Error getting auction participants: " . $e->getMessage());
            return [];
        }
    }

    public function sendBidConfirmation($productId, $userId, $amount) {
        try {
            $product = $this->getProductDetails($productId);
            $user = $this->getUserDetails($userId);
            
            if (!$product || !$user) {
                throw new Exception("Failed to get product or user details");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = "Bid Confirmation: {$product['name']}";
            $this->mailer->Body = $this->createBidConfirmationTemplate($product, $amount);
            $this->mailer->AltBody = strip_tags($this->createBidConfirmationTemplate($product, $amount));
            
            if (!$this->mailer->send()) {
                throw new Exception("Failed to send bid confirmation: " . $this->mailer->ErrorInfo);
            }

            $this->logNotification($userId, $productId, 'bid_placed', $this->mailer->Body);
            return true;
        } catch (Exception $e) {
            error_log("Bid confirmation error: " . $e->getMessage());
            return false;
        }
    }

    public function sendOutbidNotification($productId, $outbidUserId, $newBidAmount) {
        try {
            $product = $this->getProductDetails($productId);
            $user = $this->getUserDetails($outbidUserId);
            
            if (!$product || !$user) {
                throw new Exception("Failed to get product or user details");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = "You've been outbid on {$product['name']}";
            $this->mailer->Body = $this->createOutbidEmailTemplate($product, $newBidAmount);
            $this->mailer->AltBody = strip_tags($this->createOutbidEmailTemplate($product, $newBidAmount));
            
            if (!$this->mailer->send()) {
                throw new Exception("Failed to send outbid email: " . $this->mailer->ErrorInfo);
            }

            $this->logNotification($outbidUserId, $productId, 'outbid', $this->mailer->Body);
            return true;
            
        } catch (Exception $e) {
            error_log("Outbid notification error: " . $e->getMessage());
            return false;
        }
    }

    public function sendAuctionEndedNotifications($auctionId) {
        try {
            $auction = $this->getAuctionDetails($auctionId);
            if (!$auction) {
                throw new Exception("Failed to get auction details");
            }

            $participants = $this->getAuctionParticipants($auctionId);
            foreach ($participants as $userId) {
                $user = $this->getUserDetails($userId);
                if (!$user) continue;

                $this->mailer->clearAddresses();
                $this->mailer->addAddress($user['email'], $user['name']);
                $this->mailer->Subject = "Auction Ended: {$auction['name']}";
                $this->mailer->Body = $this->createAuctionEndedTemplate($auction, false);
                $this->mailer->AltBody = strip_tags($this->createAuctionEndedTemplate($auction, false));
                
                if ($this->mailer->send()) {
                    $this->logNotification($userId, $auctionId, 'auction_ended', $this->mailer->Body);
                }
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Auction ended notification error: " . $e->getMessage());
            return false;
        }
    }

    public function sendWinningNotification($auctionId) {
        try {
            $auction = $this->getAuctionDetails($auctionId);
            if (!$auction || !$auction['winner_id']) {
                throw new Exception("Invalid auction or no winner");
            }

            $user = $this->getUserDetails($auction['winner_id']);
            if (!$user) {
                throw new Exception("Winner user not found");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = "You Won: {$auction['name']}";
            $this->mailer->Body = $this->createAuctionEndedTemplate($auction, true);
            $this->mailer->AltBody = strip_tags($this->createAuctionEndedTemplate($auction, true));
            
            if (!$this->mailer->send()) {
                throw new Exception("Failed to send winning email: " . $this->mailer->ErrorInfo);
            }

            $this->logNotification($auction['winner_id'], $auctionId, 'won', $this->mailer->Body);
            return true;
        } catch (Exception $e) {
            error_log("Winning notification error: " . $e->getMessage());
            return false;
        }
    }

    private function createBidConfirmationTemplate($product, $amount) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; }
                .header { background-color: #f5f5f5; padding: 15px; text-align: center; }
                .content { padding: 20px; }
                .button { display: inline-block; padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 4px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Bid Confirmation</h2>
                </div>
                <div class='content'>
                    <p>Thank you for your bid of <strong>$" . number_format($amount, 2) . "</strong> on <strong>{$product['name']}</strong>.</p>
                    <p><a href='" . SITE_URL . "/product.php?id={$product['id']}' class='button'>View Auction</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function createOutbidEmailTemplate($product, $newBidAmount) {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; }
                .header { background-color: #f5f5f5; padding: 15px; text-align: center; }
                .content { padding: 20px; }
                .button { display: inline-block; padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 4px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>You've been outbid!</h2>
                </div>
                <div class='content'>
                    <p>Your bid on <strong>{$product['name']}</strong> has been exceeded.</p>
                    <p>The new highest bid is <strong>$" . number_format($newBidAmount, 2) . "</strong></p>
                    <p><a href='" . SITE_URL . "/product.php?id={$product['id']}' class='button'>View Auction</a></p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function createAuctionEndedTemplate($auction, $isWinner) {
        $title = $isWinner ? "Congratulations! You won!" : "Auction Ended";
        $message = $isWinner 
            ? "You won <strong>{$auction['name']}</strong> for <strong>$" . number_format($auction['final_price'] ?? 0, 2) . "</strong>."
            : "The auction for <strong>{$auction['name']}</strong> has ended.";
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; }
                .header { background-color: #f5f5f5; padding: 15px; text-align: center; }
                .content { padding: 20px; }
                .button { display: inline-block; padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 4px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Auction System Notification</h2>
                </div>
                <div class='content'>
                    <h3>$title</h3>
                    <p>$message</p>
                    " . ($isWinner ? "<p><a href='" . SITE_URL . "/payment.php?auction_id={$auction['id']}' class='button'>Complete Purchase</a></p>" : "") . "
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function logNotification($userId, $productId, $type, $message) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO notifications 
                (user_id, product_id, type, message, created_at) 
                VALUES (?, ?, ?, ?, NOW())
            ");
            return $stmt->execute([$userId, $productId, $type, $message]);
        } catch (PDOException $e) {
            error_log("Notification logging failed: " . $e->getMessage());
            return false;
        }
    }
}