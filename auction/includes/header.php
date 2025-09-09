<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'Auction Site' ?></title>
    <link rel="stylesheet" href="/auction/assets/css/style.css">
    <?php if (isset($additionalCSS)): ?>
        <link rel="stylesheet" href="/auction/assets/css/<?= htmlspecialchars($additionalCSS) ?>">
    <?php endif; ?>
</head>
<body>
    <header>
        <h1><a href="/auction/index.php">Auction Site</a></h1>
        <nav>
            <a href="/auction/index.php">Home</a>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="/auction/user/dashboard.php">Dashboard</a>
                <a href="/auction/create_auction.php">Create Auction</a>
                <a href="/auction/logout.php">Logout</a>
            <?php else: ?>
                <a href="/auction/login.php">Login</a>
                <a href="/auction/register.php">Register</a>
            <?php endif; ?>
            
            <form action="/auction/search.php" method="GET" class="header-search">
                <input type="text" name="search" placeholder="Search auctions..." 
                       value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                <button type="submit">Search</button>
            </form>
        </nav>
    </header>

    <main>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert success">
                <?= htmlspecialchars($_SESSION['success']) ?>
                <?php unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert error">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>