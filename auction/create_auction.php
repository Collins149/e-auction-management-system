<?php
require 'includes/config.php';
require 'includes/auth.php';

redirectIfNotLoggedIn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $starting_price = (float)$_POST['starting_price'];
    $end_time = $_POST['end_time'];
    $category = $_POST['category'];

    // Validation
    if (empty($name) || empty($description) || $starting_price <= 0 || empty($end_time) || empty($category)) {
        $error = 'All fields are required and price must be positive';
    } elseif (strtotime($end_time) <= time()) {
        $error = 'End time must be in the future';
    } else {
        // Handle file upload
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'assets/images/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $target_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image_path = $target_path;
            }
        }
        
        // Insert product
        try {
            $stmt = $pdo->prepare("INSERT INTO products 
                (user_id, name, description, starting_price, current_price, end_time, image_path, category) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $name,
                $description,
                $starting_price,
                $starting_price,
                $end_time,
                $image_path,
                $category
            ]);
            
            header('Location: user/dashboard.php');
            exit();
        } catch (PDOException $e) {
            $error = 'Failed to create auction: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Auction - Auction Site</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .form-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="number"],
        input[type="datetime-local"],
        textarea,
        select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        #image-preview {
            margin-top: 10px;
            max-width: 200px;
            max-height: 200px;
        }
        .btn {
            background-color: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .error {
            color: red;
            margin-bottom: 15px;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Image preview functionality
            const imageInput = document.getElementById('image');
            const imagePreview = document.getElementById('image-preview');
            
            imageInput.addEventListener('change', function(e) {
                if (e.target.files.length > 0) {
                    const file = e.target.files[0];
                    const reader = new FileReader();
                    
                    reader.onload = function(event) {
                        imagePreview.innerHTML = `<img src="${event.target.result}" style="max-width: 100%;">`;
                    };
                    
                    reader.readAsDataURL(file);
                }
            });
        });
    </script>
</head>
<body>
    <?php require 'includes/header.php'; ?>

    <main>
        <div class="form-container">
            <h2>Create New Auction</h2>
            
            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select a category</option>
                        <option value="vehicle">Vehicle</option>
                        <option value="electronic">Electronic</option>
                        <option value="furniture">Furniture</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="starting_price">Starting Price ($)</label>
                    <input type="number" id="starting_price" name="starting_price" min="0.01" step="0.01" required>
                </div>
                
                <div class="form-group">
                    <label for="end_time">End Time</label>
                    <input type="datetime-local" id="end_time" name="end_time" required>
                </div>
                
                <div class="form-group">
                    <label for="image">Product Image</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <div id="image-preview"></div>
                </div>
                
                <button type="submit" class="btn">Create Auction</button>
            </form>
        </div>
    </main>

    <?php require 'includes/footer.php'; ?>
</body>
</html>