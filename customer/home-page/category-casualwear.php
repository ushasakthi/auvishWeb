<?php 
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Casual Wear | Auvish Closet</title>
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
      <h2>Casual Wear</h2>
   
      <h3>Women's Casual Wear</h3>
      <div class="product-grid">
      <?php
          // Database connection
          $conn = new mysqli('localhost', 'root', '', 'auvishWeb');

     
          if ($conn->connect_error) {
              die('Connection failed: ' . $conn->connect_error);
          }

          
          $sql = "SELECT DISTINCT name, image, description, price, id FROM products WHERE category = 'casual_wear'";
          $result = $conn->query($sql);

        
          if ($result->num_rows > 0) {
          
              while ($row = $result->fetch_assoc()) {
                  ?>
                  <div class="product-card">
                      <img src="../../admin/uploads/<?php echo $row['image']; ?>" alt="<?php echo $row['name']; ?>">
                      <h3><?php echo $row['name']; ?></h3>
                      <p class="description"><?php echo $row['description']; ?></p>
                      <p class="price">$<?php echo $row['price']; ?></p>
                      
                      <form method="post" action="cart.php">
                          <input type="hidden" name="product_name" value="<?php echo $row['name']; ?>">
                          <input type="hidden" name="price" value="<?php echo $row['price']; ?>">
                          
                          <label for="size_<?php echo $row['id']; ?>">Size:</label>
                          <select id="size_<?php echo $row['id']; ?>" name="size">
                              <option value="S">Small</option>
                              <option value="M">Medium</option>
                              <option value="L">Large</option>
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
      <!-- Product 1 -->
<div class="product-card">
  <img src="../../Image/image68.jpeg" alt="Casual Puff Hand Frock">
  <h3>Casual Puff Hand Frock</h3>
  <p class="description">A stylish puff-hand frock, perfect for casual outings and relaxed events.</p>
  <p class="price">$130</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Casual Puff Hand Frock">
    <input type="hidden" name="price" value="130">
    
    <label for="size1">Size:</label>
    <select id="size1" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color1">Color:</label>
    <select id="color1" name="color">
      <option value="Pink">Pink</option>
      <option value="White">White</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 2 -->
<div class="product-card">
  <img src="../../Image/image69.jpeg" alt="Women Sporty Wear">
  <h3>Women Sporty Wear</h3>
  <p class="description">Comfortable and trendy sporty wear for your fitness routine or casual wear.</p>
  <p class="price">$170</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Women Sporty Wear">
    <input type="hidden" name="price" value="170">
    
    <label for="size2">Size:</label>
    <select id="size2" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color2">Color:</label>
    <select id="color2" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="Red">Red</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 3 -->
<div class="product-card">
  <img src="../../Image/image70.jpeg" alt="Full Neck T Shirt with Pant">
  <h3>Full Neck T-Shirt with Pant</h3>
  <p class="description">A comfortable full-neck t-shirt paired with pants for a stylish casual look.</p>
  <p class="price">$105</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Full Neck T-Shirt with Pant">
    <input type="hidden" name="price" value="105">
    
    <label for="size3">Size:</label>
    <select id="size3" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color3">Color:</label>
    <select id="color3" name="color">
      <option value="Black">Black</option>
      <option value="Blue">Blue</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image71.jpeg" alt="Trendy Pants">
  <h3>Trendy Pants</h3>
  <p class="description">Fashionable and comfortable trendy pants perfect for any casual occasion.</p>
  <p class="price">$150</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Trendy Pants">
    <input type="hidden" name="price" value="150">
    
    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color4">Color:</label>
    <select id="color4" name="color">
      <option value="Black">Black</option>
      <option value="Beige">Beige</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image72.jpeg" alt="Women Casual Shirt">
  <h3>Women Casual Shirt</h3>
  <p class="description">A comfortable and stylish casual shirt, perfect for a day out with friends.</p>
  <p class="price">$100</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Women Casual Shirt">
    <input type="hidden" name="price" value="100">
    
    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color5">Color:</label>
    <select id="color5" name="color">
      <option value="White">White</option>
      <option value="Pink">Pink</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image73.jpeg" alt="Velvet Full Sleeve Long Frock">
  <h3>Velvet Full Sleeve Long Frock</h3>
  <p class="description">A luxurious velvet full-sleeve long frock, perfect for casual and semi-casual occasions.</p>
  <p class="price">$145</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Velvet Full Sleeve Long Frock">
    <input type="hidden" name="price" value="145">
    
    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color6">Color:</label>
    <select id="color6" name="color">
      <option value="Black">Black</option>
      <option value="Red">Red</option>
      <option value="Green">Green</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image74.jpeg" alt="V Neck Short Sleeve T-Shirt">
  <h3>V Neck Short Sleeve T-Shirt</h3>
  <p class="description">A comfortable V-neck short sleeve t-shirt for a laid-back, casual look.</p>
  <p class="price">$190</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="V Neck Short Sleeve T-Shirt">
    <input type="hidden" name="price" value="190">
    
    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color7">Color:</label>
    <select id="color7" name="color">
      <option value="White">White</option>
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image75.jpeg" alt="Long Skirt and Blouse">
  <h3>Long Skirt and Blouse</h3>
  <p class="description">A graceful long skirt paired with a matching blouse, perfect for elegant and casual outings.</p>
  <p class="price">$200</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Long Skirt and Blouse">
    <input type="hidden" name="price" value="200">
    
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color8">Color:</label>
    <select id="color8" name="color">
      <option value="Blue">Blue</option>
      <option value="Black">Black</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image76.jpeg" alt="Button Frock with Shirt Neck">
  <h3>Button Frock with Shirt Neck</h3>
  <p class="description">A charming button-up frock with a stylish shirt collar, perfect for both casual and casual occasions.</p>
  <p class="price">$160</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Button Frock with Shirt Neck">
    <input type="hidden" name="price" value="160">
    
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color9">Color:</label>
    <select id="color9" name="color">
      <option value="Red">Red</option>
      <option value="White">White</option>
      <option value="Navy Blue">Navy Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image77.jpeg" alt="Denim Skirt">
  <h3>Denim Skirt</h3>
  <p class="description">A classic denim skirt that provides comfort and style for everyday wear.</p>
  <p class="price">$100</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Denim Skirt">
    <input type="hidden" name="price" value="100">
    
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color10">Color:</label>
    <select id="color10" name="color">
      <option value="Blue">Blue</option>
      <option value="Light Blue">Light Blue</option>
      <option value="Dark Blue">Dark Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 11 -->
<div class="product-card">
  <img src="../../Image/image78.jpeg" alt="Denim Trouser">
  <h3>Denim Trouser</h3>
  <p class="description">Comfortable denim trousers for a stylish, laid-back look, ideal for casual outings.</p>
  <p class="price">$230</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Denim Trouser">
    <input type="hidden" name="price" value="230">
    
    <label for="size11">Size:</label>
    <select id="size11" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color11">Color:</label>
    <select id="color11" name="color">
      <option value="Blue">Blue</option>
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 12 -->
<div class="product-card">
  <img src="../../Image/image79.jpg" alt="Trendy Full Sleeve Shirt and Short Skirt">
  <h3>Trendy Full Sleeve Shirt and Short Skirt</h3>
  <p class="description">A trendy full-sleeve shirt paired with a short skirt for a fashionable and youthful look.</p>
  <p class="price">$185</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Trendy Full Sleeve Shirt and Short Skirt">
    <input type="hidden" name="price" value="185">
    
    <label for="size12">Size:</label>
    <select id="size12" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color12">Color:</label>
    <select id="color12" name="color">
      <option value="Pink">Pink</option>
      <option value="White">White</option>
      <option value="Black">Black</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 13 -->
<div class="product-card">
  <img src="../../Image/image80.jpg" alt="Long Leggings">
  <h3>Long Leggings</h3>
  <p class="description">Comfortable and stylish long leggings, great for workouts, casual wear, or lounging.</p>
  <p class="price">$95</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Long Leggings">
    <input type="hidden" name="price" value="95">
    
    <label for="size13">Size:</label>
    <select id="size13" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color13">Color:</label>
    <select id="color13" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="Navy Blue">Navy Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 14 -->
<div class="product-card">
  <img src="../../Image/image81.jpg" alt="V Neck Frock">
  <h3>V Neck Frock</h3>
  <p class="description">A flattering V-neck frock, perfect for a smart yet relaxed casual appearance.</p>
  <p class="price">$170</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="V Neck Frock">
    <input type="hidden" name="price" value="170">
    
    <label for="size14">Size:</label>
    <select id="size14" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color14">Color:</label>
    <select id="color14" name="color">
      <option value="Red">Red</option>
      <option value="Pink">Pink</option>
      <option value="Black">Black</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 15 -->
<div class="product-card">
  <img src="../../Image/image82.jpeg" alt="Denim Shirt">
  <h3>Denim Shirt</h3>
  <p class="description">A classic denim shirt, stylish and versatile for both casual and semi-casual wear.</p>
  <p class="price">$150</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Denim Shirt">
    <input type="hidden" name="price" value="150">
    
    <label for="size15">Size:</label>
    <select id="size15" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color15">Color:</label>
    <select id="color15" name="color">
      <option value="Blue">Blue</option>
      <option value="Light Blue">Light Blue</option>
      <option value="Dark Blue">Dark Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
</section>      
<!-- Men's CasualWear -->
<section class="products">
  <h3 class="section-title">Men's Casual Wear</h3>
  <div class="product-grid">
  <!-- Product 1 -->
  <div class="product-card">
    <img src="../../Image/image85.jpeg" alt="Stripes Full Sleeve T-Shirt">
    <h3>Stripes Full Sleeve T-Shirt</h3>
    <p class="description">A stylish full sleeve t-shirt with stripes, perfect for casual outings and 
      comfort.</p>
    <p class="price">$140</p>
    <form method="post" action="cart.php">
      <input type="hidden" name="product_name" value="Stripes Full Sleeve T-Shirt">
      <input type="hidden" name="price" value="140">
      <label for="size1">Size:</label>
      <select id="size1" name="size">
        <option value="S">Small</option>
        <option value="M">Medium</option>
        <option value="L">Large</option>
      </select>
      <label for="color1">Color:</label>
      <select id="color1" name="color">
        <option value="Black">Black</option>
        <option value="Blue">Blue</option>
        <option value="Grey">Grey</option>
      </select>
      <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>
  </div>

  <!-- Product 2 -->
  <div class="product-card">
    <img src="../../Image/image86.jpeg" alt="Short Sleeve Neck T-Shirt">
    <h3>Short Sleeve Neck T-Shirt</h3>
    <p class="description">Comfortable and breathable short sleeve neck t-shirt for casual wear.</p>
    <p class="price">$130</p>
    <form method="post" action="cart.php">
      <input type="hidden" name="product_name" value="Short Sleeve Neck T-Shirt">
      <input type="hidden" name="price" value="130">
      <label for="size2">Size:</label>
      <select id="size2" name="size">
        <option value="S">Small</option>
        <option value="M">Medium</option>
        <option value="L">Large</option>
      </select>
      <label for="color2">Color:</label>
      <select id="color2" name="color">
        <option value="White">White</option>
        <option value="Black">Black</option>
        <option value="Red">Red</option>
      </select>
      <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>
  </div>

  <!-- Product 3 -->
  <div class="product-card">
    <img src="../../Image/image87.jpeg" alt="Casual Shorts">
    <h3>Casual Shorts</h3>
    <p class="description">Comfortable casual shorts for summer and easygoing days.</p>
    <p class="price">$225</p>
    <form method="post" action="cart.php">
      <input type="hidden" name="product_name" value="Casual Shorts">
      <input type="hidden" name="price" value="225">
      <label for="size3">Size:</label>
      <select id="size3" name="size">
        <option value="S">Small</option>
        <option value="M">Medium</option>
        <option value="L">Large</option>
      </select>
      <label for="color3">Color:</label>
      <select id="color3" name="color">
        <option value="Khaki">Khaki</option>
        <option value="Navy">Navy</option>
        <option value="Black">Black</option>
      </select>
      <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
    </form>
  </div>
<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image88.jpeg" alt="Casual Full Sleeve T-Shirt">
  <h3>Casual Full Sleeve T-Shirt</h3>
  <p class="description">A comfortable and stylish full sleeve T-shirt for casual outings.</p>
  <p class="price">$300</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Casual Full Sleeve T-Shirt">
    <input type="hidden" name="price" value="300">
    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image89.jpeg" alt="Denim Set">
  <h3>Denim Set</h3>
  <p class="description">A stylish denim set for a trendy look.</p>
  <p class="price">$190</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Denim Set">
    <input type="hidden" name="price" value="190">
    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image90.jpeg" alt="Full Sleeve Shirt">
  <h3>Full Sleeve Shirt</h3>
  <p class="description">A classic full sleeve shirt for a sharp appearance.</p>
  <p class="price">$150</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Full Sleeve Shirt">
    <input type="hidden" name="price" value="150">
    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image91.jpeg" alt="Denim Trouser">
  <h3>Denim Trouser</h3>
  <p class="description">Durable denim trousers, perfect for any casual setting.</p>
  <p class="price">$250</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Denim Trouser">
    <input type="hidden" name="price" value="250">
    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="30">30</option>
      <option value="32">32</option>
      <option value="34">34</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image92.jpeg" alt="Casual Shirt with Inner T-Shirt">
  <h3>Casual Shirt with Inner T-Shirt</h3>
  <p class="description">A fashionable shirt paired with a matching inner T-shirt.</p>
  <p class="price">$400</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Casual Shirt with Inner T-Shirt">
    <input type="hidden" name="price" value="400">
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image93.jpeg" alt="High Neck Full Sleeve T-Shirt">
  <h3>High Neck Full Sleeve T-Shirt</h3>
  <p class="description">Stay cozy with this high neck full sleeve T-shirt.</p>
  <p class="price">$350</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="High Neck Full Sleeve T-Shirt">
    <input type="hidden" name="price" value="350">
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image94.jpg" alt="Casual Shirts">
  <h3>Casual Shirts</h3>
  <p class="description">Lightweight casual shirts for a relaxed and stylish look.</p>
  <p class="price">$500</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Casual Shirts">
    <input type="hidden" name="price" value="500">
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 11 -->
<div class="product-card">
  <img src="../../Image/image95.jpg" alt="Floral Casual Shirts">
  <h3>Floral Casual Shirts</h3>
  <p class="description">Vibrant floral-patterned casual shirts for a unique style.</p>
  <p class="price">$150</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Floral Casual Shirts">
    <input type="hidden" name="price" value="150">
    <label for="size11">Size:</label>
    <select id="size11" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 12 -->
<div class="product-card">
  <img src="../../Image/image96.jpeg" alt="Shorts">
  <h3>Shorts</h3>
  <p class="description">Comfortable and breathable shorts for casual wear.</p>
  <p class="price">$200</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Shorts">
    <input type="hidden" name="price" value="200">
    <label for="size12">Size:</label>
    <select id="size12" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 13 -->
<div class="product-card">
  <img src="../../Image/image97.jpeg" alt="Full Sleeve Shirt with Trouser">
  <h3>Full Sleeve Shirt with Trouser</h3>
  <p class="description">A smart combination of a full sleeve shirt and matching trouser.</p>
  <p class="price">$450</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Full Sleeve Shirt with Trouser">
    <input type="hidden" name="price" value="450">
    <label for="size13">Size:</label>
    <select id="size13" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 14 -->
<div class="product-card">
  <img src="../../Image/image98.jpeg" alt="Casual Trouser">
  <h3>Casual Trouser</h3>
  <p class="description">Classic and comfortable casual trousers for everyday wear.</p>
  <p class="price">$180</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Casual Trouser">
    <input type="hidden" name="price" value="180">
    <label for="size14">Size:</label>
    <select id="size14" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 15 -->
<div class="product-card">
  <img src="../../Image/image99.jpeg" alt="Stripes Wear">
  <h3>Stripes Wear</h3>
  <p class="description">A stylish striped outfit for a modern look.</p>
  <p class="price">$190</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Stripes Wear">
    <input type="hidden" name="price" value="190">
    <label for="size15">Size:</label>
    <select id="size15" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
</section>
<!-- Kids's CasualWear -->
<section class="products">
  <h3 class="section-title">Kids's Casual Wear</h3>
  <div class="product-grid">
    <!-- Product 1 -->
<div class="product-card">
  <img src="../../Image/image100.jpeg" alt="Kid Boy Shorts with T-Shirt">
  <h3>Kid Boy Shorts with T-Shirt</h3>
  <p class="description">A comfortable and stylish set for active kids.</p>
  <p class="price">$125</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Shorts with T-Shirt">
    <input type="hidden" name="price" value="125">
    
    <label for="size1">Size:</label>
    <select id="size1" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 2 -->
<div class="product-card">
  <img src="../../Image/image109.jpeg" alt="Kid Girl T-Shirt">
  <h3>Kid Girl T-Shirt</h3>
  <p class="description">A cute and comfy T-shirt for everyday wear.</p>
  <p class="price">$150</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl T-Shirt">
    <input type="hidden" name="price" value="150">
    
    <label for="size2">Size:</label>
    <select id="size2" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 3 -->
<div class="product-card">
  <img src="../../Image/image101.jpeg" alt="Kid Boy Full Sleeve T-Shirt">
  <h3>Kid Boy Full Sleeve T-Shirt</h3>
  <p class="description">Stylish and cozy full-sleeve T-shirt for boys.</p>
  <p class="price">$200</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Full Sleeve T-Shirt">
    <input type="hidden" name="price" value="200">
    
    <label for="size3">Size:</label>
    <select id="size3" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image107.jpeg" alt="Kid Girl Denim Shirt">
  <h3>Kid Girl Denim Shirt</h3>
  <p class="description">Trendy denim shirt for girls, perfect for outings.</p>
  <p class="price">$130</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Denim Shirt">
    <input type="hidden" name="price" value="130">
    
    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image102.jpeg" alt="Kid Boy Shirt with Inner T-Shirt">
  <h3>Kid Boy Shirt with Inner T-Shirt</h3>
  <p class="description">A stylish layered look for boys.</p>
  <p class="price">$128</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Shirt with Inner T-Shirt">
    <input type="hidden" name="price" value="128">
    
    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image104.jpeg" alt="Kid Girl Ruffle Long Set">
  <h3>Kid Girl Ruffle Long Set</h3>
  <p class="description">Adorable ruffle outfit set for special occasions.</p>
  <p class="price">$180</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Ruffle Long Set">
    <input type="hidden" name="price" value="180">
    
    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image103.jpeg" alt="Kid Boy Printed T-Shirt with Shorts Set">
  <h3>Kid Boy Printed T-Shirt with Shorts Set</h3>
  <p class="description">Fun and playful outfit set for boys.</p>
  <p class="price">$220</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Printed T-Shirt with Shorts Set">
    <input type="hidden" name="price" value="220">
    
    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image105.jpeg" alt="Kid Girl Sun Suit Dress">
  <h3>Kid Girl Sun Suit Dress</h3>
  <p class="description">Bright and breezy dress perfect for summer.</p>
  <p class="price">$180</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Sun Suit Dress">
    <input type="hidden" name="price" value="180">
    
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image108.jpeg" alt="Kid Boy Denim Wear">
  <h3>Kid Boy Denim Wear</h3>
  <p class="description">Durable and trendy denim outfit for boys.</p>
  <p class="price">$140</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Denim Wear">
    <input type="hidden" name="price" value="140">
    
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image106.jpeg" alt="Kid Girl Shirt">
  <h3>Kid Girl Shirt</h3>
  <p class="description">Chic and versatile shirt for girls.</p>
  <p class="price">$250</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Shirt">
    <input type="hidden" name="price" value="250">
    
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
</section>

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
