</main>

<footer>
    <div class="footer-content">
        <div class="footer-section">
            <h3>Categories</h3>
            <ul>
                <li><a href="search.php?category=vehicle">Vehicles</a></li>
                <li><a href="search.php?category=electronic">Electronics</a></li>
                <li><a href="search.php?category=furniture">Furniture</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Quick Links</h3>
            <ul>
                <li><a href="../index.php">Home</a></li>
                <li><a href="about.php">About Us</a></li>
                <li><a href="contact.php">Contact</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Account</h3>
            <ul>
                <?php if (isLoggedIn()): ?>
                    <li><a href="../user/dashboard.php">Dashboard</a></li>
                    <li><a href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> Auction Site. All rights reserved.</p>
    </div>
</footer>

<script src="assets/js/script.js"></script>
<?php if (isset($additionalJS)): ?>
    <script src="assets/js/<?= htmlspecialchars($additionalJS) ?>"></script>
<?php endif; ?>
</body>
</html>