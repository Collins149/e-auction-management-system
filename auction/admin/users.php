<?php
// Initialize session and security checks at the VERY TOP
session_start();

// Use correct absolute paths for includes
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

// Security checks
redirectIfNotLoggedIn();  // First check if logged in
redirectIfNotAdmin();     // Then verify admin status
enforce2FA();            // Enforce 2FA if enabled

try {
    // Get all users except current user with additional info
    $stmt = $pdo->prepare("SELECT 
        u.*, 
        COUNT(b.id) AS bid_count,
        COUNT(p.id) AS product_count
        FROM users u
        LEFT JOIN bids b ON u.id = b.user_id
        LEFT JOIN products p ON u.id = p.user_id
        WHERE u.id != ?
        GROUP BY u.id
        ORDER BY u.created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    error_log("Admin Users Error: " . $e->getMessage());
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Auction Site</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-badge { 
            padding: 3px 8px; 
            border-radius: 4px; 
            font-size: 0.9em; 
            display: inline-block;
            min-width: 70px;
            text-align: center;
        }
        .active { background: #d4edda; color: #155724; }
        .inactive { background: #f8d7da; color: #721c24; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .inline-form { margin: 0; display: inline; }
        .role-select { padding: 5px; border-radius: 4px; }
        .stats-badge { 
            background: #e2e3e5; 
            color: #383d41; 
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 0.8em;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        .alert-danger {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }
        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }
    </style>
</head>
<body>
    <header>
        <h1>Auction Site Admin</h1>
        <nav>
            <a href="../index.php">Home</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="products.php">Manage Products</a>
            <a href="auctions_report.php">Auction reports</a>
            <a href="../logout.php">Logout</a>
        </nav>
    </header>

    <main class="container">
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <section class="card">
            <h2>Manage Users</h2>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Stats</th>
                            <th>Joined</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): 
                            $is_current_user = $user['id'] == $_SESSION['user_id'];
                            ?>
                            <tr>
                                <td><?= $user['id'] ?></td>
                                <td>
                                    <?= htmlspecialchars($user['username']) ?>
                                    <?php if ($user['twofa_enabled']): ?>
                                        <span class="stats-badge" title="2FA Enabled">🔒</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= ucfirst($user['role']) ?></td>
                                <td>
                                    <span class="stats-badge" title="Products">🖼️ <?= $user['product_count'] ?></span>
                                    <span class="stats-badge" title="Bids">💰 <?= $user['bid_count'] ?></span>
                                </td>
                                <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <span class="status-badge <?= $user['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $user['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td class="actions">
                                    <form method="POST" action="change_role.php" class="inline-form">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <select name="new_role" onchange="this.form.submit()" class="role-select">
                                            <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                    </form>

                                    <?php if ($user['is_active']): ?>
                                        <form method="POST" action="deactivate_user.php" class="inline-form">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-warning">Deactivate</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" action="activate_user.php" class="inline-form">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-success">Activate</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (!$is_current_user): ?>
                                        <form method="POST" action="delete_user.php" class="inline-form" 
                                            onsubmit="return confirm('Permanently delete this user and all their data?');">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Auction Site. All rights reserved.</p>
    </footer>

    <script>
        // Enhanced confirmations
        document.addEventListener('DOMContentLoaded', function() {
            // Delete confirmation
            document.querySelectorAll('.btn-danger').forEach(button => {
                button.addEventListener('click', (e) => {
                    if (!confirm('This will permanently delete the user and all their data. Continue?')) {
                        e.preventDefault();
                    }
                });
            });
            
            // Deactivate/activate confirmation
            document.querySelectorAll('.btn-warning, .btn-success').forEach(button => {
                button.addEventListener('click', (e) => {
                    const action = button.classList.contains('btn-warning') ? 'deactivate' : 'activate';
                    if (!confirm(`Are you sure you want to ${action} this user?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>