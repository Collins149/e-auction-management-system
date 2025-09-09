<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

redirectIfNotAdmin();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Get filters from query parameters
$filters = [
    'status' => $_GET['status'] ?? null,
    'category' => $_GET['category'] ?? null,
    'date_from' => $_GET['date_from'] ?? null,
    'date_to' => $_GET['date_to'] ?? null
];

// Generate report data
$auctions = generateAuctionsReport($filters);

// Export logic
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="auctions_report_'.date('Y-m-d').'.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV header
    fputcsv($output, [
        'ID', 'Name', 'Description', 'Category', 'Status',
        'Starting Price', 'Current Price', 'Bid Count',
        'Highest Bid', 'Highest Bidder', 'Seller',
        'Created At', 'End Time'
    ]);
    
    // CSV data
    // In your export logic, modify the date handling:
foreach ($auctions as $auction) {
    fputcsv($output, [
        $auction['id'],
        $auction['name'],
        $auction['description'],
        ucfirst($auction['category']),
        ucfirst($auction['status']),
        $auction['starting_price'],
        $auction['current_price'],
        $auction['bid_count'],
        $auction['highest_bid'],
        $auction['highest_bidder'] ?? 'None',
        $auction['seller'],
        // Format created_at - fallback to empty string if null
        $auction['created_at'] ? date('Y-m-d H:i:s', strtotime($auction['created_at'])) : '',
        // Format end_time - fallback to empty string if null
        $auction['end_time'] ? date('Y-m-d H:i:s', strtotime($auction['end_time'])) : ''
    ]);
}
    
    fclose($output);
    exit();
}

$pageTitle = 'Auctions Report';


require __DIR__ . '/../header.php';
//require '../../includes/header.php';
?>

<div class="container">
    <h1>Auctions Report</h1>
    
    <!-- Filter Form -->
    <form method="GET" class="report-filters">
        <div class="filter-group">
            <label>Status:</label>
            <select name="status">
                <option value="">All Statuses</option>
                <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="ended" <?= ($filters['status'] ?? '') === 'ended' ? 'selected' : '' ?>>Ended</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Category:</label>
            <select name="category">
                <option value="">All Categories</option>
                <option value="vehicle" <?= ($filters['category'] ?? '') === 'vehicle' ? 'selected' : '' ?>>Vehicles</option>
                <option value="electronic" <?= ($filters['category'] ?? '') === 'electronic' ? 'selected' : '' ?>>Electronics</option>
                <option value="furniture" <?= ($filters['category'] ?? '') === 'furniture' ? 'selected' : '' ?>>Furniture</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label>Date From:</label>
            <input type="date" name="date_from" value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
        </div>
        
        <div class="filter-group">
            <label>Date To:</label>
            <input type="date" name="date_to" value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
        </div>
        
        <button type="submit" class="btn">Apply Filters</button>
        <a href="auctions_report.php" class="btn">Reset</a>
        <a href="auctions_report.php?export=1&<?= http_build_query($filters) ?>" class="btn">Export to CSV</a>
    </form>
    
    <!-- Report Table -->
    <div class="report-table">
    <table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th>Status</th>
            <th>Current Price</th>
            <th>Bids</th>
            <th>Highest Bidder</th>
            <th>Seller</th>
            <th>End Time</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($auctions as $auction): ?>
            <tr>
                <td><?= $auction['id'] ?? 'N/A' ?></td>
                <td>
                    <a href="../product.php?id=<?= $auction['id'] ?? '' ?>">
                        <?= !empty($auction['name']) ? htmlspecialchars($auction['name']) : 'Untitled Auction' ?>
                    </a>
                </td>
                <td><?= !empty($auction['category']) ? ucfirst($auction['category']) : 'Uncategorized' ?></td>
                <td>
                    <span class="status-badge status-<?= $auction['status'] ?? 'unknown' ?>">
                        <?= !empty($auction['status']) ? ucfirst($auction['status']) : 'Unknown' ?>
                        <?php if (($auction['status'] ?? '') === 'ended' && !empty($auction['winner'])): ?>
                            <br><small>(Winner: <?= htmlspecialchars($auction['winner']) ?>)</small>
                        <?php endif; ?>
                    </span>
                </td>
                <td>$<?= isset($auction['current_price']) ? number_format($auction['current_price'], 2) : '0.00' ?></td>
                <td><?= $auction['bid_count'] ?? 0 ?></td>
                <td><?= !empty($auction['highest_bidder']) ? htmlspecialchars($auction['highest_bidder']) : 'None' ?></td>
                <td><?= !empty($auction['seller']) ? htmlspecialchars($auction['seller']) : 'Unknown' ?></td>
                <td>
                    <?php if (!empty($auction['end_time'])): ?>
                        <?= date('M j, Y H:i', strtotime($auction['end_time'])) ?>
                        <?php if (($auction['status'] ?? '') === 'active'): ?>
                            <br><small>(<?= timeLeft($auction['end_time']) ?> left)</small>
                        <?php endif; ?>
                    <?php else: ?>
                        Not set
                    <?php endif; ?>
                </td>
                <td>
                    <a href="../product.php?id=<?= $auction['id'] ?? '' ?>" class="btn btn-sm">View</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
        
        <?php if (empty($auctions)): ?>
            <p class="no-results">No auctions found matching your criteria.</p>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>