<?php if (!defined('DB_HOST')) {
// Security recommendation: Disable error display in production
ini_set('display_errors', 1);  // We set this to 1 for debugging
error_reporting(E_ALL); // But still log errors

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'auction_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'sifaauctions@gmail.com');
define('SMTP_PASS', 'rniytczkteulwknz'); // Consider moving to environment variables
define('NOREPLY_EMAIL', 'sifaauctions@gmail.com'); // Should match your SMTP_USER
define('SITE_URL', 'http://localhost/auctionzipfile/auction');

// Payment Gateways
define('STRIPE_PUBLIC_KEY', 'your_stripe_public_key');
define('STRIPE_SECRET_KEY', 'your_stripe_secret_key');
define('PAYPAL_CLIENT_ID', 'your_paypal_client_id');

// Path configuration
define('ROOT_DIR', dirname(__DIR__));
define('ROOT_PATH', dirname(__DIR__));

// Initialize session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create database connection
try {
    $pdo = new PDO(
        "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", 
        DB_USER, 
        DB_PASS, 
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection error. Please try again later.");
}
}