<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$customer_active_page = 'home';
$show_customer_auth_links = true;

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb');
if ($conn->connect_error) {
  die('Connection failed: ' . $conn->connect_error);
}

require_once __DIR__ . '/../account/wishlist_helpers.php';
require_once __DIR__ . '/../products/promotion_pricing.php';

function fetch_home_products(mysqli $conn, string $condition, string $orderBy, int $limit = 9): array
{
  $products = [];
  $sql = "SELECT id, product_name, base_price, image_url, is_new, is_popular
          FROM products
          WHERE is_active = 1 AND {$condition}
          ORDER BY {$orderBy}
          LIMIT ?";

  $stmt = $conn->prepare($sql);
  if (!$stmt) {
    return $products;
  }

  $stmt->bind_param('i', $limit);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result) {
    while ($row = $result->fetch_assoc()) {
      $products[] = $row;
    }
  }

  $stmt->close();

  return $products;
}

function home_product_image(?string $imageUrl): string
{
  if (!empty($imageUrl)) {
    return '../../admin/uploads/' . $imageUrl;
  }

  return '../../Image/image1.jpg';
}

function home_product_price(float $amount): string
{
  return 'LKR ' . number_format(max(0, $amount), 2);
}

$is_customer_logged_in = customer_is_logged_in();
$customer_id = (int) ($_SESSION['customer_id'] ?? 0);
$current_request_uri = $_SERVER['REQUEST_URI'] ?? '/customer/home-page/Home.php';
$wishlist_flash = consume_wishlist_flash();
$wishlist_ids = $is_customer_logged_in ? fetch_customer_wishlist_ids($conn, $customer_id) : array();
$wishlist_login_url = '../auth/login.php?redirect=' . rawurlencode($current_request_uri);

$latest_promotions = customer_fetch_latest_promotions($conn, 6);
$popular_products = fetch_home_products($conn, 'is_popular = 1', 'id DESC', 9);
$new_arrival_products = fetch_home_products($conn, 'is_new = 1', 'id DESC', 9);
?>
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

    .flash {
      margin: 0 5vw 1rem;
      padding: 0.9rem 1rem;
      border-radius: 14px;
      font-weight: 700;
      border: 1px solid transparent;
    }

    .wishlist-success {
      background: #eaf6ef;
      color: #24613d;
      border-color: rgba(36, 97, 61, 0.18);
    }

    .wishlist-error {
      background: #fdf0ee;
      color: #9d3b2c;
      border-color: rgba(157, 59, 44, 0.18);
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
      grid-template-columns: repeat(4, minmax(0, 1fr));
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

    .card-actions {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
      gap: 0.6rem;
      margin-top: 0.8rem;
    }

    .card-actions form {
      margin: 0;
      width: 100%;
    }

    .card-actions a {
      width: 100%;
    }

    .action-btn {
      width: 100%;
      min-height: 46px;
      line-height: 1.2;
      white-space: normal;
      text-align: center;
      text-wrap: balance;
    }

    .action-btn i {
      flex-shrink: 0;
    }

    .action-btn-label {
      display: inline-block;
    }

    .mini-cart-btn {
      border: 1px solid var(--line);
      background: #fff;
      color: var(--ink);
      border-radius: 999px;
      padding: 0.42rem 0.7rem;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.2s ease;
      width: 100%;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .mini-cart-btn:hover {
      border-color: var(--brand);
      color: var(--brand);
    }

    .mini-cart-btn:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }

    .wishlist-btn,
    .wishlist-link {
      border: 1px solid rgba(159, 61, 42, 0.18);
      background: #fff7f3;
      color: #7c2d1f;
      border-radius: 999px;
      padding: 0.5rem 0.8rem;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      transition: 0.2s ease;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
      width: 100%;
      font-family: inherit;
    }

    .wishlist-btn.active {
      background: var(--brand);
      border-color: var(--brand);
      color: #fff;
    }

    .wishlist-btn:hover,
    .wishlist-link:hover {
      transform: translateY(-1px);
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

    .empty-state {
      padding: 1rem;
      border: 1px dashed var(--line);
      border-radius: 16px;
      background: rgba(255, 255, 255, 0.65);
      color: var(--muted);
      text-align: center;
      font-weight: 600;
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

      .box-container, .product-grid, .arrivals-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }

      .card-actions {
        grid-template-columns: 1fr;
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

      .box-container, .product-grid, .arrivals-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 520px) {
      .box-container, .product-grid, .arrivals-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <?php if ($wishlist_flash['message'] !== ''): ?>
    <div class="flash <?php echo htmlspecialchars($wishlist_flash['class']); ?>">
      <?php echo htmlspecialchars($wishlist_flash['message']); ?>
    </div>
  <?php endif; ?>

  <section class="hero">
    <div class="hero-copy">
      <p class="kicker">New Season 2026</p>
      <h1>Elevate everyday style with Auvish Closet.</h1>
      <p>Explore sharp formalwear, easy casual sets, and statement accessories curated for modern wardrobes. Fresh arrivals land weekly across men, women, and kids collections.</p>
      <div class="hero-actions">
        <a href="../products/Productcategories.php" class="btn primary">Shop Collections</a>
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
      <?php if ($latest_promotions): ?>
        <?php foreach ($latest_promotions as $promotion): ?>
          <?php
            $previewProduct = $promotion['preview_product'] ?? null;
            $promotionLabel = $promotion['promotion_type'] === 'PERCENTAGE'
              ? rtrim(rtrim(number_format((float) $promotion['discount_value'], 2, '.', ''), '0'), '.') . '% OFF'
              : 'LKR ' . number_format((float) $promotion['discount_value'], 2) . ' OFF';
            $promoCode = trim((string) ($promotion['promo_code'] ?? ''));
          ?>
          <div class="box">
            <span class="discount"><?php echo htmlspecialchars($promotionLabel); ?></span>
            <div class="image">
              <img src="<?php echo htmlspecialchars(home_product_image($previewProduct['image_url'] ?? null)); ?>" alt="<?php echo htmlspecialchars($promotion['title']); ?>">
            </div>
            <div class="content">
              <h3><?php echo htmlspecialchars($promotion['title']); ?></h3>
              <div class="price"><?php echo htmlspecialchars($promoCode !== '' ? $promoCode : 'No code required'); ?></div>
              <p style="padding-left:0; padding-right:0; margin-bottom:0; color:var(--muted); font-weight:600;">
                <?php echo htmlspecialchars($previewProduct['product_name'] ?? ((int) ($promotion['assigned_count'] ?? 0) . ' assigned products')); ?>
              </p>
              <div class="card-actions">
                <a href="../products/promotion-products.php?promotion_id=<?php echo (int) $promotion['id']; ?>" class="mini-cart-btn" style="display:inline-flex; align-items:center; justify-content:center; text-decoration:none;">Browse Products</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">No promotion products are available right now.</div>
      <?php endif; ?>
    </div>
  </section>

  <section class="trending-products">
    <h1 class="heading">Popular <span>Products</span></h1>
    <div class="product-grid">
      <?php if ($popular_products): ?>
        <?php foreach ($popular_products as $product): ?>
          <?php
            $finalPrice = (float) $product['base_price'];
            $isWishlisted = !empty($wishlist_ids[(int) $product['id']]);
          ?>
          <div class="product-card">
            <img src="<?php echo htmlspecialchars(home_product_image($product['image_url'] ?? null)); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
            <p><?php echo htmlspecialchars(home_product_price($finalPrice)); ?></p>
            <div class="content">
              <div class="card-actions">
                <form method="post" action="../checkout/cart.php">
                  <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                  <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                  <input type="hidden" name="price" value="<?php echo htmlspecialchars((string) $finalPrice); ?>">
                  <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                  <button type="submit" name="add_to_cart" class="mini-cart-btn action-btn">
                    <span class="action-btn-label">Add to cart</span>
                  </button>
                </form>
                <?php if ($is_customer_logged_in): ?>
                  <form method="post" action="../account/wishlist_action.php">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                    <input type="hidden" name="wishlist_action" value="<?php echo $isWishlisted ? 'remove' : 'add'; ?>">
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                    <button type="submit" class="wishlist-btn action-btn<?php echo $isWishlisted ? ' active' : ''; ?>">
                      <i class="fas fa-heart"></i>
                      <span class="action-btn-label"><?php echo $isWishlisted ? 'Remove Wishlist' : 'Add to Wishlist'; ?></span>
                    </button>
                  </form>
                <?php else: ?>
                  <a href="<?php echo htmlspecialchars($wishlist_login_url); ?>" class="wishlist-link action-btn">
                    <i class="fas fa-heart"></i>
                    <span class="action-btn-label">Login for Wishlist</span>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">No popular products have been selected yet.</div>
      <?php endif; ?>
    </div>

    <?php if (count($popular_products) > 3): ?>
      <div class="pagination-buttons">
        <button id="prevBtn" onclick="changeProduct(-1)">Previous</button>
        <button id="nextBtn" onclick="changeProduct(1)">Next</button>
      </div>
    <?php endif; ?>
  </section>

  <section class="latest-arrivals">
    <h1 class="heading">New <span>Arrivals</span></h1>
    <div class="arrivals-grid">
      <?php if ($new_arrival_products): ?>
        <?php foreach ($new_arrival_products as $product): ?>
          <?php
            $finalPrice = (float) $product['base_price'];
            $isWishlisted = !empty($wishlist_ids[(int) $product['id']]);
          ?>
          <div class="arrival-card">
            <img src="<?php echo htmlspecialchars(home_product_image($product['image_url'] ?? null)); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
            <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
            <p><?php echo htmlspecialchars(home_product_price($finalPrice)); ?></p>
            <div class="content">
              <div class="card-actions">
                <form method="post" action="../checkout/cart.php">
                  <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                  <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                  <input type="hidden" name="price" value="<?php echo htmlspecialchars((string) $finalPrice); ?>">
                  <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                  <button type="submit" name="add_to_cart" class="mini-cart-btn action-btn">
                    <span class="action-btn-label">Add to cart</span>
                  </button>
                </form>
                <?php if ($is_customer_logged_in): ?>
                  <form method="post" action="../account/wishlist_action.php">
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                    <input type="hidden" name="wishlist_action" value="<?php echo $isWishlisted ? 'remove' : 'add'; ?>">
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                    <button type="submit" class="wishlist-btn action-btn<?php echo $isWishlisted ? ' active' : ''; ?>">
                      <i class="fas fa-heart"></i>
                      <span class="action-btn-label"><?php echo $isWishlisted ? 'Remove Wishlist' : 'Add to Wishlist'; ?></span>
                    </button>
                  </form>
                <?php else: ?>
                  <a href="<?php echo htmlspecialchars($wishlist_login_url); ?>" class="wishlist-link action-btn">
                    <i class="fas fa-heart"></i>
                    <span class="action-btn-label">Login for Wishlist</span>
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">No new arrivals are marked yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>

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
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const paginationButtons = document.querySelector('.pagination-buttons');

    function getProductsPerPage() {
      if (window.innerWidth <= 520) {
        return 1;
      }

      if (window.innerWidth <= 720) {
        return 2;
      }

      if (window.innerWidth <= 1320) {
        return 3;
      }

      return 4;
    }

    function syncPaginationVisibility(productsPerPage) {
      if (!paginationButtons) {
        return;
      }

      paginationButtons.style.display = totalProducts > productsPerPage ? 'flex' : 'none';
    }

    function showProducts() {
      if (totalProducts === 0) {
        return;
      }

      const productsPerPage = getProductsPerPage();

      if (currentProductIndex >= totalProducts) {
        currentProductIndex = 0;
      }

      if (totalProducts <= productsPerPage) {
        currentProductIndex = 0;
      } else {
        const maxStartIndex = Math.max(totalProducts - productsPerPage, 0);
        currentProductIndex = Math.min(currentProductIndex, maxStartIndex);
      }

      products.forEach((product, index) => {
        if (index >= currentProductIndex && index < currentProductIndex + productsPerPage) {
          product.style.display = 'block';
        } else {
          product.style.display = 'none';
        }
      });

      syncPaginationVisibility(productsPerPage);
    }

    function changeProduct(direction) {
      const productsPerPage = getProductsPerPage();

      if (totalProducts <= productsPerPage) {
        showProducts();
        return;
      }

      currentProductIndex += direction * productsPerPage;

      if (currentProductIndex < 0) {
        currentProductIndex = Math.max(totalProducts - productsPerPage, 0);
      } else if (currentProductIndex >= totalProducts) {
        currentProductIndex = 0;
      }

      showProducts();
    }

    window.addEventListener('resize', showProducts);

    showProducts();
  </script>
</body>
</html>


