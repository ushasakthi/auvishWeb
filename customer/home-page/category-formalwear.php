<?php 
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Formal Wear | Auvish Closet</title>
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
      <h2>Formal Wear</h2> 

      <!-- Women's Formal Wear -->
      <h3>Women's Formal Wear</h3>
      <div class="product-grid">
        <?php
          // Database connection
          $conn = new mysqli('localhost', 'root', '', 'auvishWeb');

          if ($conn->connect_error) {
              die('Connection failed: ' . $conn->connect_error);
          }

        
          $sql = "SELECT DISTINCT name, image, description, price, id FROM products WHERE category ='formal_wear'";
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
  <img src="../../Image/image110.jpeg" alt="High Neck T-Shirt with Coat">
  <h3>High Neck T-Shirt with Coat</h3>
  <p class="description">Elegant and stylish, perfect for formal occasions.</p>
  <p class="price">$145</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="High Neck T-Shirt with Coat">
    <input type="hidden" name="price" value="145">
    
    <label for="size1">Size:</label>
    <select id="size1" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    
    <label for="color1">Color:</label>
    <select id="color1" name="color">
      <option value="Black">Black</option>
      <option value="Navy Blue">Navy Blue</option>
      <option value="Gray">Gray</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 2 -->
<div class="product-card">
  <img src="../../Image/image111.jpeg" alt="Sleeveless T-Shirt with Coat Set">
  <h3>Sleeveless T-Shirt with Coat Set</h3>
  <p class="description">A sophisticated two-piece set for a professional look.</p>
  <p class="price">$150</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Sleeveless T-Shirt with Coat Set">
    <input type="hidden" name="price" value="150">
    
    <label for="size2">Size:</label>
    <select id="size2" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color2">Color:</label>
    <select id="color2" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 3 -->
<div class="product-card">
  <img src="../../Image/image112.jpeg" alt="Sleeveless Formal Suit with Pockets">
  <h3>Sleeveless Formal Suit with Pockets</h3>
  <p class="description">A chic sleeveless suit with functional pockets.</p>
  <p class="price">$200</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Sleeveless Formal Suit with Pockets">
    <input type="hidden" name="price" value="200">
    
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
      <option value="Gray">Gray</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image113.jpeg" alt="Formal Pants">
  <h3>Formal Pants</h3>
  <p class="description">Classic straight-cut pants for office wear.</p>
  <p class="price">$140</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal Pants">
    <input type="hidden" name="price" value="140">
    
    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color4">Color:</label>
    <select id="color4" name="color">
      <option value="Black">Black</option>
      <option value="Navy">Navy</option>
      <option value="Charcoal">Charcoal</option>
      <option value="Beige">Beige</option>
      <option value="Pink">Pink</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image114.jpeg" alt="Formal Coat with Short Skirt">
  <h3>Formal Coat with Short Skirt</h3>
  <p class="description">A modern and stylish coat-skirt combination.</p>
  <p class="price">$170</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal Coat with Short Skirt">
    <input type="hidden" name="price" value="170">
    
    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color5">Color:</label>
    <select id="color5" name="color">
      <option value="Black">Black</option>
      <option value="Red">Red</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image115.jpeg" alt="Full Raffle Formal Suit">
  <h3>Full Raffle Formal Suit</h3>
  <p class="description">An elegant formal suit with unique raffle details.</p>
  <p class="price">$280</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Full Raffle Formal Suit">
    <input type="hidden" name="price" value="280">
    
    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color6">Color:</label>
    <select id="color6" name="color">
      <option value="Black">Black</option>
      <option value="Gold">Gold</option>
      <option value="Red">Red</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image116.jpeg" alt="Short Sleeve V-Neck Formal Attire">
  <h3>Short Sleeve V-Neck Formal Attire</h3>
  <p class="description">A trendy and comfortable formal V-neck outfit.</p>
  <p class="price">$155</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Short Sleeve V-Neck Formal Attire">
    <input type="hidden" name="price" value="155">
    
    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color7">Color:</label>
    <select id="color7" name="color">
      <option value="Black">Black</option>
      <option value="Purple">Purple</option>
      <option value="Navy Blue">Navy Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image117.jpeg" alt="Button-Up Formal Full Sleeve Wear">
  <h3>Button-Up Formal Full Sleeve Wear</h3>
  <p class="description">A classic full-sleeve formal shirt with buttons.</p>
  <p class="price">$135</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Button-Up Formal Full Sleeve Wear">
    <input type="hidden" name="price" value="135">
    
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color8">Color:</label>
    <select id="color8" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Gray">Gray</option>
      <option value="Cream">Cream</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image118.jpeg" alt="V-Neck Shirt">
  <h3>V-Neck Shirt</h3>
  <p class="description">A versatile V-neck shirt ideal for formal or casual wear.</p>
  <p class="price">$230</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="V-Neck Shirt">
    <input type="hidden" name="price" value="230">
    
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color9">Color:</label>
    <select id="color9" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Light Blue">Light Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image119.jpeg" alt="Shirt with Short Skirt">
  <h3>Shirt with Short Skirt</h3>
  <p class="description">A modern shirt and skirt combination for business meetings.</p>
  <p class="price">$165</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Shirt with Short Skirt">
    <input type="hidden" name="price" value="165">
    
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color10">Color:</label>
    <select id="color10" name="color">
      <option value="Black">Black</option>
      <option value="Pink">Pink</option>
      <option value="White">White</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 11 -->
<div class="product-card">
  <img src="../../Image/image120.jpeg" alt="Shirt with Formal Pant">
  <h3>Shirt with Formal Pant</h3>
  <p class="description">A timeless shirt and pant set for a formal appearance.</p>
  <p class="price">$170</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Shirt with Formal Pant">
    <input type="hidden" name="price" value="170">
    
    <label for="size11">Size:</label>
    <select id="size11" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color11">Color:</label>
    <select id="color11" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Light Gray">Light Gray</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 12 -->
<div class="product-card">
  <img src="../../Image/image121.jpeg" alt="Diana Formal Wear">
  <h3>Diana Formal Wear</h3>
  <p class="description">A luxurious and elegant set for high-profile occasions.</p>
  <p class="price">$120</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Diana Formal Wear">
    <input type="hidden" name="price" value="120">
    
    <label for="size12">Size:</label>
    <select id="size12" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color12">Color:</label>
    <select id="color12" name="color">
      <option value="Black">Black</option>
      <option value="Ivory">Ivory</option>
      <option value="Gold">Gold</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
 </section>

 <!-- Men's FormalWear -->
<section class="products">
  <h3 class="section-title">Men's Formal  Wear</h3>
  <div class="product-grid">
  <!-- Product 1 -->
<div class="product-card">
  <img src="../../Image/image122.jpeg" alt="High Neck Flip Suit">
  <h3>High Neck Flip Suit</h3>
  <p class="description">A stylish high neck suit for formal occasions.</p>
  <p class="price">$120</p> 
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="High Neck Flip Suit">
    <input type="hidden" name="price" value="120">  
    <label for="size1">Size:</label>
    <select id="size1" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <label for="color1">Color:</label>
    <select id="color1" name="color">
      <option value="Black">Black</option>
      <option value="Navy">Navy</option>
      <option value="Grey">Grey</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 2 -->
<div class="product-card">
  <img src="../../Image/image124.jpeg" alt="Formal Shirt and Trouser">
  <h3>Formal Shirt and Trouser</h3>
  <p class="description">Perfect for office wear or formal events.</p>
  <p class="price">$180</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal Shirt and Trouser">
    <input type="hidden" name="price" value="180">
    
    <label for="size2">Size:</label>
    <select id="size2" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color2">Color:</label>
    <select id="color2" name="color">
      <option value="White">White</option>
      <option value="Blue">Blue</option>
      <option value="Black">Black</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 3 -->
<div class="product-card">
  <img src="../../Image/image123.jpeg" alt="High Neck Coat Suit">
  <h3>High Neck Coat Suit</h3>
  <p class="description">A sophisticated and elegant high neck coat suit.</p>
  <p class="price">$250</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="High Neck Coat Suit">
    <input type="hidden" name="price" value="250">
    
    <label for="size3">Size:</label>
    <select id="size3" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color3">Color:</label>
    <select id="color3" name="color">
      <option value="Black">Black</option>
      <option value="Dark Blue">Dark Blue</option>
      <option value="Charcoal">Charcoal</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image125.jpeg" alt="Floral Coat Suit">
  <h3>Floral Coat Suit</h3>
  <p class="description">A stylish floral pattern suit perfect for special events.</p>
  <p class="price">$135</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Floral Coat Suit">
    <input type="hidden" name="price" value="135">
    
    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color4">Color:</label>
    <select id="color4" name="color">
      <option value="Red">Red</option>
      <option value="White">White</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image126.jpeg" alt="Formal Coat without Inner Shirt">
  <h3>Formal Coat without Inner Shirt</h3>
  <p class="description">A sharp formal coat, perfect for pairing with shirts.</p>
  <p class="price">$190</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal Coat without Inner Shirt">
    <input type="hidden" name="price" value="190">
    
    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color5">Color:</label>
    <select id="color5" name="color">
      <option value="Black">Black</option>
      <option value="Navy">Navy</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image127.jpeg" alt="V Style Shirt with Coat">
  <h3>V Style Shirt with Coat</h3>
  <p class="description">A modern V-style shirt with a sophisticated coat.</p>
  <p class="price">$150</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="V Style Shirt with Coat">
    <input type="hidden" name="price" value="150">
    
    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color6">Color:</label>
    <select id="color6" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Beige">Beige</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image128.jpeg" alt="Formal Coat with Tie Set">
  <h3>Formal Coat with Tie Set</h3>
  <p class="description">A complete formal look with a tie and coat set.</p>
  <p class="price">$240</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal Coat with Tie Set">
    <input type="hidden" name="price" value="240">
    
    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color7">Color:</label>
    <select id="color7" name="color">
      <option value="Black">Black</option>
      <option value="Charcoal">Charcoal</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image129.jpeg" alt="Long Button Coat">
  <h3>Long Button Coat</h3>
  <p class="description">A long stylish coat with button detailing.</p>
  <p class="price">$330</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Long Button Coat">
    <input type="hidden" name="price" value="330">
    
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color8">Color:</label>
    <select id="color8" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="Brown">Brown</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image130.jpeg" alt="Rajasthani Style Neck Full Sleeve Attire">
  <h3>Rajasthani Style Neck Full Sleeve Attire</h3>
  <p class="description">A unique and traditional Rajasthani style outfit.</p>
  <p class="price">$175</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Rajasthani Style Neck Full Sleeve Attire">
    <input type="hidden" name="price" value="175">
    
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color9">Color:</label>
    <select id="color9" name="color">
      <option value="Blue">Blue</option>
      <option value="Black">Black</option>
      <option value="Maroon">Maroon</option>
      <option value="Pink">Pink</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image131.jpeg" alt="Pakistani Sherwani">
  <h3>Pakistani Sherwani</h3>
  <p class="description">Traditional Pakistani Sherwani for weddings and formal events.</p>
  <p class="price">$200</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Pakistani Sherwani">
    <input type="hidden" name="price" value="200">
    
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color10">Color:</label>
    <select id="color10" name="color">
      <option value="Ivory">Ivory</option>
      <option value="Black">Black</option>
      <option value="Beige">Beige</option>
      <option value="Green">Green</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 11 -->
<div class="product-card">
  <img src="../../Image/image132.jpeg" alt="Short Sleeve Formal Shirt with Sleeveless Coat">
  <h3>Short Sleeve Formal Shirt with Sleeveless Coat</h3>
  <p class="description">A stylish short sleeve shirt with a formal sleeveless coat.</p>
  <p class="price">$195</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Short Sleeve Formal Shirt with Sleeveless Coat">
    <input type="hidden" name="price" value="195">
    
    <label for="size11">Size:</label>
    <select id="size11" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color11">Color:</label>
    <select id="color11" name="color">
      <option value="White">White</option>
      <option value="Black">Black</option>
      <option value="Blue">Blue</option>
      <option value="Grey">Grey</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 12 -->
<div class="product-card">
  <img src="../../Image/image133.jpeg" alt="Formal T-Shirt with Long Trouser">
  <h3>Formal T-Shirt with Long Trouser</h3>
  <p class="description">A modern formal T-shirt and trouser set.</p>
  <p class="price">$160</p>
  
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Formal T-Shirt with Long Trouser">
    <input type="hidden" name="price" value="160">
    
    <label for="size12">Size:</label>
    <select id="size12" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color12">Color:</label>
    <select id="color12" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="White">White</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
</section>


<!-- Kids's FormalWear -->
<section class="products">
  <h3 class="section-title">Kids's Formal Wear</h3>
  <div class="product-grid">
<!-- Product 1 -->
<div class="product-card">
  <img src="../../Image/image134.jpeg" alt="Kid Boy Formal Coat with Tie">
  <h3>Kid Boy Formal Coat with Tie</h3>
  <p class="description">Classic formal coat paired with a stylish tie.</p>
  <p class="price">$120</p>
  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Formal Coat with Tie">
    <input type="hidden" name="price" value="120">

    <label for="size1">Size:</label>
    <select id="size1" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>
    <label for="color1">Color:</label>
    <select id="color1" name="color">
      <option value="Black">Black</option>
      <option value="Navy Blue">Navy Blue</option>
      <option value="Grey">Grey</option>
    </select>
    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 2 -->
<div class="product-card">
  <img src="../../Image/image140.jpeg" alt="Kid Girl Velvet Long Frock">
  <h3>Kid Girl Velvet Long Frock</h3>
  <p class="description">Elegant long velvet frock perfect for formal occasions.</p>
  <p class="price">$150</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Velvet Long Frock">
    <input type="hidden" name="price" value="150">

    <label for="size2">Size:</label>
    <select id="size2" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color2">Color:</label>
    <select id="color2" name="color">
      <option value="Maroon">Maroon</option>
      <option value="Navy Blue">Navy Blue</option>
      <option value="Emerald Green">Emerald Green</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 3 -->
<div class="product-card">
  <img src="../../Image/image135.jpeg" alt="Kid Boy Formal Sleeveless Coat">
  <h3>Kid Boy Formal Sleeveless Coat</h3>
  <p class="description">Stylish sleeveless coat for boys, ideal for formal wear.</p>
  <p class="price">$200</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Formal Sleeveless Coat">
    <input type="hidden" name="price" value="200">

    <label for="size3">Size:</label>
    <select id="size3" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color3">Color:</label>
    <select id="color3" name="color">
      <option value="Grey">Grey</option>
      <option value="Black">Black</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 4 -->
<div class="product-card">
  <img src="../../Image/image141.jpeg" alt="Kid Girl Long Coat with V-Style Neck">
  <h3>Kid Girl Long Coat with V-Style Neck</h3>
  <p class="description">Chic long coat with a stylish V-neck design for girls.</p>
  <p class="price">$200</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Long Coat with V-Style Neck">
    <input type="hidden" name="price" value="200">

    <label for="size4">Size:</label>
    <select id="size4" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color4">Color:</label>
    <select id="color4" name="color">
      <option value="Camel">Camel</option>
      <option value="Black">Black</option>
      <option value="Cream">Cream</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 5 -->
<div class="product-card">
  <img src="../../Image/image137.jpeg" alt="Kid Boy Formal Shirts with Trouser">
  <h3>Kid Boy Formal Shirts with Trouser</h3>
  <p class="description">Formal shirt and trouser set for boys, a classic ensemble.</p>
  <p class="price">$180</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Formal Shirts with Trouser">
    <input type="hidden" name="price" value="180">

    <label for="size5">Size:</label>
    <select id="size5" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color5">Color:</label>
    <select id="color5" name="color">
      <option value="White & Black">White & Black</option>
      <option value="Blue & Grey">Blue & Grey</option>
      <option value="White & Navy">White & Navy</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 6 -->
<div class="product-card">
  <img src="../../Image/image138.jpeg" alt="Kid Boy Coat with Inner T-Shirt">
  <h3>Kid Boy Coat with Inner T-Shirt</h3>
  <p class="description">Trendy coat with a comfortable inner T-shirt for boys.</p>
  <p class="price">$230</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Coat with Inner T-Shirt">
    <input type="hidden" name="price" value="230">

    <label for="size6">Size:</label>
    <select id="size6" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color6">Color:</label>
    <select id="color6" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="Blue">Blue</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 7 -->
<div class="product-card">
  <img src="../../Image/image142.jpeg" alt="Kid Girl Diana Formal Attire">
  <h3>Kid Girl Diana Formal Attire</h3>
  <p class="description">Graceful Diana-style formal outfit for girls.</p>
  <p class="price">$220</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Diana Formal Attire">
    <input type="hidden" name="price" value="220">

    <label for="size7">Size:</label>
    <select id="size7" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color7">Color:</label>
    <select id="color7" name="color">
      <option value="Pink">Pink</option>
      <option value="White">White</option>
      <option value="Purple">Purple</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
<!-- Product 8 -->
<div class="product-card">
  <img src="../../Image/image143.jpeg" alt="Kid Girl Formal Bow Frock">
  <h3>Kid Girl Formal Bow Frock</h3>
  <p class="description">Charming frock with a bow design, perfect for formal events.</p>
  <p class="price">$150</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Formal Bow Frock">
    <input type="hidden" name="price" value="150">
    
    <label for="size8">Size:</label>
    <select id="size8" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color8">Color:</label>
    <select id="color8" name="color">
      <option value="Pink">Pink</option>
      <option value="White">White</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 9 -->
<div class="product-card">
  <img src="../../Image/image136.jpeg" alt="Kid Boy Rajasthani Shaj Suit">
  <h3>Kid Boy Rajasthani Shaj Suit</h3>
  <p class="description">Traditional Rajasthani-style formal wear for boys.</p>
  <p class="price">$160</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy Rajasthani Shaj Suit">
    <input type="hidden" name="price" value="160">
    
    <label for="size9">Size:</label>
    <select id="size9" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color9">Color:</label>
    <select id="color9" name="color">
      <option value="Gold">Gold</option>
      <option value="Red">Red</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>
<!-- Product 10 -->
<div class="product-card">
  <img src="../../Image/image144.jpeg" alt="Kid Girl High Neck T-Shirt with Coat">
  <h3>Kid Girl High Neck T-Shirt with Coat</h3>
  <p class="description">Stylish high-neck t-shirt paired with a matching coat for girls.</p>
  <p class="price">$145</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl High Neck T-Shirt with Coat">
    <input type="hidden" name="price" value="145">
    
    <label for="size10">Size:</label>
    <select id="size10" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color10">Color:</label>
    <select id="color10" name="color">
      <option value="Pink">Pink</option>
      <option value="Grey">Grey</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 11 -->
<div class="product-card">
  <img src="../../Image/image145.jpeg" alt="Kid Girl Coat with Short Trouser">
  <h3>Kid Girl Coat with Short Trouser</h3>
  <p class="description">Elegant coat with matching short trouser for girls.</p>
  <p class="price">$155</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Coat with Short Trouser">
    <input type="hidden" name="price" value="155">
    
    <label for="size11">Size:</label>
    <select id="size11" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color11">Color:</label>
    <select id="color11" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Beige">Beige</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 12 -->
<div class="product-card">
  <img src="../../Image/image139.jpeg" alt="Kid Boy High Neck Suit">
  <h3>Kid Boy High Neck Suit</h3>
  <p class="description">A refined high-neck suit for boys, ideal for formal occasions.</p>
  <p class="price">$135</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Boy High Neck Suit">
    <input type="hidden" name="price" value="135">
    
    <label for="size12">Size:</label>
    <select id="size12" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color12">Color:</label>
    <select id="color12" name="color">
      <option value="Black">Black</option>
      <option value="Grey">Grey</option>
      <option value="Navy">Navy</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 13 -->
<div class="product-card">
  <img src="../../Image/image148.jpeg" alt="Kid Girl Formal Coat Suit">
  <h3>Kid Girl Formal Coat Suit</h3>
  <p class="description">Sophisticated coat suit for girls, designed for elegance.</p>
  <p class="price">$175</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Formal Coat Suit">
    <input type="hidden" name="price" value="175">
    
    <label for="size13">Size:</label>
    <select id="size13" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color13">Color:</label>
    <select id="color13" name="color">
      <option value="Red">Red</option>
      <option value="Black">Black</option>
      <option value="Pink">Pink</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 14 -->
<div class="product-card">
  <img src="../../Image/image146.jpeg" alt="Kid Girl Button V-Neck Style Formal Suit">
  <h3>Kid Girl Button V-Neck Style Formal Suit</h3>
  <p class="description">Stylish V-neck formal suit for girls with button details.</p>
  <p class="price">$165</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Button V-Neck Style Formal Suit">
    <input type="hidden" name="price" value="165">
    
    <label for="size14">Size:</label>
    <select id="size14" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color14">Color:</label>
    <select id="color14" name="color">
      <option value="Grey">Grey</option>
      <option value="Pink">Pink</option>
      <option value="Black">Black</option>
    </select>

    <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
  </form>
</div>

<!-- Product 15 -->
<div class="product-card">
  <img src="../../Image/image147.jpeg" alt="Kid Girl Striped Formal Coat with Trouser">
  <h3>Kid Girl Striped Formal Coat with Trouser</h3>
  <p class="description">Chic striped formal coat and trouser set for girls.</p>
  <p class="price">$170</p>

  <form method="post" action="cart.php">
    <input type="hidden" name="product_name" value="Kid Girl Striped Formal Coat with Trouser">
    <input type="hidden" name="price" value="170">
    
    <label for="size15">Size:</label>
    <select id="size15" name="size">
      <option value="S">Small</option>
      <option value="M">Medium</option>
      <option value="L">Large</option>
    </select>

    <label for="color15">Color:</label>
    <select id="color15" name="color">
      <option value="Black">Black</option>
      <option value="White">White</option>
      <option value="Grey">Grey</option>
    </select>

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
