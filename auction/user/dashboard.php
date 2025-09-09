<?php
require '../includes/config.php';
require '../includes/functions.php';
require '../includes/auth.php';

redirectIfNotLoggedIn();

// Set page title
$pageTitle = 'User Dashboard';

try {
    // Get user's auctions with bid counts
    $stmt = $pdo->prepare("SELECT p.*, 
                          (SELECT COUNT(*) FROM bids WHERE product_id = p.id) as bid_count
                          FROM products p 
                          WHERE p.user_id = ? 
                          ORDER BY p.created_at DESC 
                          LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $userProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get user's active bids
    $stmt = $pdo->prepare("SELECT 
                b.id,
                b.amount,
                b.product_id,
                p.name as product_name, 
                p.current_price, 
                p.end_time,
                (SELECT MAX(b2.amount) FROM bids b2 WHERE b2.product_id = b.product_id) as highest_bid
            FROM bids b
            JOIN products p ON b.product_id = p.id
            WHERE b.user_id = ? AND p.status = 'active'
            ORDER BY b.created_at DESC
            LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $userBids = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get user's winning bids
    // Replace the winning bids query with:
    $stmt = $pdo->prepare("SELECT 
                b.id, 
                b.amount, 
                b.is_paid, 
                b.payment_date, 
                b.product_id,
                b.payment_status,  /* Using existing column */
                p.name as product_name, 
                p.current_price, 
                p.end_time
                FROM bids b
                JOIN products p ON b.product_id = p.id
                WHERE b.user_id = ? AND b.is_winner = 1
                ORDER BY b.created_at DESC
                LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$userWins = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: ../index.php");
    exit();
}

// Include header
require '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="dashboard-sidebar">
        <div class="user-profile">
            <?php 
            $user = getUserById($_SESSION['user_id']);
            if ($user): ?>
                <h3><?= htmlspecialchars($user['username']) ?></h3>
                <p>Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
            <?php endif; ?>
        </div>
        

        <!--
     <nav class="dashboard-nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="products.php">My Auctions</a>
            <a href="bids.php">My Bids</a>
            <a href="../create_auction.php">Create Auction</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </div>
            -->

            <div class="dashboard-content">
    <h1>Dashboard Overview</h1>
    
    <!-- Enhanced Stats Cards with Icons -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-gavel"></i>
            </div>
            <div class="stat-info">
                <h3>Active Auctions</h3>
                <p><?= count(array_filter($userProducts, fn($p) => $p['status'] === 'active')) ?></p>
                <a href="products.php?filter=active" class="stat-link">View All</a>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="stat-info">
                <h3>Total Bids</h3>
                <p><?= count($userBids) ?></p>
                <a href="bids.php" class="stat-link">Bid History</a>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon">
                <i class="fas fa-trophy"></i>
            </div>
            <div class="stat-info">
                <h3>Won Auctions</h3>
                <<!-- Won Auctions Section -->
<section class="dashboard-section" id="won-auctions">
    <h2><i class="fas fa-trophy"></i> Won Auctions</h2>
    <?php if (empty($userWins)): ?>
        <div class="empty-state">
            <p>You haven't won any auctions yet.</p>
            <a href="../index.php" class="btn">Browse Auctions</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Winning Bid</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($userWins as $win): ?>
                        <tr>
                            <td>
                                <a href="../product.php?id=<?= $win['product_id'] ?>">
                                    <?= htmlspecialchars($win['product_name']) ?>
                                </a>
                            </td>
                            <td>$<?= number_format($win['amount'], 2) ?></td>
                            <td><?= date('M j, Y', strtotime($win['end_time'])) ?></td>
                            <td>
                                <?php if ($win['is_paid']): ?>
                                    <span class="badge badge-success">Paid on <?= date('M j', strtotime($win['payment_date'])) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Payment Due</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$win['is_paid']): ?>
                                    <!-- Payment Button (opens modal) -->
                                    <button class="btn btn-sm btn-primary pay-now-btn" 
                                            data-bid-id="<?= $win['id'] ?>"
                                            data-amount="<?= $win['amount'] ?>"
                                            data-product="<?= htmlspecialchars($win['product_name']) ?>">
                                        <i class="fas fa-credit-card"></i> Pay Now
                                    </button>
                                <?php else: ?>
                                    <a href="../invoice.php?bid_id=<?= $win['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-receipt"></i> Invoice
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Payment Modal (add before footer) -->
<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Complete Payment</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h4 id="paymentProductName"></h4>
                <p class="lead">Amount: <strong id="paymentAmount"></strong></p>
                
                <!-- Payment Method Selection -->
                <div class="form-group">
                    <label>Payment Method</label>
                    <select class="form-control" id="paymentMethod">
                        <option value="stripe">Credit/Debit Card</option>
                        <option value="paypal">PayPal</option>
                    </select>
                </div>
                
                <!-- Stripe Elements Container (shown by default) -->
                <div id="stripe-payment" class="payment-method">
                    <div id="card-element" class="form-control"></div>
                    <div id="card-errors" role="alert" class="text-danger mt-2"></div>
                </div>
                
                <!-- PayPal Container (hidden by default) -->
                <div id="paypal-payment" class="payment-method" style="display:none;">
                    <div id="paypal-button-container"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" id="confirmPayment" class="btn btn-primary">Confirm Payment</button>
            </div>
        </div>
    </div>
</div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Bar -->
    <div class="quick-actions">
        <a href="../create_auction.php" class="action-btn">
            <i class="fas fa-plus-circle"></i> New Auction
        </a>
        <a href="bids.php" class="action-btn">
            <i class="fas fa-history"></i> Bid History
        </a>
        <a href="../index.php" class="action-btn">
            <i class="fas fa-search"></i> Browse Auctions
        </a>
    </div>
</div>

        <section class="dashboard-section">
            <h2>Recent Auctions</h2>
            <?php if (empty($userProducts)): ?>
                <div class="empty-state">
                    <p>You haven't created any auctions yet.</p>
                    <a href="../create_auction.php" class="btn">Create Your First Auction</a>
                </div>
            <?php else: ?>
                <div class="grid-view">
                    <?php foreach ($userProducts as $product): ?>
                        <div class="product-card">
                            <a href="../product.php?id=<?= $product['id'] ?>">
                                <div class="product-image">
                                    <?php if ($product['image_path']): ?>
                                        <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                    <?php else: ?>
                                        <img src="../assets/images/placeholder.jpg" alt="No image">
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                                    <div class="product-meta">
                                        <span class="status-badge status-<?= $product['status'] ?>">
                                            <?= ucfirst($product['status']) ?>
                                        </span>
                                        <span>$<?= number_format($product['current_price'], 2) ?></span>
                                    </div>
                                    <div class="product-meta">
                                        <span><?= $product['bid_count'] ?> bids</span>
                                        <?php if ($product['status'] === 'active'): ?>
                                            <span class="countdown" data-end-time="<?= $product['end_time'] ?>"></span>
                                        <?php else: ?>
                                            <span>Ended <?= date('M j, Y', strtotime($product['end_time'])) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-center">
                    <a href="products.php" class="btn">View All Auctions</a>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-section">
            <h2>Recent Bids</h2>
            <?php if (empty($userBids)): ?>
                <div class="empty-state">
                    <p>You haven't placed any bids yet.</p>
                    <a href="../index.php" class="btn">Browse Auctions</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Your Bid</th>
                                <th>Highest Bid</th>
                                <th>Status</th>
                                <th>End Time</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($userBids as $bid): 
    // Safely get highest_bid with fallback to current_price
                            $highest_bid = $bid['highest_bid'] ?? $bid['current_price'];
                            $isWinning = ($bid['amount'] == $highest_bid);
                            $endTime = strtotime($bid['end_time']);
                            $now = time();
                        ?>
                            <tr class="<?= $isWinning ? 'winning' : 'outbid' ?>">
                                <td><a href="../product.php?id=<?= $bid['product_id'] ?>"><?= htmlspecialchars($bid['product_name']) ?></a></td>
                                <td>$<?= number_format($bid['amount'], 2) ?></td>
                                <td>$<?= number_format($highest_bid, 2) ?></td>
                                                            <td>
                                        <?php if ($isWinning): ?>
                                            <span class="status-badge status-active">Winning</span>
                                        <?php else: ?>
                                            <span class="status-badge status-ended">Outbid</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($endTime > $now): ?>
                                            <span class="countdown" data-end-time="<?= $bid['end_time'] ?>"></span>
                                        <?php else: ?>
                                            Ended <?= date('M j, Y', $endTime) ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center">
                    <a href="bids.php" class="btn">View All Bids</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
</div>
   


<!-- Payment Modal -->
<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Complete Payment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <h4 id="paymentProductName" class="fw-bold"></h4>
                    <div class="fs-3 text-success" id="paymentAmount"></div>
                </div>
                
                <ul class="nav nav-tabs mb-3" id="paymentTabs">
                    <li class="nav-item">
                        <a class="nav-link active" data-bs-toggle="tab" href="#stripeTab">Credit Card</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="tab" href="#paypalTab">PayPal</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Stripe Credit Card -->
                    <div class="tab-pane fade show active" id="stripeTab">
                        <div id="card-element" class="form-control p-3 mb-3"></div>
                        <div id="card-errors" class="alert alert-danger d-none"></div>
                        <button id="stripePayButton" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-credit-card me-2"></i> Pay Now
                        </button>
                    </div>
                    
                    <!-- PayPal -->
                    <div class="tab-pane fade" id="paypalTab">
                        <div id="paypal-button-container" class="mt-3"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load SDKs before your main.js -->
<script src="https://js.stripe.com/v3/"></script>
<script src="https://www.paypal.com/sdk/js?client-id=<?= PAYPAL_CLIENT_ID ?>&currency=USD"></script>


<?php
// Include footer
require '../includes/footer.php';
?>