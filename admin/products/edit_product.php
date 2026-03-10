<?php
include("../layout/header.php");
$conn = new mysqli('localhost', 'root', '', 'auvishWeb');

$id = $_GET['id'];
$product = $conn->query("SELECT * FROM products WHERE id = $id")->fetch_assoc();

if (isset($_POST['update'])) {
    $name = $_POST['name'];
    $price = $_POST['price'];
    // ... capture other fields similarly ...

    $sql = "UPDATE products SET product_name=?, price=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sdi", $name, $price, $id);
    
    if ($stmt->execute()) {
        header("Location: view_products.php");
    } else {
        echo "Update failed: " . $conn->error;
    }
}
?>

<div class="container">
    <h2>Edit Product</h2>
    <form method="POST">
        <input type="text" name="name" value="<?php echo $product['product_name']; ?>" required>
        <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" required>
        <button type="submit" name="update">Update Product</button>
    </form>
</div>