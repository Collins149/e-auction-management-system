<?php
require __DIR__ . '/mail_config.php';
require __DIR__ . '/../vendor/autoload.php';

class AuctionNotifications {
    private $pdo;
    private $mailer;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->initializeMailer();
    }
    
    private function initializeMailer() {
        $this->mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        $this->mailer->isSMTP();
        $this->mailer->Host = SMTP_HOST;
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = SMTP_USER;
        $this->mailer->Password = SMTP_PASS;
        $this->mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port = SMTP_PORT;
        $this->mailer->setFrom(NOREPLY_EMAIL, 'Auction System');
        $this->mailer->isHTML(true);
        
        // Enable debugging if needed
        // $this->mailer->SMTPDebug = 2;
        // $this->mailer->Debugoutput = function($str, $level) {
        //     error_log("PHPMailer: $str");
        // };
    }

    // Add this method to get product details (was missing)
    private function getProductDetails($productId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT p.*, u.username as seller_name 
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

    public function sendOutbidNotification($auctionId, $outbidUserId, $newBidAmount) {
        try {
            $auction = $this->getAuctionDetails($auctionId);
            $user = $this->getUserDetails($outbidUserId);
            
            if (!$auction || !$user) {
                throw new Exception("Failed to get auction or user details");
            }

            $this->mailer->clearAddresses();
            $this->mailer->addAddress($user['email'], $user['name']);
            $this->mailer->Subject = "You've been outbid on {$auction['item_name']}";
            $this->mailer->Body = $this->createOutbidEmailTemplate($auction, $newBidAmount);
            
            if (!$this->mailer->send()) {
                throw new Exception("Failed to send outbid email: " . $this->mailer->ErrorInfo);
            }

            $this->logNotification($outbidUserId, $auctionId, 'outbid', $this->mailer->Body);
            return true;
            
        } catch (Exception $e) {
            error_log("Outbid notification error: " . $e->getMessage());
            return false;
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

    private function createOutbidEmailTemplate($auction, $newBidAmount) {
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
                .footer { margin-top: 20px; font-size: 0.8em; color: #666; text-align: center; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Auction System Notification</h2>
                </div>
                <div class='content'>
                    <h3>You've been outbid!</h3>
                    <p>Your bid on <strong>{$auction['item_name']}</strong> has been exceeded.</p>
                    <p>The new highest bid is <strong>$" . number_format($newBidAmount, 2) . "</strong></p>
                    <p><a href='" . SITE_URL . "/auction.php?id={$auction['id']}' class='button'>View Auction</a></p>
                </div>
                <div class='footer'>
                    <p>You received this email because you participated in this auction.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    public function sendAuctionEndedNotifications($auctionId) {
        try {
            $auction = $this->getAuctionDetails($auctionId);
            if (!$auction) {
                throw new Exception("Failed to get auction details");
            }

            $participants = $this->pdo->prepare("
                SELECT DISTINCT user_id 
                FROM bids 
                WHERE auction_id = ? AND user_id != ?
            ")->execute([$auctionId, $auction['winner_id']])->fetchAll();

            foreach ($participants as $participant) {
                $user = $this->getUserDetails($participant['user_id']);
                if (!$user) continue;

                $this->mailer->clearAddresses();
                $this->mailer->addAddress($user['email'], $user['name']);
                $this->mailer->Subject = "Auction ended: {$auction['item_name']}";
                $this->mailer->Body = $this->createEndedEmailTemplate($auction, false);
                
                if ($this->mailer->send()) {
                    $this->logNotification($participant['user_id'], $auctionId, 'ended', $this->mailer->Body);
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
            $this->mailer->Subject = "You won: {$auction['item_name']}";
            $this->mailer->Body = $this->createEndedEmailTemplate($auction, true);
            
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

    private function createEndedEmailTemplate($auction, $isWinner) {
        $title = $isWinner ? "Congratulations! You won!" : "Auction Ended";
        $message = $isWinner 
            ? "You won <strong>{$auction['item_name']}</strong> for <strong>$" . number_format($auction['final_price'], 2) . "</strong>. Please proceed to payment within 48 hours."
            : "The auction for <strong>{$auction['item_name']}</strong> has ended. The winning bid was <strong>$" . number_format($auction['final_price'], 2) . "</strong>.";

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; }
                .header { background-color: " . ($isWinner ? '#e8f5e9' : '#f5f5f5') . "; padding: 15px; text-align: center; }
                .content { padding: 20px; }
                .button { display: inline-block; padding: 10px 20px; background: #0066cc; color: white; text-decoration: none; border-radius: 4px; }
                .footer { margin-top: 20px; font-size: 0.8em; color: #666; text-align: center; }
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
                    <p><a href='" . SITE_URL . "/auction.php?id={$auction['id']}' class='button'>View Auction Details</a></p>
                    " . ($isWinner ? "<p><a href='" . SITE_URL . "/payment.php?auction_id={$auction['id']}' class='button'>Proceed to Payment</a></p>" : "") . "
                </div>
                <div class='footer'>
                    <p>You received this email because you participated in this auction.</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    private function getAuctionDetails($auctionId) {
        $stmt = $this->pdo->prepare("
            SELECT a.*, MAX(b.amount) as final_price, b.user_id as winner_id 
            FROM auctions a 
            JOIN bids b ON a.id = b.auction_id 
            WHERE a.id = ?
            GROUP BY a.id
        ");
        $stmt->execute([$auctionId]);
        return $stmt->fetch();
    }
    
    private function getUserDetails($userId) {
        $stmt = $this->pdo->prepare("
            SELECT email, name 
            FROM users 
            WHERE id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    private function logNotification($userId, $auctionId, $type, $message) {
        $stmt = $this->pdo->prepare("
            INSERT INTO notifications 
            (user_id, auction_id, type, message) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $auctionId, $type, $message]);
    }
}

// Constants should be defined in your config.php
//defined('SMTP_HOST') or define('SMTP_HOST', 'smtp.gmail.com');
//defined('SMTP_PORT') or define('SMTP_PORT', 587);
//defined('SMTP_USER') or define('SMTP_USER', 'sifaauctions@gmail.com');
//defined('SMTP_PASS') or define('SMTP_PASS', 'rniytczkteulwknz');
//defined('NOREPLY_EMAIL') or define('NOREPLY_EMAIL', 'noreply@yourauctionsite.com');
//defined('SITE_URL') or define('SITE_URL', 'https://yourauctionsite.com');
?>