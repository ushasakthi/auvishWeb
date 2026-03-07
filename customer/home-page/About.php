<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About | Auvish Closet</title>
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

    section {
      padding: 1.4rem 5vw;
    }

    .heading {
      font-family: "Prata", serif;
      font-size: clamp(1.4rem, 2.5vw, 2.05rem);
      margin-bottom: 1rem;
    }

    .heading span {
      color: var(--brand);
    }

    .about-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
      gap: 1rem;
    }

    .video-card {
      border-radius: 16px;
      overflow: hidden;
      background: var(--card);
      border: 1px solid var(--line);
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
    }

    .video-card video {
      width: 100%;
      height: 240px;
      object-fit: cover;
      display: block;
      background: #000;
    }

    .video-card p {
      padding: 0.8rem;
      font-weight: 700;
      color: #3a3029;
      font-size: 0.9rem;
    }

    .reviews-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1rem;
    }

    .review {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 1rem;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
    }

    .review h3 {
      font-size: 1rem;
      margin-bottom: 0.15rem;
    }

    .review .date {
      color: var(--muted);
      font-size: 0.84rem;
      margin-bottom: 0.5rem;
    }

    .review p {
      color: #3f342d;
      margin-bottom: 0.65rem;
      font-size: 0.94rem;
    }

    .stars {
      color: #d68a00;
      letter-spacing: 0.1em;
      font-size: 0.9rem;
      font-weight: 700;
    }

    .ceo {
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 1rem;
      align-items: center;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 18px;
      padding: 1rem;
      box-shadow: var(--shadow);
    }

    .ceo img {
      width: 100%;
      border-radius: 14px;
      object-fit: cover;
      height: 250px;
    }

    .ceo h3 {
      font-family: "Prata", serif;
      font-size: 1.35rem;
      margin-bottom: 0.3rem;
    }

    .ceo p.role {
      color: var(--brand);
      font-weight: 700;
      margin-bottom: 0.6rem;
    }

    .ceo p {
      color: #463a33;
    }

    .footer {
      margin-top: 1.6rem;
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

    @media (max-width: 980px) {
      .header {
        flex-wrap: wrap;
      }

      .ceo {
        grid-template-columns: 1fr;
      }

      .ceo img {
        height: 320px;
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
    }
  </style>
</head>
<body>
  <header class="header">
    <div class="logo">Auvish Closet</div>
    <nav class="navbar">
      <a href="Home.php">Home</a>
      <a href="About.php" class="active">About</a>
      <a href="Productcategories.php">Product Categories</a>
      <a href="cart.php">Shopping Cart</a>
      <a href="inquiry.php">Support/Inquiry</a>
    </nav>
    <div class="search-bar">
      <input type="text" placeholder="Search for products...">
    </div>
  </header>

  <section>
    <h1 class="heading"><span>Our</span> Fashion Story</h1>
    <div class="about-grid">
      <article class="video-card">
        <video src="../../Image/video3.mp4" loop autoplay muted></video>
        <p>Curated looks for modern wardrobes.</p>
      </article>
      <article class="video-card">
        <video src="../../Image/video4.mp4" loop autoplay muted></video>
        <p>From smart casual to statement formalwear.</p>
      </article>
      <article class="video-card">
        <video src="../../Image/video5.mp4" loop autoplay muted></video>
        <p>Accessories and layers that complete every fit.</p>
      </article>
      <article class="video-card">
        <video src="../../Image/video6.mp4" loop autoplay muted></video>
        <p>Comfort, quality, and style in every detail.</p>
      </article>
    </div>
  </section>

  <section>
    <h1 class="heading">Customer <span>Reviews</span></h1>
    <div class="reviews-grid">
      <article class="review">
        <h3>John Doe</h3>
        <div class="date">September 21, 2024</div>
        <p>This is an amazing product. It exceeded my expectations and I will definitely recommend it to others.</p>
        <div class="stars">?????</div>
      </article>
      <article class="review">
        <h3>Jane Smith</h3>
        <div class="date">October 10, 2024</div>
        <p>Good quality, but I wish it was a bit cheaper. Overall, a solid purchase.</p>
        <div class="stars">?????</div>
      </article>
      <article class="review">
        <h3>Alex Thompson</h3>
        <div class="date">November 1, 2024</div>
        <p>I purchased a formal blazer from Auvish Closet and the fit was perfect. The fabric feels premium and I got many compliments.</p>
        <div class="stars">?????</div>
      </article>
      <article class="review">
        <h3>Emily Carter</h3>
        <div class="date">November 17, 2024</div>
        <p>The casual wear collection is trendy and super comfortable. I will be shopping here again for sure.</p>
        <div class="stars">?????</div>
      </article>
      <article class="review">
        <h3>Michael Lee</h3>
        <div class="date">November 28, 2024</div>
        <p>I got a leather wallet from the accessories section. It is sleek, durable, and stylish.</p>
        <div class="stars">?????</div>
      </article>
      <article class="review">
        <h3>Sarah Williams</h3>
        <div class="date">December 4, 2024</div>
        <p>The women's casual tops are great, but I found the sizing a bit smaller than expected. Fast delivery and excellent quality.</p>
        <div class="stars">?????</div>
      </article>
    </div>
  </section>

  <section>
    <h1 class="heading">Founder <span>Spotlight</span></h1>
    <div class="ceo">
      <img src="../../Image/image44.jpeg" alt="John Finlo">
      <div>
        <h3>John Finlo</h3>
        <p class="role">CEO & Founder</p>
        <p>With a passion for fashion and an eye for detail, John Finlo founded Auvish Closet to offer high-quality, stylish clothing for men and women. His vision blends elegance and comfort so customers can express their individuality with confidence.</p>
      </div>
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
