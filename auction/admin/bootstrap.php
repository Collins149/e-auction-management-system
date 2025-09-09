<?php
require 'C:/xampp/htdocs/auction/includes/config.php';
require 'C:/xampp/htdocs/auction/includes/functions.php';
require 'C:/xampp/htdocs/auction/includes/auth.php';
// Verify admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . ROOT_DIR . '/login.php');
    exit();
}