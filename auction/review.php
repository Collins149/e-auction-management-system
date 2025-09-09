<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotLoggedIn();

$error = '';
$success = '';

// Check if user has won any auctions needing review
$stmt = $pdo->prepare("SELECT p.* FROM products p
                      JOIN bids b ON p.id = b.product_id
                      WHERE b.user_id = ? AND b.is_winner = TRUE 
                      AND p.review_status = 'pending' AND b.is_paid = TRUE");
$stmt->execute([$_SESSION['user_id']]);
$productsForReview = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productId = (int)$_POST['product_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim(htmlspecialchars($_POST['comment'], ENT_QUOTES, 'UTF-8'));
    
    // Validate rating
    if ($rating < 1 || $rating > 5) {
        $error = "Please select a valid rating (1-5 stars)";
    } else {
        try {
            $pdo->beginTransaction();
            
            // 1. Verify user actually won this product
            $stmt = $pdo->prepare("SELECT p.user_id FROM products p
                                  JOIN bids b ON p.id = b.product_id
                                  WHERE p.id = ? AND b.user_id = ? 
                                  AND b.is_winner = TRUE AND p.review_status = 'pending'");
            $stmt->execute([$productId, $_SESSION['user_id']]);
            $product = $stmt->fetch();
            
            if (!$product) {
                throw new Exception("You cannot review this product");
            }
            
            // 2. Check if review already exists
            $stmt = $pdo->prepare("SELECT id FROM reviews 
                                 WHERE product_id = ? AND winner_id = ?");
            $stmt->execute([$productId, $_SESSION['user_id']]);
            
            if ($stmt->rowCount() > 0) {
                throw new Exception("You've already reviewed this product");
            }
            
            // 3. Insert review
            $stmt = $pdo->prepare("INSERT INTO reviews 
                                 (product_id, winner_id, seller_id, rating, comment, created_at) 
                                 VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $productId,
                $_SESSION['user_id'],
                $product['user_id'],
                $rating,
                $comment
            ]);
            
            // 4. Update product review status
            $stmt = $pdo->prepare("UPDATE products SET review_status = 'completed' WHERE id = ?");
            $stmt->execute([$productId]);
            
            // 5. Update seller's average rating
            $stmt = $pdo->prepare("UPDATE users u
                                 SET average_rating = (
                                     SELECT AVG(rating) FROM reviews 
                                     WHERE seller_id = u.id
                                 )
                                 WHERE id = ?");
            $stmt->execute([$product['user_id']]);
            
            $pdo->commit();
            $success = "Thank you for your review!";
            
            // Refresh the page to show updated list
            header("Location: review.php?success=1");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Database error: " . (DEBUG_MODE ? $e->getMessage() : "Please try again later");
            error_log("Review Error: " . $e->getMessage());
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}

// Check for success redirect
if (isset($_GET['success'])) {
    $success = "Thank you for your review!";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Leave a Review</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .rating-stars { display: flex; gap: 5px; margin: 10px 0; }
        .star { cursor: pointer; font-size: 24px; }
        .star.selected { color: gold; }
        textarea { width: 100%; min-height: 100px; padding: 10px; }
        .review-item { background: #f9f9f9; padding: 20px; margin-bottom: 20px; border-radius: 5px; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <main class="container">
        <h2>Leave a Review</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if (empty($productsForReview)): ?>
            <p>You don't have any auctions to review at this time.</p>
            <p><a href="../dashboard.php" class="btn">Return to Dashboard</a></p>
        <?php else: ?>
            <?php foreach ($productsForReview as $product): ?>
                <div class="review-item">
                    <h3>Review for: <?= htmlspecialchars($product['name']) ?></h3>
                    <p>Purchased on: <?= date('M j, Y', strtotime($product['end_time'])) ?></p>
                    
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        
                        <div class="form-group">
                            <label>Rating:</label>
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star" data-rating="<?= $i ?>">☆</span>
                                <?php endfor; ?>
                                <input type="hidden" name="rating" id="rating-value" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Comments:</label>
                            <textarea name="comment" placeholder="How was your experience?" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Submit Review</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <script>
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

        // Validate form before submission
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                if (!document.getElementById('rating-value').value) {
                    alert('Please select a rating');
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>