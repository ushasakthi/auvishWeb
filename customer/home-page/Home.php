<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    :root {
      --bg: #f8f4ef;
      --ink: #1e1a17;
      --brand: #9f3d2a;
      --brand-soft: #f3ddd4;
      --card: #ffffff;
      --muted: #6b625b;
      --line: #e8ddd4;
      --shadow: 0 18px 40px rgba(30, 26, 23, 0.08);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Manrope", sans-serif;
      background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%);
      color: var(--ink);
      line-height: 1.5;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    .header {
      position: sticky;
      top: 0;
      z-index: 20;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding: 1rem 5vw;
      background: rgba(248, 244, 239, 0.94);
      backdrop-filter: blur(10px);
      border-bottom: 1px solid var(--line);
    }

    .logo {
      font-family: "Prata", serif;
      font-size: 1.7rem;
      color: var(--brand);
      letter-spacing: 0.03em;
    }

    .navbar {
      display: flex;
      flex-wrap: wrap;
      gap: 0.65rem;
      justify-content: center;
    }

    .navbar a {
      padding: 0.45rem 0.9rem;
      border-radius: 999px;
      font-weight: 600;
      font-size: 0.92rem;
      transition: 0.25s;
    }

    .navbar a:hover {
      background: var(--brand-soft);
      color: var(--brand);
    }

    .search-bar input {
      border: 1px solid var(--line);
      border-radius: 999px;
      padding: 0.6rem 0.95rem;
      width: 210px;
      outline: none;
      font-size: 0.9rem;
      background: #fff;
    }

    .auth-links {
      display: flex;
      gap: 0.6rem;
    }

    .auth-links a {
      padding: 0.55rem 0.85rem;
      border-radius: 10px;
      font-weight: 700;
      font-size: 0.85rem;
      border: 1px solid var(--line);
      transition: 0.25s;
      background: #fff;
    }

    .auth-links a:hover {
      border-color: var(--brand);
      color: var(--brand);
    }

    .hero {
      display: grid;
      grid-template-columns: 1.15fr 1fr;
      gap: 1.4rem;
      padding: 2rem 5vw 1rem;
      align-items: stretch;
    }

    .hero-copy {
      background: linear-gradient(145deg, #231d18 0%, #6d2c1f 100%);
      color: #fff;
      border-radius: 22px;
      padding: 2.2rem;
      box-shadow: var(--shadow);
    }

    .hero-copy p.kicker {
      text-transform: uppercase;
      letter-spacing: 0.2em;
      font-size: 0.75rem;
      opacity: 0.8;
      margin-bottom: 0.9rem;
    }

    .hero-copy h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.9rem, 4vw, 3rem);
      line-height: 1.2;
      margin-bottom: 1rem;
    }

    .hero-copy p {
      max-width: 560px;
      color: #f7ece6;
      margin-bottom: 1.5rem;
    }

    .hero-actions {
      display: flex;
      gap: 0.8rem;
      flex-wrap: wrap;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 10px;
      padding: 0.72rem 1.1rem;
      font-weight: 700;
      transition: 0.25s;
      border: 1px solid transparent;
    }

    .btn.primary {
      background: #fff;
      color: #2f1f18;
    }

    .btn.secondary {
      border-color: rgba(255, 255, 255, 0.65);
      color: #fff;
    }

    .btn:hover {
      transform: translateY(-2px);
    }

    .hero-media {
      position: relative;
      border-radius: 22px;
      overflow: hidden;
      min-height: 380px;
      box-shadow: var(--shadow);
      background: #1f1c1a;
    }

    .slide {
      display: none;
      height: 100%;
      width: 100%;
      animation: fade 0.8s ease;
    }

    .slide img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    @keyframes fade {
      from { opacity: 0.3; }
      to { opacity: 1; }
    }

    .hero-tag {
      position: absolute;
      right: 1rem;
      bottom: 1rem;
      background: rgba(255, 255, 255, 0.9);
      color: #2d231d;
      padding: 0.55rem 0.75rem;
      border-radius: 10px;
      font-size: 0.82rem;
      font-weight: 700;
    }

    section {
      padding: 1.35rem 5vw;
    }

    .heading {
      font-family: "Prata", serif;
      font-size: clamp(1.4rem, 2.5vw, 2.05rem);
      margin-bottom: 1.1rem;
    }

    .heading span {
      color: var(--brand);
    }

    .box-container, .product-grid, .arrivals-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 1rem;
    }

    .box, .product-card, .arrival-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
      transition: 0.28s ease;
    }

    .box:hover, .product-card:hover, .arrival-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow);
    }

    .image {
      position: relative;
      height: 220px;
      overflow: hidden;
    }

    .box img, .product-card img, .arrival-card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      display: block;
    }

    .discount {
      position: absolute;
      top: 0.75rem;
      left: 0.75rem;
      background: var(--brand);
      color: #fff;
      font-size: 0.8rem;
      border-radius: 999px;
      padding: 0.3rem 0.6rem;
      z-index: 2;
    }

    .icons {
      position: absolute;
      bottom: 0.7rem;
      right: 0.7rem;
      display: flex;
      gap: 0.45rem;
    }

    .icons a {
      background: rgba(255, 255, 255, 0.92);
      color: #31261f;
      border-radius: 9px;
      padding: 0.45rem;
      font-size: 0.85rem;
    }

    .cart-btn {
      font-size: 0.76rem;
      font-weight: 700;
      padding: 0.5rem 0.65rem;
    }

    .content, .product-card h3, .arrival-card h3, .product-card p, .arrival-card p {
      padding-left: 0.85rem;
      padding-right: 0.85rem;
    }

    .content {
      padding-top: 0.9rem;
      padding-bottom: 1rem;
    }

    .content h3, .product-card h3, .arrival-card h3 {
      font-size: 0.95rem;
      margin-top: 0.75rem;
      margin-bottom: 0.4rem;
    }

    .price {
      font-weight: 800;
      color: #2e221c;
    }

    .price span {
      color: var(--muted);
      text-decoration: line-through;
      margin-left: 0.35rem;
      font-weight: 600;
      font-size: 0.88rem;
    }

    .product-card p, .arrival-card p {
      font-weight: 700;
      color: var(--brand);
      margin-bottom: 1rem;
    }

    .pagination-buttons {
      display: flex;
      justify-content: center;
      gap: 0.7rem;
      margin-top: 1rem;
    }

    .pagination-buttons button {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.6rem 1.1rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.2s;
    }

    .pagination-buttons button:hover {
      border-color: var(--brand);
      color: var(--brand);
    }

    .footer {
      margin-top: 1.5rem;
      background: #171311;
      color: #f5ece6;
    }

    .footer-container {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 1.2rem;
      padding: 2rem 5vw 1.2rem;
    }

    .footer h3 {
      font-family: "Prata", serif;
      font-size: 1.05rem;
      margin-bottom: 0.7rem;
    }

    .footer ul {
      list-style: none;
    }

    .footer li {
      margin-bottom: 0.5rem;
      color: #cabcb1;
    }

    .social-icons {
      display: flex;
      gap: 0.7rem;
    }

    .social-icons a {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      border: 1px solid rgba(255, 255, 255, 0.22);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .footer-bottom {
      border-top: 1px solid rgba(255, 255, 255, 0.12);
      text-align: center;
      padding: 1rem 5vw 1.25rem;
      color: #bcae9f;
      font-size: 0.9rem;
    }

    @media (max-width: 1080px) {
      .header {
        flex-wrap: wrap;
      }

      .hero {
        grid-template-columns: 1fr;
      }

      .hero-media {
        min-height: 300px;
      }
    }

    @media (max-width: 720px) {
      .search-bar {
        width: 100%;
      }

      .search-bar input {
        width: 100%;
      }

      .navbar {
        width: 100%;
        justify-content: flex-start;
      }

      .auth-links {
        width: 100%;
      }

      .auth-links a {
        flex: 1;
        text-align: center;
      }

      .hero-copy {
        padding: 1.5rem;
      }
    }
  </style>
</head>
<body>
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
      <input type="text" placeholder="Search for products...">
    </div>
    <div class="auth-links">
      <a href="../auth/login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
      <a href="../auth/Registration.php"><i class="fas fa-user-plus"></i> Register</a>
    </div>
  </header>

  <section class="hero">
    <div class="hero-copy">
      <p class="kicker">New Season 2026</p>
      <h1>Elevate everyday style with Auvish Closet.</h1>
      <p>Explore sharp formalwear, easy casual sets, and statement accessories curated for modern wardrobes. Fresh arrivals land weekly across men, women, and kids collections.</p>
      <div class="hero-actions">
        <a href="Productcategories.php" class="btn primary">Shop Collections</a>
        <a href="About.php" class="btn secondary">Our Story</a>
      </div>
    </div>

    <div class="hero-media">
      <div class="slide fade"><img src="../../Image/image3.jpg" alt="Fashion look"></div>
      <div class="slide fade"><img src="../../Image/image12.jpg" alt="Style showcase"></div>
      <div class="slide fade"><img src="../../Image/image13.jpg" alt="Elegant set"></div>
      <div class="slide fade"><img src="../../Image/image2.jpg" alt="Season fit"></div>
      <span class="hero-tag">Exclusive Drops</span>
    </div>
  </section>

  <section class="products" id="products">
    <h1 class="heading">Latest <span>Promotions</span></h1>
    <div class="box-container">
      <div class="box">
        <span class="discount">-10%</span>
        <div class="image">
          <img src="../../Image/image16.jpg" alt="Derby Casual Top">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Derby Casual Top</h3>
          <div class="price">$36.89 <span>$40.99</span></div>
        </div>
      </div>

      <div class="box">
        <span class="discount">-5%</span>
        <div class="image">
          <img src="../../Image/image18.jpeg" alt="Mango Men Casual Wear">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Mango Men Casual Wear</h3>
          <div class="price">$20.89 <span>$21.99</span></div>
        </div>
      </div>

      <div class="box">
        <span class="discount">-7%</span>
        <div class="image">
          <img src="../../Image/image17.jpg" alt="Cairo Formal Wear">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Cairo Formal Wear</h3>
          <div class="price">$30.69 <span>$33.00</span></div>
        </div>
      </div>

      <div class="box">
        <span class="discount">-10%</span>
        <div class="image">
          <img src="../../Image/image19.jpeg" alt="Mens Formal Suit">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Mens Formal Suit</h3>
          <div class="price">$23.39 <span>$25.99</span></div>
        </div>
      </div>

      <div class="box">
        <span class="discount">-5%</span>
        <div class="image">
          <img src="../../Image/image22.jpg" alt="Fashion Accessories">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Fashion Accessories</h3>
          <div class="price">$9.89 <span>$10.99</span></div>
        </div>
      </div>

      <div class="box">
        <span class="discount">-9%</span>
        <div class="image">
          <img src="../../Image/image21.jpg" alt="Leather Purse">
          <div class="icons">
            <a href="#" class="fas fa-heart"></a>
            <a href="#" class="cart-btn">add to cart</a>
          </div>
        </div>
        <div class="content">
          <h3>Leather Purse</h3>
          <div class="price">$14.55 <span>$15.99</span></div>
        </div>
      </div>
    </div>
  </section>

  <section class="trending-products">
    <h1 class="heading">Latest <span>Products</span></h1>
    <div class="product-grid">
      <div class="product-card"><img src="../../Image/image25.jpg" alt="Womens Cairo Wear"><h3>Womens Cairo Wear</h3><p>$25.99</p></div>
      <div class="product-card"><img src="../../Image/image29.jpeg" alt="KutKid T-Shirt"><h3>KutKid T-Shirt</h3><p>$17.50</p></div>
      <div class="product-card"><img src="../../Image/image30.jpeg" alt="Mens Button Down Casual Shirt"><h3>Mens Button Down Casual Shirt</h3><p>$23.00</p></div>
      <div class="product-card"><img src="../../Image/image27.jpg" alt="Womens Casual Leggings"><h3>Womens Casual Leggings</h3><p>$10.99</p></div>
      <div class="product-card"><img src="../../Image/image32.jpeg" alt="Couple Sunglass"><h3>Couple Sunglass</h3><p>$10.99</p></div>
      <div class="product-card"><img src="../../Image/image26.jpg" alt="Mens Formal Shirt"><h3>Mens Formal Shirt</h3><p>$28.99</p></div>
      <div class="product-card"><img src="../../Image/image5.jpeg" alt="Women Formal Suit"><h3>Women Formal Suit</h3><p>$27.99</p></div>
      <div class="product-card"><img src="../../Image/image31.jpg" alt="Trendy HandBag"><h3>Trendy HandBag</h3><p>$18.99</p></div>
      <div class="product-card"><img src="../../Image/image33.jpeg" alt="Boys Nehru Suit"><h3>Boys Nehru Suit</h3><p>$21.99</p></div>
    </div>

    <div class="pagination-buttons">
      <button id="prevBtn" onclick="changeProduct(-1)">Previous</button>
      <button id="nextBtn" onclick="changeProduct(1)">Next</button>
    </div>
  </section>

  <section class="latest-arrivals">
    <h1 class="heading">New <span>Arrivals</span></h1>
    <div class="arrivals-grid">
      <div class="arrival-card"><img src="../../Image/image35.jpg" alt="Womens Buff Skirt with Coat"><h3>Womens Buff Skirt with Coat</h3><p>$31.99</p></div>
      <div class="arrival-card"><img src="../../Image/image7.jpeg" alt="Boys Gabana Formal Suit"><h3>Boys Gabana Formal Suit</h3><p>$19.99</p></div>
      <div class="arrival-card"><img src="../../Image/image40.jpeg" alt="Silk Scarves"><h3>Silk Scarves</h3><p>$8.50</p></div>
      <div class="arrival-card"><img src="../../Image/image38.jpeg" alt="Mens Formal High Neck Suit"><h3>Mens Formal High Neck Suit</h3><p>$32.99</p></div>
      <div class="arrival-card"><img src="../../Image/image39.jpeg" alt="Womens Trendy Suit"><h3>Womens Trendy Suit</h3><p>$25.99</p></div>
      <div class="arrival-card"><img src="../../Image/image41.jpg" alt="Leather HandBag"><h3>Leather HandBag</h3><p>$12.00</p></div>
      <div class="arrival-card"><img src="../../Image/image36.jpeg" alt="Girls Raffle Trim Casual Wear"><h3>Girls Raffle Trim Casual Wear</h3><p>$18.99</p></div>
      <div class="arrival-card"><img src="../../Image/image43.jpg" alt="Trendy Womens Watch"><h3>Trendy Womens Watch</h3><p>$11.99</p></div>
      <div class="arrival-card"><img src="../../Image/image42.jpeg" alt="Mens Casual Strips T-Shirt"><h3>Mens Casual Strips T-Shirt</h3><p>$16.99</p></div>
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

  <script>
    let slideIndex = 0;
    const slides = document.querySelectorAll('.slide');

    function showSlides() {
      slides.forEach((slide) => {
        slide.style.display = 'none';
      });

      slideIndex++;
      if (slideIndex > slides.length) {
        slideIndex = 1;
      }

      if (slides.length > 0) {
        slides[slideIndex - 1].style.display = 'block';
      }

      setTimeout(showSlides, 3200);
    }

    showSlides();

    let currentProductIndex = 0;
    const products = document.querySelectorAll('.product-card');
    const totalProducts = products.length;
    const productsPerPage = 3;

    function showProducts() {
      products.forEach((product, index) => {
        if (index >= currentProductIndex && index < currentProductIndex + productsPerPage) {
          product.style.display = 'block';
        } else {
          product.style.display = 'none';
        }
      });
    }

    function changeProduct(direction) {
      currentProductIndex += direction * productsPerPage;

      if (currentProductIndex < 0) {
        currentProductIndex = Math.max(totalProducts - productsPerPage, 0);
      } else if (currentProductIndex >= totalProducts) {
        currentProductIndex = 0;
      }

      showProducts();
    }

    showProducts();
  </script>
</body>
</html>
