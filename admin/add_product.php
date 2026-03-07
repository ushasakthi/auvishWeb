<?php  
include("header.php"); 

if (isset($_POST['submit'])) {
    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'Velvetvogue');

    
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $color = $_POST['color'];
    $size = $_POST['size'];
    $category = $_POST['category']; 

  
    $image = $_FILES['image']['name'];
    $target_dir = "uploads/";
    $target_file = $target_dir . basename($image);

    $success_message = "";
    $error_message = "";

    try {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, color, 
            size, category) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdssss", $name, $description, $price, $image, $color, $size, $category);

            if ($stmt->execute()) {
                $success_message = "Product added successfully!";
            } else {
                $error_message = "Error: " . $stmt->error;
            }

            $stmt->close();
        } else {
            $error_message = "Sorry, there was an error uploading the image.";
        }
    } catch (Exception $e) {
        $error_message = "An unexpected error occurred: " . $e->getMessage();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" type="text/css" href="admin.css">
  <title>Admin - Add Product</title>
  <style>
    h1 {
      text-align: center;
      color: #319265;
      margin-bottom: 20px;
    }
    body {
        
          background-color:rgb(158, 224, 244);
      }

    form {
      background-color: #fff;
      padding: 20px 40px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(21, 136, 218, 0.45);
      width: 100%;
      max-width: 1900px;
      
    }

    form label {
      display: block;
      margin-bottom: 8px;
      font-weight: bold;
      color: #333;
    }

    form input[type="text"],
    form input[type="number"],
    form input[type="file"],
    form textarea,
    form select {
      width: 90%;
      padding: 10px;
      margin-bottom: 15px;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
    }

    form button[type="submit"] {
      background-color: #319265;
      color: #fff;
      padding: 10px 20px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-size: 16px;
    }

    form button[type="submit"]:hover {
      background-color: #046833;
    }

    .success-message {
      color: green;
      font-weight: bold;
      text-align: center;
    }

    .error-message {
      color: red;
      font-weight: bold;
      text-align: center;
    }
  </style>
</head>
<body>
<div class="create-menu-title">Add Products</div>

<?php if (!empty($success_message)): ?>
    <div class="success-message"><?= $success_message; ?></div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
    <div class="error-message"><?= $error_message; ?></div>
<?php endif; ?>

<form action="add_product.php" method="POST" enctype="multipart/form-data">
    <label for="name">Product Name:</label>
    <input type="text" id="name" name="name" required>

    <label for="description">Description:</label>
    <textarea id="description" name="description" required></textarea>

    <label for="price">Price ($):</label>
    <input type="number" id="price" name="price" step="0.01" required>

    <label for="color">Color:</label> 
    <input type="text" id="color" name="color" placeholder="e.g., Black, Brown, Blue" required>
    <label for="size">Size:</label>
    <input type="text" id="size" name="size" placeholder="e.g., Small, Medium, Large,Normal size" 
    required>
    <label for="category">Category:</label>
    <select id="category" name="category" required>
        <option value="formal_wear">Formal Wear</option>
        <option value="casual_wear">Casual Wear</option>
        <option value="accessories">Accessories</option>   
    </select>
    <label for="image">Product Image:</label>
    <input type="file" id="image" name="image" accept="image/*" required>

    <button type="submit" name="submit">Add Product</button>
</form>
<!-- Footer -->
<footer>
<!-- Branding Section -->
  <div class="footer-bottom">
        <p>&copy; 2024 Powered by <strong>Velvetvogue</strong>. All Rights Reserved.</p>
    </div>
</footer>
</body>
</html>
