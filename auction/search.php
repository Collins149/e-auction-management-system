<?php
require 'includes/config.php';
require 'includes/functions.php';

$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';

// Get products based on search and filter
if (!empty($searchQuery) || !empty($categoryFilter)) {
    $products = searchProducts($searchQuery, $categoryFilter);
} else {
    // If no search or filter, show all active products
    $products = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY end_time ASC")
                   ->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Auctions - Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .search-container {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }
        .search-form .form-group {
            margin-bottom: 0;
            flex: 1;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }
        .product-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            transition: transform 0.2s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .product-card img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        .product-card h3 {
            margin: 0 0 5px 0;
        }
        .category-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8em;
            margin-bottom: 5px;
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
    </style>
</head>
<body>
    <?php require 'includes/header.php'; ?>

    <main>
        <div class="search-container">
            <form method="GET" class="search-form">
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" 
                           placeholder="Search for items..." 
                           value="<?= htmlspecialchars($searchQuery) ?>">
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All Categories</option>
                        <option value="vehicle" <?= $categoryFilter === 'vehicle' ? 'selected' : '' ?>>Vehicles</option>
                        <option value="electronic" <?= $categoryFilter === 'electronic' ? 'selected' : '' ?>>Electronics</option>
                        <option value="furniture" <?= $categoryFilter === 'furniture' ? 'selected' : '' ?>>Furniture</option>
                    </select>
                </div>
                <button type="submit" class="btn">Search</button>
            </form>
        </div>

        <h2><?= !empty($searchQuery) ? "Search results for '".htmlspecialchars($searchQuery)."'" : "All Auctions" ?></h2>
        
        <?php if (!empty($categoryFilter)): ?>
            <p>Filtered by category: <strong><?= ucfirst(htmlspecialchars($categoryFilter)) ?></strong></p>
        <?php endif; ?>

        <div class="products-grid">
            <?php if (empty($products)): ?>
                <p>No auctions found matching your criteria.</p>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <a href="product.php?id=<?= $product['id'] ?>">
                            <?php if ($product['image_path']): ?>
                                <img src="<?= htmlspecialchars($product['image_path']) ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>">
                            <?php endif; ?>
                            <h3><?= htmlspecialchars($product['name']) ?></h3>
                            <div class="category-badge <?= htmlspecialchars($product['category']) ?>">
                                <?= ucfirst(htmlspecialchars($product['category'])) ?>
                            </div>
                            <p>Current Price: $<?= number_format($product['current_price'], 2) ?></p>
                            <p>Ends: <?= date('M j, Y H:i:s', strtotime($product['end_time'])) ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <?php require 'includes/footer.php'; ?>
</body>
</html>