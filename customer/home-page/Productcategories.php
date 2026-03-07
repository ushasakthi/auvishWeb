<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Product Categories | Auvish Closet</title>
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

    .navbar a:hover,
    .navbar a.active {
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

    main {
      padding: 1rem 5vw 1.6rem;
    }

    .heading {
      font-family: "Prata", serif;
      font-size: clamp(1.35rem, 2.5vw, 2rem);
      margin-bottom: 0.9rem;
    }

    .heading span {
      color: var(--brand);
    }

    .filter-section {
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1rem;
      margin-bottom: 1.1rem;
    }

    .filter-form {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 0.8rem;
      align-items: end;
    }

    .filter-actions {
      grid-column: 1 / -1;
      display: flex;
      justify-content: flex-end;
      align-items: center;
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .field label {
      font-size: 0.8rem;
      font-weight: 800;
      color: #453933;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .field select,
    .field input {
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.7rem;
      background: #fff;
      outline: none;
      font-size: 0.9rem;
    }

    .field input:focus,
    .field select:focus {
      border-color: #cc8e7f;
    }

    .price-range {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.5rem;
    }

    .btn {
      border: 1px solid transparent;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      font-weight: 700;
      padding: 0.7rem 0.9rem;
      cursor: pointer;
      transition: 0.2s ease;
      display: inline-flex;
      justify-content: center;
      align-items: center;
    }

    .btn:hover {
      transform: translateY(-2px);
      filter: brightness(1.05);
    }

    .categories {
      margin-top: 0.6rem;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 1rem;
    }

    .category-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
      transition: 0.28s ease;
      display: flex;
      flex-direction: column;
    }

    .category-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow);
    }

    .category-card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      display: block;
    }

    .card-content {
      padding: 0.9rem;
      display: flex;
      flex-direction: column;
      gap: 0.55rem;
      height: 100%;
    }

    .category-card h3 {
      font-size: 1.03rem;
      font-family: "Prata", serif;
    }

    .category-card p {
      color: #4b4039;
      font-size: 0.93rem;
      flex: 1;
    }

    .footer {
      margin-top: 1rem;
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

    @media (max-width: 1120px) {
      .header {
        flex-wrap: wrap;
      }
    }

    @media (max-width: 720px) {
      .search-bar,
      .auth-links {
        width: 100%;
      }

      .search-bar input {
        width: 100%;
      }

      .auth-links a {
        flex: 1;
        text-align: center;
      }

      .navbar {
        width: 100%;
        justify-content: flex-start;
      }

      .filter-actions {
        justify-content: stretch;
      }

      .filter-actions .btn {
        width: 100%;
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
      <a href="Productcategories.php" class="active">Product Categories</a>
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

  <main>
    <section class="filter-section">
      <h2 class="heading">Filter <span>Products</span></h2>
      <form class="filter-form">
        <div class="field">
          <label for="gender">Gender</label>
          <select id="gender" name="gender">
            <option value="all">All</option>
            <option value="male">Men</option>
            <option value="female">Women</option>
          </select>
        </div>

        <div class="field">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="all">All Categories</option>
            <option value="casualwear">Casualwear</option>
            <option value="formalwear">Formalwear</option>
            <option value="accessories">Accessories</option>
          </select>
        </div>

        <div class="field">
          <label for="size">Size</label>
          <select id="size" name="size">
            <option value="all">All Sizes</option>
            <option value="s">Small</option>
            <option value="m">Medium</option>
            <option value="l">Large</option>
            <option value="normal">Normal Size</option>
          </select>
        </div>

        <div class="field">
          <label for="price-min">Price Range</label>
          <div class="price-range">
            <input type="number" id="price-min" placeholder="Min">
            <input type="number" id="price-max" placeholder="Max">
          </div>
        </div>

        <div class="filter-actions">
          <button type="submit" class="btn">Apply Filters</button>
        </div>
      </form>
    </section>

    <section class="categories">
      <h2 class="heading">Product <span>Categories</span></h2>
      <div class="category-grid">
        <div class="category-card" data-gender="all" data-category="casualwear" data-size="all" data-price="36.89">
          <img src="../../Image/image45.jpeg" alt="Casualwear">
          <div class="card-content">
            <h3>Casualwear</h3>
            <p>Trendy casual outfits for daily wear.</p>
            <a href="category-casualwear.php" class="btn">Explore</a>
          </div>
        </div>

        <div class="category-card" data-gender="male" data-category="formalwear" data-size="m" data-price="30.69">
          <img src="../../Image/image46.jpeg" alt="Formalwear">
          <div class="card-content">
            <h3>Formalwear</h3>
            <p>Elegant attire for special occasions.</p>
            <a href="category-formalwear.php" class="btn">Explore</a>
          </div>
        </div>

        <div class="category-card" data-gender="all" data-category="accessories" data-size="all" data-price="9.89">
          <img src="../../Image/image11.png" alt="Accessories">
          <div class="card-content">
            <h3>Accessories</h3>
            <p>Complete your look with stylish accessories.</p>
            <a href="category-accessories.php" class="btn">Explore</a>
          </div>
        </div>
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

  <script>
    document.querySelector('.filter-form').addEventListener('submit', function (e) {
      e.preventDefault();

      const gender = document.getElementById('gender').value;
      const category = document.getElementById('category').value;
      const size = document.getElementById('size').value;
      const minPriceRaw = document.getElementById('price-min').value;
      const maxPriceRaw = document.getElementById('price-max').value;
      const minPrice = minPriceRaw === '' ? null : Number(minPriceRaw);
      const maxPrice = maxPriceRaw === '' ? null : Number(maxPriceRaw);

      const categoryCards = document.querySelectorAll('.category-card');

      categoryCards.forEach(card => {
        const cardGender = card.getAttribute('data-gender');
        const cardCategory = card.getAttribute('data-category');
        const cardSize = card.getAttribute('data-size');
        const cardPrice = Number(card.getAttribute('data-price'));

        const genderMatch = (gender === 'all' || cardGender === 'all' || gender === cardGender);
        const categoryMatch = (category === 'all' || category === cardCategory);
        const sizeMatch = (size === 'all' || cardSize === 'all' || size === cardSize);
        const minPriceMatch = (minPrice === null || cardPrice >= minPrice);
        const maxPriceMatch = (maxPrice === null || cardPrice <= maxPrice);

        if (genderMatch && categoryMatch && sizeMatch && minPriceMatch && maxPriceMatch) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    });
  </script>
</body>
</html>
