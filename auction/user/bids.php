<?php
require '../includes/config.php';
require '../includes/functions.php';
require '../includes/auth.php';

redirectIfNotLoggedIn();

try {
    // Get all bids by the user
    $stmt = $pdo->prepare("SELECT b.*, p.name as product_name, p.current_price, p.end_time, p.image_path,
                          (SELECT COUNT(*) FROM bids WHERE product_id = b.product_id AND amount > b.amount) as outbid_count
                          FROM bids b
                          JOIN products p ON b.product_id = p.id
                          WHERE b.user_id = ?
                          ORDER BY b.created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $userBids = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!-- Keep your existing HTML -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bids - Auction Site</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/script.js" defer></script>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <main class="container">
        <section class="my-bids">
            <h1>My Bids</h1>
            
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error']) ?></div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <?php if (empty($userBids)): ?>
                <div class="text-center">
                    <p>You haven't placed any bids yet.</p>
                    <a href="../index.php" class="btn btn-primary">Browse Auctions</a>
                </div>
            <?php else: ?>
                <div class="bid-list">
                    <?php foreach ($userBids as $bid): 
                        $isWinning = ($bid['amount'] == $bid['current_price']);
                        $isActive = (strtotime($bid['end_time']) > time());
                        $timeLeft = $isActive ? timeLeft($bid['end_time']) : 'Ended';
                        ?>
                        <div class="bid-item card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <a href="../product.php?id=<?= $bid['product_id'] ?>">
                                            <img src="<?= $bid['image_path'] ?: '../assets/images/placeholder.jpg' ?>" 
                                                 alt="<?= htmlspecialchars($bid['product_name']) ?>" 
                                                 class="img-fluid">
                                        </a>
                                    </div>
                                    <div class="col-md-9">
                                        <h3>
                                            <a href="../product.php?id=<?= $bid['product_id'] ?>">
                                                <?= htmlspecialchars($bid['product_name']) ?>
                                            </a>
                                        </h3>
                                        
                                        <div class="bid-details">
                                            <p><strong>Your Bid:</strong> $<?= number_format($bid['amount'], 2) ?></p>
                                            <p><strong>Current Price:</strong> $<?= number_format($bid['current_price'], 2) ?></p>
                                            <p><strong>Status:</strong> 
                                                <?php if ($isActive): ?>
                                                    <?php if ($isWinning): ?>
                                                        <span class="badge badge-success">Winning</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">
                                                            Outbid (by <?= $bid['outbid_count'] ?> bidder<?= $bid['outbid_count'] != 1 ? 's' : '' ?>)
                                                        </span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php if ($isWinning): ?>
                                                        <span class="badge badge-success">Won</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-secondary">Lost</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </p>
                                            <p><strong><?= $isActive ? 'Time Left' : 'Ended' ?>:</strong> 
                                                <?= $isActive ? "<span class='countdown' data-end-time='{$bid['end_time']}'></span>" : date('M j, Y H:i', strtotime($bid['end_time'])) ?>
                                            </p>
                                        </div>
                                        
                                        <a href="../product.php?id=<?= $bid['product_id'] ?>" class="btn btn-primary">
                                            <?= $isActive ? 'View Auction' : 'View Results' ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <?php include '../includes/footer.php'; ?>
</body>
</html>