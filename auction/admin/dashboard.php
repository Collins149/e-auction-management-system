<?php


session_start();

require '../includes/config.php';
require '../includes/functions.php';
require '../includes/auth.php';

redirectIfNotAdmin();

try {
    // Get stats for dashboard
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $userCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $productCount = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM bids");
    $bidCount = $stmt->fetchColumn();

    // Get recent activities
    $stmt = $pdo->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 5");
    $recentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query("SELECT b.*, u.username, p.name as product_name 
                        FROM bids b 
                        JOIN users u ON b.user_id = u.id 
                        JOIN products p ON b.product_id = p.id 
                        ORDER BY b.created_at DESC LIMIT 5");
    $recentBids = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Auction Site</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <header>
        <h1>Admin Dashboard</h1>
        <nav>
            <a href="../index.php">Home</a>
            <a href="products.php">Manage Products</a>
            <a href="users.php">Manage Users</a>
            <a href="auctions_report.php">Auction reports</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <section class="stats">
            <div class="stat-card">
                <h3>Users</h3>
                <p><?= $userCount ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Products</h3>
                <p><?= $productCount ?></p>
            </div>
            
            <div class="stat-card">
                <h3>Bids</h3>
                <p><?= $bidCount ?></p>
            </div>
        </section>
        
        <section>
            <h2>Recent Products</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Owner</th>
                        <th>Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentProducts as $product): ?>
                        <tr>
                            <td><a href="../product.php?id=<?= $product['id'] ?>"><?= htmlspecialchars($product['name']) ?></a></td>
                            <td><?= htmlspecialchars(getUserById($product['user_id'])['username']) ?></td>
                            <td>$<?= number_format($product['current_price'], 2) ?></td>
                            <td>
                                <span class="status-badge status-<?= $product['status'] ?>">
                                    <?= ucfirst($product['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
        
        <section>
            <h2>Recent Bids</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Bidder</th>
                        <th>Amount</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentBids as $bid): ?>
                        <tr>
                            <td><?= htmlspecialchars($bid['product_name']) ?></td>
                            <td><?= htmlspecialchars($bid['username']) ?></td>
                            <td>$<?= number_format($bid['amount'], 2) ?></td>
                            <td><?= date('M j, Y H:i:s', strtotime($bid['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>