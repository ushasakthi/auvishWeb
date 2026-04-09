<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$customer_active_page = 'categories';
$show_customer_auth_links = true;
$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);
$promotion_id = isset($_GET['promotion_id']) ? (int) $_GET['promotion_id'] : 0;
$current_request_uri = $_SERVER['REQUEST_URI'] ?? '/customer/products/promotion-products.php';
$login_url = '../auth/login.php?redirect=' . rawurlencode($current_request_uri);

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

require_once __DIR__ . '/../account/wishlist_helpers.php';
require_once __DIR__ . '/promotion_pricing.php';

$customer_id = (int) ($_SESSION['customer_id'] ?? 0);
$wishlist_flash = consume_wishlist_flash();
$wishlist_ids = $is_customer_logged_in ? fetch_customer_wishlist_ids($conn, $customer_id) : array();

$promotion = null;
$promotion_stmt = $conn->prepare(
    "SELECT id, promo_code, title, description, promotion_type, discount_value, start_at, end_at
     FROM promotion
     WHERE id = ?
       AND is_active = 1
       AND NOW() BETWEEN start_at AND end_at
     LIMIT 1"
);

if ($promotion_stmt) {
    $promotion_stmt->bind_param('i', $promotion_id);
    $promotion_stmt->execute();
    $promotion_result = $promotion_stmt->get_result();
    $promotion = $promotion_result ? $promotion_result->fetch_assoc() : null;
    $promotion_stmt->close();
}

$products = array();
if ($promotion) {
    $products_stmt = $conn->prepare(
        "SELECT
            p.id,
            p.product_name,
            p.gender,
            p.description,
            p.base_price,
            p.image_url,
            GROUP_CONCAT(DISTINCT CASE
                WHEN pv.quantity > 0 AND pv.availability = 'IN_STOCK' THEN pv.size
                ELSE NULL
            END ORDER BY pv.size SEPARATOR ',') AS available_sizes,
            GROUP_CONCAT(DISTINCT CASE
                WHEN pv.quantity > 0 AND pv.availability = 'IN_STOCK' THEN pv.color
                ELSE NULL
            END ORDER BY pv.color SEPARATOR ',') AS available_colors
         FROM promotion_product pp
         INNER JOIN products p ON p.id = pp.product_id
         LEFT JOIN product_variant pv ON pv.product_id = p.id
         WHERE pp.promotion_id = ?
           AND p.is_active = 1
         GROUP BY p.id, p.product_name, p.gender, p.description, p.base_price, p.image_url
         ORDER BY p.id DESC"
    );

    if ($products_stmt) {
        $products_stmt->bind_param('i', $promotion_id);
        $products_stmt->execute();
        $products_result = $products_stmt->get_result();
        if ($products_result) {
            while ($row = $products_result->fetch_assoc()) {
                $row['sizes'] = array_values(array_filter(explode(',', (string) $row['available_sizes'])));
                $row['colors'] = array_values(array_filter(explode(',', (string) $row['available_colors'])));
                $products[] = $row;
            }
        }
        $products_stmt->close();
    }
}

$products = customer_attach_best_promotions($conn, $products);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($promotion['title'] ?? 'Promotion Products'); ?> | Auvish Closet</title>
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

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: "Manrope", sans-serif; background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%); color: var(--ink); line-height: 1.5; }
    a { color: inherit; text-decoration: none; }
    main { padding: 1.2rem 5vw 2rem; }
    .hero { background: linear-gradient(135deg, rgba(159, 61, 42, 0.14), rgba(255, 248, 240, 0.95)); border: 1px solid var(--line); border-radius: 20px; padding: 1rem 1.1rem; margin-bottom: 1rem; box-shadow: var(--shadow); }
    .hero-top { display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start; flex-wrap: wrap; }
    .back-link { display: inline-flex; align-items: center; gap: 0.45rem; border: 1px solid var(--line); background: #fff; border-radius: 999px; padding: 0.38rem 0.72rem; font-weight: 700; color: var(--brand); font-size: 0.88rem; }
    .promo-pill { display: inline-flex; align-items: center; gap: 0.45rem; background: #fff; border: 1px solid var(--line); border-radius: 999px; padding: 0.28rem 0.65rem; font-size: 0.74rem; font-weight: 800; color: var(--brand); margin-top: 0.55rem; }
    .notice-box { margin-top: 0.85rem; padding: 0.8rem 0.95rem; border-radius: 14px; border: 1px solid rgba(159, 61, 42, 0.16); background: #fff7f3; color: #7c2d1f; font-size: 0.9rem; font-weight: 700; }
    .heading { font-family: "Prata", serif; font-size: clamp(1.35rem, 2.5vw, 1.95rem); margin-top: 0.55rem; margin-bottom: 0.2rem; }
    .hero p { max-width: 760px; color: #4d433d; font-size: 0.9rem; }
    .flash { margin-bottom: 1rem; padding: 0.85rem 1rem; border-radius: 14px; font-weight: 700; border: 1px solid transparent; }
    .wishlist-success { background: #eaf6ef; color: #24613d; border-color: rgba(36, 97, 61, 0.18); }
    .wishlist-error { background: #fdf0ee; color: #9d3b2c; border-color: rgba(157, 59, 44, 0.18); }
    .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; }
    .product-card { background: #fff; border: 1px solid var(--line); border-radius: 18px; overflow: hidden; box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05); display: flex; flex-direction: column; }
    .product-card img, .product-fallback { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; background: linear-gradient(135deg, #f9eee8, #efe3da); }
    .product-fallback { display: grid; place-items: center; color: var(--brand); font-size: 2rem; }
    .product-body { padding: 1rem; display: flex; flex-direction: column; gap: 0.6rem; flex: 1; }
    .product-body h3 { font-family: "Prata", serif; font-size: 1.05rem; min-height: 2.9rem; }
    .product-body p { color: var(--muted); font-size: 0.92rem; }
    .product-summary { display: grid; gap: 0.6rem; align-content: start; min-height: 14rem; }
    .product-description { min-height: 4.2rem; }
    .price-line { display:flex; align-items:baseline; gap:0.5rem; flex-wrap:wrap; }
    .final-price { color: var(--brand); font-size: 1.1rem; font-weight: 800; }
    .base-price { color: #8b7c72; text-decoration: line-through; font-size: 0.88rem; }
    .discount-badge { display:inline-flex; align-items:center; gap:0.35rem; width:fit-content; background:var(--brand-soft); color:var(--brand); border-radius:999px; padding:0.28rem 0.6rem; font-size:0.76rem; font-weight:800; min-height:2rem; }
    .discount-placeholder { min-height: 2rem; }
    .return-note { color: #7c2d1f; font-size: 0.84rem; font-weight: 700; min-height: 1.3rem; }
    .variant-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.7rem; }
    .field { display: flex; flex-direction: column; gap: 0.35rem; }
    .field label { font-size: 0.78rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: #453933; }
    .field select { border: 1px solid var(--line); border-radius: 12px; padding: 0.72rem 0.8rem; background: #fff; color: var(--ink); outline: none; font: inherit; }
    .action-stack { display: grid; gap: 0.8rem; margin-top: auto; }
    .product-actions-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 0.7rem; align-items: end; }
    .product-actions-row form, .product-actions-row a { margin: 0; width: 100%; }
    .btn, .wishlist-btn, .wishlist-link { width: 100%; border-radius: 10px; padding: 0.72rem 0.8rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: 0.45rem; transition: 0.2s ease; font-family: inherit; text-align: center; }
    .btn { border: 1px solid transparent; background: var(--brand); color: #fff; cursor: pointer; }
    .btn[disabled] { background: #d4cbc4; color: #786d66; cursor: not-allowed; }
    .wishlist-btn, .wishlist-link { border: 1px solid rgba(159, 61, 42, 0.18); background: #fff7f3; color: #7c2d1f; cursor: pointer; }
    .wishlist-btn.active { background: var(--brand); border-color: var(--brand); color: #fff; }
    .empty-state { background: #fff; border: 1px dashed var(--line); border-radius: 18px; padding: 1.5rem; text-align: center; color: var(--muted); box-shadow: var(--shadow); }
    @media (max-width: 720px) { main { padding-inline: 1rem; } .hero { padding: 1rem; } .variant-grid, .product-actions-row { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <?php if ($wishlist_flash['message'] !== ''): ?>
      <div class="flash <?php echo htmlspecialchars($wishlist_flash['class']); ?>">
        <?php echo htmlspecialchars($wishlist_flash['message']); ?>
      </div>
    <?php endif; ?>

    <?php if (!$promotion): ?>
      <div class="empty-state">
        <p>Promotion not found or currently inactive.</p>
        <p style="margin-top: 0.75rem;">
          <a class="back-link" href="../home-page/Home.php"><i class="fas fa-arrow-left"></i> Back to home</a>
        </p>
      </div>
    <?php else: ?>
      <?php
        $promotion_label = $promotion['promotion_type'] === 'PERCENTAGE'
          ? rtrim(rtrim(number_format((float) $promotion['discount_value'], 2, '.', ''), '0'), '.') . '% OFF'
          : 'LKR ' . number_format((float) $promotion['discount_value'], 2) . ' OFF';
        $promo_code = trim((string) ($promotion['promo_code'] ?? ''));
      ?>
      <section class="hero">
        <div class="hero-top">
          <a class="back-link" href="../home-page/Home.php"><i class="fas fa-arrow-left"></i> Back to home</a>
        </div>
        <div class="promo-pill"><i class="fas fa-bullhorn"></i> <?php echo htmlspecialchars($promotion_label); ?></div>
        <h1 class="heading"><?php echo htmlspecialchars($promotion['title']); ?></h1>
        <p><?php echo htmlspecialchars(trim((string) ($promotion['description'] ?? '')) !== '' ? $promotion['description'] : 'Browse the products included in this promotion.'); ?></p>
        <p style="margin-top:0.55rem; font-weight:700;">
          <?php echo htmlspecialchars($promo_code !== '' ? 'Promo code: ' . $promo_code : 'No promo code required'); ?>
          | Valid until <?php echo htmlspecialchars(date('Y-m-d H:i', strtotime((string) $promotion['end_at']))); ?>
        </p>
        <div class="notice-box">
          Items purchased under this promotion are not eligible for return.
        </div>
      </section>

      <?php if (!empty($products)): ?>
        <section class="product-grid">
          <?php foreach ($products as $product): ?>
            <?php
              $image_path = !empty($product['image_url']) ? '../../admin/uploads/' . $product['image_url'] : '';
              $promotion_discount = (float) ($product['promotion_discount'] ?? 0);
              $display_price = (float) ($product['final_price'] ?? $product['base_price']);
              $sizes = count($product['sizes']) > 0 ? $product['sizes'] : array();
              $colors = count($product['colors']) > 0 ? $product['colors'] : array();
              $has_variants = count($sizes) > 0 && count($colors) > 0;
              $isWishlisted = !empty($wishlist_ids[(int) $product['id']]);
              $cartFormId = 'promotion_cart_' . (int) $product['id'];
              $product_promotion = $product['promotion'] ?? null;
              $product_promotion_label = '';
              if ($product_promotion) {
                  $product_promotion_label = $product_promotion['promotion_type'] === 'PERCENTAGE'
                    ? rtrim(rtrim(number_format((float) $product_promotion['discount_value'], 2, '.', ''), '0'), '.') . '% OFF'
                    : 'LKR ' . number_format((float) $product_promotion['discount_value'], 2) . ' OFF';
              }
            ?>
            <article class="product-card">
              <?php if ($image_path !== ''): ?>
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>">
              <?php else: ?>
                <div class="product-fallback"><i class="fas fa-box-open"></i></div>
              <?php endif; ?>

              <div class="product-body">
                <div class="product-summary">
                  <h3><?php echo htmlspecialchars($product['product_name']); ?></h3>
                  <p><strong>Gender:</strong> <?php echo htmlspecialchars(ucfirst(strtolower((string) ($product['gender'] ?? 'UNISEX')))); ?></p>
                  <p class="product-description"><?php echo htmlspecialchars((string) ($product['description'] ?? '')); ?></p>
                  <?php if ($product_promotion_label !== ''): ?>
                    <div class="discount-badge">
                      <i class="fas fa-tag"></i>
                      <?php echo htmlspecialchars($product_promotion_label); ?>
                      <?php if (!empty($product_promotion['promo_code'])): ?>
                        (<?php echo htmlspecialchars((string) $product_promotion['promo_code']); ?>)
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="discount-placeholder"></div>
                  <?php endif; ?>
                  <div class="price-line">
                    <span class="final-price">LKR <?php echo number_format($display_price, 2); ?></span>
                    <?php if ($promotion_discount > 0): ?>
                      <span class="base-price">LKR <?php echo number_format((float) $product['base_price'], 2); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="return-note">Promotion item: returns are not allowed.</div>
                </div>

                <div class="action-stack">
                  <div class="variant-grid">
                    <div class="field">
                      <label for="size_<?php echo (int) $product['id']; ?>">Size</label>
                      <select id="size_<?php echo (int) $product['id']; ?>" name="size" form="<?php echo htmlspecialchars($cartFormId); ?>" <?php echo $has_variants ? '' : 'disabled'; ?>>
                        <?php if ($has_variants): ?>
                          <?php foreach ($sizes as $size_option): ?>
                            <option value="<?php echo htmlspecialchars($size_option); ?>"><?php echo htmlspecialchars($size_option); ?></option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <option value="">Unavailable</option>
                        <?php endif; ?>
                      </select>
                    </div>

                    <div class="field">
                      <label for="color_<?php echo (int) $product['id']; ?>">Color</label>
                      <select id="color_<?php echo (int) $product['id']; ?>" name="color" form="<?php echo htmlspecialchars($cartFormId); ?>" <?php echo $has_variants ? '' : 'disabled'; ?>>
                        <?php if ($has_variants): ?>
                          <?php foreach ($colors as $color_option): ?>
                            <option value="<?php echo htmlspecialchars($color_option); ?>"><?php echo htmlspecialchars($color_option); ?></option>
                          <?php endforeach; ?>
                        <?php else: ?>
                          <option value="">Unavailable</option>
                        <?php endif; ?>
                      </select>
                    </div>
                  </div>

                  <div class="product-actions-row">
                    <form method="post" action="../checkout/cart.php" id="<?php echo htmlspecialchars($cartFormId); ?>">
                      <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                      <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($product['product_name']); ?>">
                      <input type="hidden" name="price" value="<?php echo htmlspecialchars((string) $product['base_price']); ?>">
                      <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                      <?php if ($has_variants && $is_customer_logged_in): ?>
                        <button type="submit" name="add_to_cart" class="btn">Add to Cart</button>
                      <?php elseif ($has_variants): ?>
                        <a class="btn" href="<?php echo htmlspecialchars($login_url); ?>">Login to Add to Cart</a>
                      <?php else: ?>
                        <button type="submit" name="add_to_cart" class="btn" disabled>Add to Cart</button>
                      <?php endif; ?>
                    </form>

                    <?php if ($is_customer_logged_in): ?>
                      <form method="post" action="../account/wishlist_action.php">
                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                        <input type="hidden" name="wishlist_action" value="<?php echo $isWishlisted ? 'remove' : 'add'; ?>">
                        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                        <button type="submit" class="wishlist-btn<?php echo $isWishlisted ? ' active' : ''; ?>">
                          <i class="fas fa-heart"></i>
                          <?php echo $isWishlisted ? 'Remove Wishlist' : 'Add to Wishlist'; ?>
                        </button>
                      </form>
                    <?php else: ?>
                      <a href="<?php echo htmlspecialchars($login_url); ?>" class="wishlist-link">
                        <i class="fas fa-heart"></i>
                        Login for Wishlist
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </section>
      <?php else: ?>
        <div class="empty-state">No active products are currently assigned to this promotion.</div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
