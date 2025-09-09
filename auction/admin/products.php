<?php
// Initialize session and security checks at the VERY TOP
session_start();

// Use absolute paths for includes
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

// Security checks
redirectIfNotLoggedIn();  // First check if logged in
redirectIfNotAdmin();     // Then verify admin status
enforce2FA();            // Enforce 2FA if enabled

try {
    // Get all products with owner info
    $stmt = $pdo->query("SELECT p.*, u.username as owner 
                        FROM products p 
                        JOIN users u ON p.user_id = u.id 
                        ORDER BY p.created_at DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Auction Site</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="../assets/js/script.js" defer></script>
</head>
<body>
    <header>
        <h1>Manage Products</h1>
        <nav>
            <a href="../index.php">Home</a>
            <a href="dashboard.php">Admin Dashboard</a>
            <a href="users.php">Manage Users</a>
            <a href="auctions_report.php">Auction reports</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main>
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert"><?= $_SESSION['message'] ?></div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <section>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Owner</th>
                            <th>Current Price</th>
                            <th>Status</th>
                            <th>End Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?= $product['id'] ?></td>
                                <td>
                                    <a href="../product.php?id=<?= $product['id'] ?>">
                                        <?= htmlspecialchars($product['name']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($product['owner']) ?></td>
                                <td>$<?= number_format($product['current_price'], 2) ?></td>
                                <td>
                                    <span class="status-badge status-<?= $product['status'] ?>">
                                        <?= ucfirst($product['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('M j, Y H:i', strtotime($product['end_time'])) ?></td>
                                <td class="actions">
                                    <a href="../product.php?id=<?= $product['id'] ?>" class="btn btn-view">View</a>
                                    
                                    <?php if ($product['status'] === 'active'): ?>
                                        <form method="POST" action="end_auction.php" class="inline-form">
                                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                            <button type="submit" class="btn btn-danger" 
                                                onclick="return confirm('End this auction early?')">
                                                End Auction
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <form method="POST" action="delete_product.php" class="inline-form">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <button type="submit" class="btn btn-warning" 
                                            onclick="return confirm('Permanently delete this product?')">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        // Enhanced confirmation for actions
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-danger, .btn-warning').forEach(button => {
                button.addEventListener('click', (e) => {
                    if (!confirm(button.textContent + ' this product?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>