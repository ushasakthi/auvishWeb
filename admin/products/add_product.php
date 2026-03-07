<?php
include("../layout/header.php");
$success_message = "";
$error_message = "";

if (isset($_POST['submit'])) {
    $conn = new mysqli('localhost', 'root', '', 'auvishWeb');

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

    try {
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, color, size, category) VALUES (?, ?, ?, ?, ?, ?, ?)");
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
<style>
  .add-product-wrap {
    max-width: 900px;
    margin: 1rem auto 0;
  }

  .page-title {
    font-family: "Prata", serif;
    color: var(--ink);
    font-size: clamp(1.5rem, 2.8vw, 2.1rem);
    margin-bottom: 0.8rem;
    text-align: center;
  }

  .page-title span {
    color: var(--brand);
  }

  .message-box {
    border-radius: 12px;
    padding: 0.7rem 0.8rem;
    margin-bottom: 0.85rem;
    font-weight: 700;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }

  .success-message {
    color: #1f7a46;
  }

  .error-message {
    color: #a63232;
  }

  .product-form {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
  }

  .form-group {
    margin-bottom: 0.85rem;
  }

  .product-form label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .product-form input[type="text"],
  .product-form input[type="number"],
  .product-form input[type="file"],
  .product-form textarea,
  .product-form select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .product-form textarea {
    min-height: 120px;
    resize: vertical;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.18s, opacity 0.18s;
  }

  .submit-btn:hover {
    transform: translateY(-1px);
    opacity: 0.92;
  }
</style>

<section class="add-product-wrap">
  <h1 class="page-title">Add <span>Products</span></h1>

<?php if (!empty($success_message)): ?>
  <div class="message-box success-message"><?= $success_message; ?></div>
<?php endif; ?>
<?php if (!empty($error_message)): ?>
  <div class="message-box error-message"><?= $error_message; ?></div>
<?php endif; ?>

<form class="product-form" action="add_product.php" method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label for="name">Product Name</label>
      <input type="text" id="name" name="name" required>
    </div>

    <div class="form-group">
      <label for="description">Description</label>
      <textarea id="description" name="description" required></textarea>
    </div>

    <div class="form-group">
      <label for="price">Price ($)</label>
      <input type="number" id="price" name="price" step="0.01" required>
    </div>

    <div class="form-group">
      <label for="color">Color</label>
      <input type="text" id="color" name="color" placeholder="e.g., Black, Brown, Blue" required>
    </div>

    <div class="form-group">
      <label for="size">Size</label>
      <input type="text" id="size" name="size" placeholder="e.g., Small, Medium, Large, Normal size" required>
    </div>

    <div class="form-group">
      <label for="category">Category</label>
      <select id="category" name="category" required>
        <option value="formal_wear">Formal Wear</option>
        <option value="casual_wear">Casual Wear</option>
        <option value="accessories">Accessories</option>
      </select>
    </div>

    <div class="form-group">
      <label for="image">Product Image</label>
      <input type="file" id="image" name="image" accept="image/*" required>
    </div>

    <button class="submit-btn" type="submit" name="submit">Add Product</button>
</form>
</section>

<?php include("../layout/footer.php"); ?>
