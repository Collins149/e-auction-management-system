<?php
require 'includes/config.php';
require 'includes/functions.php';
require 'includes/auth.php';

redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit();
}

$productId = $_GET['id'];
$product = getProductById($productId);
$bids = getBidsForProduct($productId);
$error = '';

if (!$product) {
    header('Location: index.php');
    exit();
}

// Handle bid submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['bid_amount'])) {
        $bidAmount = (float)$_POST['bid_amount'];
        
        if ($bidAmount <= $product['current_price']) {
            $error = 'Bid must be higher than current price';
        } else {
            if (placeBid($productId, $_SESSION['user_id'], $bidAmount)) {
                // Refresh product data
                $product = getProductById($productId);
                $bids = getBidsForProduct($productId);
            } else {
                $error = 'Failed to place bid';
            }
        }
    }
    
    // Handle review submission
    if (isset($_POST['review_rating'])) {
        $rating = (int)$_POST['review_rating'];
        $comment = trim($_POST['review_comment']);
        
        if ($rating < 1 || $rating > 5) {
            $error = "Please select a valid rating";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Insert review
                $stmt = $pdo->prepare("INSERT INTO reviews 
                                     (product_id, winner_id, seller_id, rating, comment) 
                                     VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $productId,
                    $_SESSION['user_id'],
                    $product['user_id'],
                    $rating,
                    $comment
                ]);
                
                // Update product review status
                $stmt = $pdo->prepare("UPDATE products SET review_status = 'completed' WHERE id = ?");
                $stmt->execute([$productId]);
                
                $pdo->commit();
                $_SESSION['success'] = "Thank you for your review!";
                header("Location: product.php?id=$productId");
                exit();
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Error submitting review: " . $e->getMessage();
            }
        }
    }
}

// Get reviews for this product
$reviews = $pdo->prepare("SELECT r.*, u.username FROM reviews r
                         JOIN users u ON r.winner_id = u.id
                         WHERE r.product_id = ?");
$reviews->execute([$productId]);
$reviews = $reviews->fetchAll();

// Check if current user is the winner and needs to review
$needsToReview = false;
if ($product['status'] === 'ended' && $product['review_status'] === 'pending') {
    $stmt = $pdo->prepare("SELECT 1 FROM bids 
                          WHERE product_id = ? AND user_id = ? AND is_winner = TRUE");
    $stmt->execute([$productId, $_SESSION['user_id']]);
    $needsToReview = (bool)$stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .product-container {
            display: flex;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .product-image {
            max-width: 400px;
            border-radius: 8px;
        }
        .product-details {
            flex: 1;
        }
        .category-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.9em;
            margin-bottom: 10px;
        }
        .vehicle {
            background-color: #4CAF50;
            color: white;
        }
        .electronic {
            background-color: #2196F3;
            color: white;
        }
        .furniture {
            background-color: #ff9800;
            color: white;
        }
        .bid-form, .review-form {
            background: #f9f9f9;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .error {
            color: red;
            margin-bottom: 1rem;
        }
        .winner-badge {
            background: #4CAF50;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-left: 8px;
        }
        .rating-stars {
            display: flex;
            gap: 5px;
            margin: 10px 0;
        }
        .star {
            cursor: pointer;
            font-size: 24px;
        }
        .star.selected {
            color: gold;
        }
        .review-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            margin-bottom: 1rem;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Star rating selection
            document.querySelectorAll('.star').forEach(star => {
                star.addEventListener('click', function() {
                    const rating = this.dataset.rating;
                    document.getElementById('rating-value').value = rating;
                    
                    // Update star display
                    const stars = this.parentElement.querySelectorAll('.star');
                    stars.forEach((s, index) => {
                        s.textContent = index < rating ? '★' : '☆';
                        s.classList.toggle('selected', index < rating);
                    });
                });
            });
            
            // Auto-select first star if clicked
            document.querySelector('.star')?.click();
        });
    </script>
</head>
<body>
    <?php require 'includes/header.php'; ?>

    <main>
        <div class="product-container">
            <?php if ($product['image_path']): ?>
                <img src="<?= htmlspecialchars($product['image_path']) ?>" 
                     alt="<?= htmlspecialchars($product['name']) ?>" 
                     class="product-image">
            <?php endif; ?>
            
            <div class="product-details">
                <h2><?= htmlspecialchars($product['name']) ?></h2>
                <div class="category-badge <?= htmlspecialchars($product['category']) ?>">
                    <?= ucfirst(htmlspecialchars($product['category'])) ?>
                </div>
                <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <p><strong>Starting Price:</strong> $<?= number_format($product['starting_price'], 2) ?></p>
                <p><strong>Current Price:</strong> $<?= number_format($product['current_price'], 2) ?></p>
                <p><strong>End Time:</strong> <?= date('M j, Y H:i:s', strtotime($product['end_time'])) ?></p>
                <p><strong>Status:</strong> 
                    <span class="status-badge status-<?= $product['status'] ?>">
                        <?= ucfirst($product['status']) ?>
                    </span>
                    <?php if ($product['status'] === 'ended' && $product['review_status'] === 'completed'): ?>
                        <span class="status-badge status-reviewed">Reviewed</span>
                    <?php endif; ?>
                </p>
                
                <?php if (strtotime($product['end_time']) > time()): ?>
                    <form method="POST" class="bid-form">
                        <h3>Place a Bid</h3>
                        <?php if ($error && isset($_POST['bid_amount'])): ?>
                            <div class="error"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="bid_amount">Your Bid ($):</label>
                            <input type="number" id="bid_amount" name="bid_amount" 
                                   min="<?= $product['current_price'] + 0.01 ?>" 
                                   step="0.01" required>
                        </div>
                        
                        <button type="submit" class="btn">Place Bid</button>
                    </form>
                <?php else: ?>
                    <p class="ended">Auction has ended</p>
                    
                    <?php 
                    // Show winner information
                    $winner = $pdo->prepare("SELECT u.username FROM bids b
                                           JOIN users u ON b.user_id = u.id
                                           WHERE b.product_id = ? AND b.is_winner = TRUE");
                    $winner->execute([$productId]);
                    $winner = $winner->fetch();
                    ?>
                    
                    <?php if ($winner): ?>
                        <p><strong>Winner:</strong> 
                            <?= htmlspecialchars($winner['username']) ?>
                            <span class="winner-badge">Winner</span>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <h3>Bid History</h3>
        <table class="table">
    <thead>
        <tr>
            <th>Bidder</th>
            <th>Amount</th>
            <th>Time</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($bids as $bid): ?>
            <tr class="<?= $bid['is_current_user'] ? 'user-bid' : '' ?>">
                <td>
                    <?= htmlspecialchars($bid['username']) ?>
                    <?php if ($bid['is_winner']): ?>
                        <span class="winner-badge">Winner</span>
                    <?php endif; ?>
                </td>
                <td>$<?= number_format($bid['amount'], 2) ?></td>
                <td><?= date('M j, Y H:i:s', strtotime($bid['created_at'])) ?></td>
                <td>
                    <?php if ($bid['is_winner']): ?>
                        <span class="status-badge status-won">Won</span>
                    <?php elseif ($bid['is_highest']): ?>
                        <span class="status-badge status-winning">Winning</span>
                    <?php elseif ($bid['is_current_user']): ?>
                        <span class="status-badge status-outbid">Outbid</span>
                    <?php else: ?>
                        <span class="status-badge status-outbid">Outbid</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        
        <?php if (empty($bids)): ?>
            <tr>
                <td colspan="4">No bids yet</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
        
        <!-- Reviews Section -->
        <div class="review-section">
            <h3>Reviews</h3>
            
            <?php if ($needsToReview): ?>
                <div class="review-form">
                    <h4>Leave Your Review</h4>
                    <?php if ($error && isset($_POST['review_rating'])): ?>
                        <div class="error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Rating:</label>
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star" data-rating="<?= $i ?>">☆</span>
                                <?php endfor; ?>
                                <input type="hidden" name="review_rating" id="rating-value" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Comments:</label>
                            <textarea name="review_comment" placeholder="How was your experience?" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn">Submit Review</button>
                    </form>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($reviews)): ?>
                <div class="reviews-list">
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item">
                            <div class="review-header">
                                <span><strong><?= htmlspecialchars($review['username']) ?></strong></span>
                                <span class="review-rating">
                                    <?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?>
                                </span>
                            </div>
                            <div class="review-date">
                                <?= date('M j, Y', strtotime($review['created_at'])) ?>
                            </div>
                            <div class="review-comment">
                                <?= nl2br(htmlspecialchars($review['comment'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>No reviews yet.</p>
            <?php endif; ?>
        </div>
    </main>

    <?php require 'includes/footer.php'; ?>
</body>
</html>