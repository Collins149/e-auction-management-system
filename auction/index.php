<?php
require 'includes/config.php';
require 'includes/functions.php';
require 'includes/auth.php';

// Get search query and category filter
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';

// Get products based on search/filter
$products = searchProducts($searchQuery, $categoryFilter);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/script.js" defer></script>
</head>
<body>
    <header>
        <h1>Auction Site</h1>
        <nav>
            <?php if (isLoggedIn()): ?>
                <a href="user/dashboard.php">Dashboard</a>
                <?php if (isAdmin()): ?>
                    <a href="admin/dashboard.php">Admin Panel</a>
                <?php endif; ?>
                <a href="create_auction.php">Create Auction</a>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <div class="search-container">
            <form method="GET" class="search-form">
                <div class="form-group">
                    <input type="text" name="search" placeholder="Search auctions..." 
                           value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <div class="form-group">
                    <select name="category">
                        <option value="">All Categories</option>
                        <option value="vehicle" <?= $categoryFilter === 'vehicle' ? 'selected' : '' ?>>Vehicles</option>
                        <option value="electronic" <?= $categoryFilter === 'electronic' ? 'selected' : '' ?>>Electronics</option>
                        <option value="furniture" <?= $categoryFilter === 'furniture' ? 'selected' : '' ?>>Furniture</option>
                    </select>
                </div>
                <button type="submit" class="btn">Search</button>
                <?php if (!empty($searchQuery) || !empty($categoryFilter)): ?>
                    <a href="index.php" class="btn">Clear Filters</a>
                <?php endif; ?>
            </form>
        </div>

        <h2>
            <?php if (!empty($searchQuery)): ?>
                Search results for "<?= htmlspecialchars($searchQuery) ?>"
            <?php elseif (!empty($categoryFilter)): ?>
                <?= ucfirst($categoryFilter) ?> Auctions
            <?php else: ?>
                Active Auctions
            <?php endif; ?>
        </h2>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <p>No auctions found matching your criteria.</p>
                <a href="index.php" class="btn">View All Auctions</a>
            </div>
        <?php else: ?>
            <div class="auction-grid">
                <?php foreach ($products as $product): ?>
                    <div class="auction-item">
                        <div class="category-badge <?= htmlspecialchars($product['category']) ?>">
                            <?= ucfirst(htmlspecialchars($product['category'])) ?>
                        </div>
                        <a href="product.php?id=<?= $product['id'] ?>">
                            <?php if ($product['image_path']): ?>
                                <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                            <?php else: ?>
                                <img src="assets/images/placeholder.jpg" alt="No image">
                            <?php endif; ?>
                        </a>
                        <div class="auction-item-content">
                            <h3><a href="product.php?id=<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></h3>
                            <p><?= htmlspecialchars(substr($product['description'], 0, 100)) ?>...</p>
                            <p><strong>Current Price:</strong> $<?= number_format($product['current_price'], 2) ?></p>
                            <p><strong>Ends:</strong> <span class="countdown" data-end-time="<?= $product['end_time'] ?>"></span></p>
                            <a href="product.php?id=<?= $product['id'] ?>" class="btn">View Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>