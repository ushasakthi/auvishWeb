<?php 
session_start();


if (isset($_POST['add_to_cart'])) {
   
    $product_name = $_POST['product_name'];
    $price = $_POST['price'];
    $color = $_POST['color'];
    $size = $_POST['size'];    
    $product = [
        'id' => uniqid(), 
        'name' => $product_name,
        'price' => $price,
        'color' => $color,
        'size' => $size, 
        'quantity' => 1 
    ]; 
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $_SESSION['cart'][] = $product;   
    header("Location: cart.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accessories | Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../styles.css">
  <link rel="stylesheet" href="category-theme.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
  <!-- Header -->
  <header class="header">
    <div class="logo">Auvish Closet</div>
    <nav class="navbar">
      <a href="Home.php">Home</a>
      <a href="About.php">About</a>
      <a href="Productcategories.php">Product Categories</a>
      <a href="cart.php">Shopping Cart</a>
      <a href="inquiry.php">Support/Inquiry</a>
    </nav>
    <div class="search-bar">
      <input type="text" placeholder="Search for products..." />
    </div>
    <div class="auth-links">
      <a href="../auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="../auth/Registration.php"><i class="fas fa-user-plus"></i> Register</a>
    </div>
  </header>
  <main>
    <section class="products">
      <h2>Accessories</h2>

      <!-- Accessories -->
      <h3>Men's Accessories</h3>
      <div class="product-grid">
      <?php
          // Database connection
          $conn = new mysqli('localhost', 'root', '', 'auvishWeb');

     
          if ($conn->connect_error) {
              die('Connection failed: ' . $conn->connect_error);
          }

       
          $sql = "SELECT DISTINCT name, image, description, price, id FROM products WHERE category = 'accessories'";
          $result = $conn->query($sql);

        
          if ($result->num_rows > 0) {
            
              while ($row = $result->fetch_assoc()) {
                  ?>
                  <div class="product-card">
                      <img src="../../admin/uploads/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
                      <h3><?php echo $row['name']; ?></h3>
                      <p class="description"><?php echo $row['description']; ?></p>
                      <p class="price">$<?php echo $row['price']; ?></p>
                      
                      <form method="post" action="">
                          <input type="hidden" name="product_name" value="<?php echo $row['name']; ?>">
                          <input type="hidden" name="price" value="<?php echo $row['price']; ?>">
                          
                          <label for="size_<?php echo $row['id']; ?>">Size:</label>
                          <select id="size_<?php echo $row['id']; ?>" name="size">
                          <option value="NS">Normal Size</option>
                             
                          </select>
                          
                          <label for="color_<?php echo $row['id']; ?>">Color:</label>
                          <select id="color_<?php echo $row['id']; ?>" name="color">
                              <option value="Black">Black</option>
                              <option value="Navy Blue">Navy Blue</option>
                              <option value="Gray">Gray</option>
                          </select>

                          <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                      </form>
                  </div>
                  <?php
                }
              } else {
                 
              }
          
          $conn->close();
      ?>
      </div>
 <div class="product-grid">  
  <!-- Product 1 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image47.jpeg" alt="Sunglass">
  <h3>Sunglass</h3>
  <p class="description">A sleek and stylish sunglass, perfect for elevating your everyday look 
    with UV protection and comfort.</p>
  <p class="price">$100</p>

  <label for="color1">Color:</label>
  <select id="color1" name="color">
    <option value="black">Black</option>
    <option value="brown">Brown</option>
    <option value="blue">Dark Blue</option>
  </select>

  <label for="size1">Size:</label>
  <select id="size1" name="size">
  <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Sunglass">
  <input type="hidden" name="price" value="100">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 2 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image48.jpeg" alt="Braided Bracelets">
  <h3>Braided Bracelets</h3>
  <p class="description">A classic braided bracelet, blending comfort and style for a timeless look on any occasion.</p>
  <p class="price">$140</p>

  <label for="color2">Color:</label>
  <select id="color2" name="color">
    <option value="black">Black</option>
    <option value="red">Red</option>
    <option value="blue">Blue</option>
    <option value="brown">Brown</option>
  </select>

  <label for="size2">Size:</label>
  <select id="size2" name="size">
  <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Braided Bracelets">
  <input type="hidden" name="price" value="140">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 3 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image49.jpeg" alt="Evil Eye Decor Bracelets">
  <h3>Evil Eye Decor Bracelets</h3>
  <p class="description">A stylish Evil Eye decor bracelet, designed to bring good vibes while adding a trendy touch to your outfit.</p>
  <p class="price">$120</p>

  <label for="color3">Color:</label>
  <select id="color3" name="color">
    <option value="black">Black</option>
    <option value="blue">Blue</option>
    <option value="brown">Brown</option>
  </select>

  <label for="size3">Size:</label>
  <select id="size3" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Evil Eye Decor Bracelets">
  <input type="hidden" name="price" value="120">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 4 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image50.jpg" alt="Trendy Watch">
  <h3>Trendy Watch</h3>
  <p class="description">A trendy watch, combining elegance and practicality, ideal for both casual and formal settings.</p>
  <p class="price">$230</p>

  <label for="color4">Color:</label>
  <select id="color4" name="color">
    <option value="black">Black</option>
    <option value="brown">Brown</option>
  </select>

  <label for="size4">Size:</label>
  <select id="size4" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Trendy Watch">
  <input type="hidden" name="price" value="230">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 5 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image51.jpeg" alt="Cross Brooch">
  <h3>Cross Brooch</h3>
  <p class="description">A sleek and elegant cross brooch that adds a touch of sophistication and charm to any formal or casual attire.</p>
  <p class="price">$145</p>

  <label for="color5">Color:</label>
  <select id="color5" name="color">
    <option value="black">Black</option>
    <option value="silver">Silver</option>
    <option value="gold">Gold</option>
  </select>

  <label for="size5">Size:</label>
  <select id="size5" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Cross Brooch">
  <input type="hidden" name="price" value="145">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
<!-- Product 6 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image52.jpeg" alt="Geometric Pendant Necklace">
  <h3>Geometric Pendant Necklace</h3>
  <p class="description">A stylish geometric pendant necklace that brings a modern and artistic touch to your look, suitable for any occasion.</p>
  <p class="price">$200</p>

  <label for="color6">Color:</label> 
  <select id="color6" name="color"> 
    <option value="black">Black</option>
    <option value="silver">Silver</option>
    <option value="gold">Gold</option>
  </select>

  <label for="size6">Size:</label> 
  <select id="size6" name="size"> 
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Geometric Pendant Necklace">  
  <input type="hidden" name="price" value="200"> 
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
<!-- Product 7 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image53.jpeg" alt="Men's Tie">
  <h3>Men's Tie</h3>
  <p class="description">A classic and stylish tie perfect for formal occasions, weddings, or business meetings, adding a touch of elegance to your outfit.</p>
  <p class="price">$150</p>

  <label for="color7">Color:</label>
  <select id="color7" name="color">
    <option value="black">Black</option>
    <option value="brown">Brown</option>
    <option value="red">Red</option>
    <option value="navy-blue">Navy Blue</option>
    <option value="grey">Grey</option>
  </select>

  <label for="size7">Size:</label>
  <select id="size7" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Men's Tie">
  <input type="hidden" name="price" value="150">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
<!-- Product 8 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image54.jpeg" alt="Men's Wallet">
  <h3>Men's Wallet</h3>
  <p class="description">A premium leather wallet with multiple compartments for cash, cards, and IDs, combining functionality with timeless style.</p>
  <p class="price">$250</p>

  <label for="color8">Color:</label>
  <select id="color8" name="color">
    <option value="black">Black</option>
    <option value="brown">Brown</option>
  </select>

  <label for="size8">Size:</label>
  <select id="size8" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Men's Wallet">
  <input type="hidden" name="price" value="250">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
<!-- Product 9 (Men's Accessories) -->
<form method="post" action="category-accessories.php" class="product-card">
  <img src="../../Image/image55.jpeg" alt="Cross Ring">
  <h3>Cross Ring</h3>
  <p class="description">A stylish cross ring crafted with high-quality materials, perfect for adding a bold statement to any outfit.</p>
  <p class="price">$110</p>

  <label for="color9">Color:</label>
  <select id="color9" name="color">
    <option value="black">Black</option>
    <option value="silver">Silver</option>
    <option value="brown">Brown</option>
    <option value="gold">Gold</option>
  </select>

  <label for="size9">Size:</label>
  <select id="size9" name="size">
    <option value="Normal">Normal Size</option>
  </select>

  <input type="hidden" name="product_name" value="Cross Ring">
  <input type="hidden" name="price" value="110">
  <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
</section>

 <!-- Women's Accessories -->
<h3>Women's Accessories</h3>
<div class="product-grid">
    <!-- Product 1 (Neck Scarf) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image56.jpeg" alt="Neck Scarf">
        <h3>Neck Scarf</h3>
        <p class="description">A stylish neck scarf that adds a chic touch to any outfit. 
          Available in multiple vibrant colors.</p>
        <p class="price">$110</p>

        <label for="color1">Color:</label>
        <select id="color1" name="color">
            <option value="Red">Red</option>
            <option value="Blue">Blue</option>
            <option value="Green">Green</option>
            <option value="Black">Black</option>
        </select>

        <label for="size1">Size:</label>
        <select id="size1" name="size">
        <option value="S">Small</option>
                              <option value="M">Medium</option>
                              <option value="L">Large</option>
        </select>

        <input type="hidden" name="product_name" value="Neck Scarf">
        <input type="hidden" name="price" value="110">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 2 (Trendy Women's Watch) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image57.jpeg" alt="Trendy Women's Watch">
        <h3>Trendy Women's Watch</h3>
        <p class="description">A chic women's watch, perfect for both casual and formal occasions.</p>
        <p class="price">$290</p>

        <label for="color2">Color:</label>
        <select id="color2" name="color">
            <option value="Black">Black</option>
            <option value="Gold">Gold</option>
            <option value="Silver">Silver</option>
        </select>

        <label for="size2">Size:</label>
        <select id="size2" name="size">
        <option value="S">Small</option>
                              <option value="M">Medium</option>
                              <option value="L">Large</option>
        </select>

        <input type="hidden" name="product_name" value="Trendy Women's Watch">
        <input type="hidden" name="price" value="290">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 3 (Hip Belt) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image58.jpeg" alt="Hip Belt">
        <h3>Hip Belt</h3>
        <p class="description">A trendy hip belt to accessorize your outfit with style and elegance.</p>
        <p class="price">$150</p>

        <label for="color3">Color:</label>
        <select id="color3" name="color">
            <option value="Black">Black</option>
            <option value="Brown">Brown</option>
            <option value="Cream">Cream</option>
            <option value="White">White</option>
        </select>

        <label for="size3">Size:</label>
        <select id="size3" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Hip Belt">
        <input type="hidden" name="price" value="150">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 4 (Fashion Glasses) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image59.jpeg" alt="Fashion Glasses">
        <h3>Fashion Glasses</h3>
        <p class="description">Sunglasses that bring a trendy and fashionable look to any outfit.</p>
        <p class="price">$200</p>

        <label for="color4">Color:</label>
        <select id="color4" name="color">
            <option value="Black">Black</option>
            <option value="Blue">Blue</option>
            <option value="Green">Green</option>
            <option value="Pink">Pink</option>
            <option value="Brown">Brown</option>
        </select>

        <label for="size4">Size:</label>
        <select id="size4" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Fashion Glasses">
        <input type="hidden" name="price" value="200">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 5 (Jewelry Set) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image60.jpeg" alt="Jewelry Set">
        <h3>Jewelry Set</h3>
        <p class="description">An elegant jewelry set to complement any formal or casual look.</p>
        <p class="price">$570</p>

        <label for="color5">Color:</label>
        <select id="color5" name="color">
            <option value="Gold">Gold</option>
            <option value="Silver">Silver</option>
            <option value="Diamond">Diamond</option>
        </select>

        <label for="size5">Size:</label>
        <select id="size5" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Jewelry Set">
        <input type="hidden" name="price" value="570">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 6 (Infinity Bracelet) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image61.jpeg" alt="Infinity Bracelet">
        <h3>Infinity Bracelet</h3>
        <p class="description">An elegant infinity bracelet, perfect for adding a timeless touch to your accessory collection.</p>
        <p class="price">$220</p>

        <label for="color6">Color:</label>
        <select id="color6" name="color">
            <option value="Silver">Silver</option>
            <option value="Gold">Gold</option>
            <option value="Rose-gold">Rose Gold</option>
            <option value="Black">Black</option>
        </select>

        <label for="size6">Size:</label>
        <select id="size6" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Infinity Bracelet">
        <input type="hidden" name="price" value="220">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 7 (Bool Bands) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image67.jpg" alt="Bool Bands">
        <h3>Bool Bands</h3>
        <p class="description">Comfortable and stylish bands, perfect for casual and sporty looks.</p>
        <p class="price">$25</p>

        <label for="color7">Color:</label>
        <select id="color7" name="color">
            <option value="Black">Black</option>
            <option value="Orange">Orange</option>
            <option value="Blue">Navy Blue</option>
            <option value="Yellow">Yellow</option>
            <option value="Pink">Pink</option>
            <option value="White">White</option>
            <option value="Purple">Purple</option>
            <option value="Green">Green</option>
        </select>

        <label for="size7">Size:</label>
        <select id="size7" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Bool Bands">
        <input type="hidden" name="price" value="25">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 8 (Anklets) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image62.jpeg" alt="Anklets">
        <h3>Anklets</h3>
        <p class="description">Charming anklets designed to elevate your casual look with a touch of elegance.</p>
        <p class="price">$200</p>

        <label for="color8">Color:</label>
        <select id="color8" name="color">
            <option value="Silver">Silver</option>
            <option value="Gold">Gold</option>
        </select>

        <label for="size8">Size:</label>
        <select id="size8" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Anklets">
        <input type="hidden" name="price" value="200">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 9 (Chiffon Hair Clips) -->
    <form method="post" action="category-accessories.php" class="product-card">
        <img src="../../Image/image64.jpeg" alt="Chiffon Hair Clips">
        <h3>Chiffon Hair Clips</h3>
        <p class="description">Stylish chiffon hair clips, perfect for creating an elegant hairstyle.</p>
        <p class="price">$50</p>

        <label for="color9">Color:</label>
        <select id="color9" name="color">
            <option value="Purple">Purple</option>
            <option value="Red">Red</option>
            <option value="Yellow">Yellow</option>
            <option value="Pink">Pink</option>
            <option value="Green">Green</option>
        </select>

        <label for="size9">Size:</label>
        <select id="size9" name="size">
            <option value="Normal">Normal Size</option>
        </select>

        <input type="hidden" name="product_name" value="Chiffon Hair Clips">
        <input type="hidden" name="price" value="50">
        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>

    <!-- Product 10 (Crock Brooch) -->
<form method="post" action="category-accessories.php" class="product-card">
    <img src="../../Image/image65.jpeg" alt="Crock Brooch">
    <h3>Crock Brooch</h3>
    <p class="description">A beautiful brooch to add a stylish touch to any outfit.</p>
    <p class="price">$300</p>

    <label for="color10">Color:</label>
    <select id="color10" name="color">
        <option value="gold">Gold</option>
        <option value="silver">Silver</option>
    </select>

    <label for="size10">Size:</label>
    <select id="size10" name="size">
        <option value="Normal">Normal Size</option>
    </select>

    <input type="hidden" name="product_name" value="Crock Brooch">
    <input type="hidden" name="price" value="300">
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 11 (Women's Wallet) -->
<form method="post" action="category-accessories.php" class="product-card">
    <img src="../../Image/image66.jpeg" alt="Women's Wallet">
    <h3>Women's Wallet</h3>
    <p class="description">A sleek and stylish wallet perfect for everyday use.</p>
    <p class="price">$350</p>

    <label for="color11">Color:</label>
    <select id="color11" name="color">
        <option value="Black">Black</option>
        <option value="Brown">Brown</option>
        <option value="White">White</option>
        <option value="Pink">Pink</option>
        <option value="Blue">Blue</option>
    </select>

    <label for="size11">Size:</label>
    <select id="size11" name="size">
        <option value="Normal">Normal Size</option>
    </select>

    <input type="hidden" name="product_name" value="Women's Wallet">
    <input type="hidden" name="price" value="350">
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>

<!-- Product 12 (Latest Handbags with Chain) -->
<form method="post" action="category-accessories.php" class="product-card">
    <img src="../../Image/image63.jpeg" alt="Latest Handbags with Chain">
    <h3>Latest Handbags with Chain</h3>
    <p class="description">A trendy handbag with a stylish chain, perfect for any occasion.</p>
    <p class="price">$420</p>

    <label for="color12">Color:</label>
    <select id="color12" name="color">
        <option value="Black">Black</option>
        <option value="Grey">Grey</option>
        <option value="Red">Red</option>
        <option value="White">White</option>
    </select>

    <label for="size12">Size:</label>
    <select id="size12" name="size">
        <option value="Normal">Normal Size</option>
    </select>

    <input type="hidden" name="product_name" value="Latest Handbags with Chain">
    <input type="hidden" name="price" value="420">
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
</form>
</div>

    </section>
  </main>
<footer class="footer">
  <div class="footer-container">
    <div class="footer-links">
      <h3>Quick Links</h3>
      <ul>
        <li><a href="Home.php">Home</a></li>
        <li><a href="About.php">About Us</a></li>
        <li><a href="Productcategories.php">Products</a></li>
        <li><a href="inquiry.php">Services</a></li>
      </ul>
    </div>

    <div class="footer-contact">
      <h3>Contact Info</h3>
      <ul>
        <li><i class="fas fa-phone"></i> <a href="tel:+94710560495">+94 710 560 495</a></li>
        <li><i class="fas fa-envelope"></i> <a href="mailto:auvishcloset@gmail.com">auvishcloset@gmail.com</a></li>
        <li><i class="fas fa-map-marker-alt"></i> 05, Hill Street, London</li>
      </ul>
    </div>

    <div class="footer-social">
      <h3>Follow Us</h3>
      <div class="social-icons">
        <a href="#" target="_blank"><i class="fab fa-facebook"></i></a>
        <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
        <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
        <a href="#" target="_blank"><i class="fab fa-linkedin"></i></a>
      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <p>&copy; 2026 Powered by <strong>Auvish Closet</strong>. All Rights Reserved.</p>
  </div>
</footer>


</body>
</html>
