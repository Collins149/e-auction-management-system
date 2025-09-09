<?php
require '../includes/config.php';
require '../includes/functions.php';
require '../includes/auth.php';

redirectIfNotLoggedIn();

// Set page title
$pageTitle = 'My Auctions';

// Pagination
$perPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

try {
    // Get total count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $totalProducts = $stmt->fetchColumn();

    // Get paginated products
    $stmt = $pdo->prepare("SELECT p.*, 
                          (SELECT COUNT(*) FROM bids WHERE product_id = p.item_id) as bid_count
                          FROM items p 
                          WHERE p.user_id = ? 
                          ORDER BY p.created_at DESC 
                          LIMIT ? OFFSET ?");
    $stmt->execute([$_SESSION['user_id'], $perPage, $offset]);
    $userProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: dashboard.php");
    exit();
}

// Include header
require '../includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>My Auctions</h1>
        <a href="../create_auction.php" class="btn">Create New Auction</a>
    </div>

    <?php if (empty($userProducts)): ?>
        <div class="empty-state">
            <p>You haven't created any auctions yet.</p>
            <a href="../create_auction.php" class="btn">Create Your First Auction</a>
        </div>
    <?php else: ?>
        <div class="filters">
            <form method="GET" class="filter-form">
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="ended">Ended</option>
                </select>
                <button type="submit" class="btn">Filter</button>
            </form>
        </div>

        <div class="grid-view">
            <?php foreach ($userProducts as $product): ?>
                <div class="product-card">
                    <a href="../product.php?id=<?= $product['item_id'] ?>">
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
                    <div class="product-actions">
                        <a href="../product.php?id=<?= $product['item_id'] ?>" class="btn btn-sm">View</a>
                        <?php if ($product['status'] === 'active'): ?>
                            <a href="edit_auction.php?id=<?= $product['item_id'] ?>" class="btn btn-sm">Edit</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalProducts > $perPage): ?>
            <div class="pagination">
                <?php 
                $totalPages = ceil($totalProducts / $perPage);
                for ($i = 1; $i <= $totalPages; $i++): 
                    $active = $i === $page ? 'active' : '';
                ?>
                    <a href="?page=<?= $i ?>" class="<?= $active ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php
// Include footer
require '../includes/footer.php';
?>