<?php
include("../layout/header.php");
$conn = new mysqli('localhost', 'root', '', 'auvishWeb');

$result = $conn->query("SELECT * FROM products");
?>

<div class="container">
    <h2>Product Inventory</h2>
    <table border="1" cellpadding="10">
        <thead>
            <tr>
                <th>Image</th>
                <th>Name</th>
                <th>Price</th>
                <th>Category</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr>
                <td><img src="uploads/<?php echo $row['product_image']; ?>" width="50"></td>
                <td><?php echo $row['product_name']; ?></td>
                <td>$<?php echo $row['price']; ?></td>
                <td><?php echo $row['category']; ?></td>
                <td>
                    <a href="edit_product.php?id=<?php echo $row['id']; ?>">Edit</a> | 
                    <a href="delete_product.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php $conn->close(); ?>