<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/wishlist_helpers.php';

$customer_active_page = 'wishlist';
$show_customer_auth_links = true;
$is_customer_logged_in = customer_is_logged_in();
$current_request_uri = $_SERVER['REQUEST_URI'] ?? '/customer/account/my_wishlist.php';

if (!$is_customer_logged_in) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($current_request_uri));
    exit();
}

$customerId = (int) ($_SESSION['customer_id'] ?? 0);
$wishlistFlash = consume_wishlist_flash();

$conn = new mysqli('localhost', 'root', '', 'auvishWeb');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$wishlistItems = array();
$stmt = $conn->prepare(
    "SELECT
        p.id,
        p.product_name,
        p.gender,
        p.description,
        p.base_price,
        p.discount,
        p.image_url,
        w.created_at,
        COUNT(DISTINCT CASE
            WHEN pv.quantity > 0 AND pv.availability = 'IN_STOCK' THEN pv.id
            ELSE NULL
        END) AS in_stock_variants
     FROM wishlist w
     INNER JOIN products p ON p.id = w.product_id
     LEFT JOIN product_variant pv ON pv.product_id = p.id
     WHERE w.customer_id = ?
       AND p.is_active = 1
     GROUP BY p.id, p.product_name, p.gender, p.description, p.base_price, p.discount, p.image_url, w.created_at
     ORDER BY w.created_at DESC"
);

if ($stmt) {
    $stmt->bind_param('i', $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['sizes'] = array();
            $row['colors'] = array();
            $wishlistItems[] = $row;
        }
    }
    $stmt->close();
}

if ($wishlistItems) {
    $variantStmt = $conn->prepare(
        "SELECT size, color
         FROM product_variant
         WHERE product_id = ?
           AND quantity > 0
           AND availability = 'IN_STOCK'
         ORDER BY size ASC, color ASC"
    );

    if ($variantStmt) {
        foreach ($wishlistItems as $index => $item) {
            $productId = (int) ($item['id'] ?? 0);
            $sizes = array();
            $colors = array();

            $variantStmt->bind_param('i', $productId);
            $variantStmt->execute();
            $variantResult = $variantStmt->get_result();

            if ($variantResult) {
                while ($variantRow = $variantResult->fetch_assoc()) {
                    $size = trim((string) ($variantRow['size'] ?? ''));
                    $color = trim((string) ($variantRow['color'] ?? ''));

                    if ($size !== '') {
                        $sizes[$size] = $size;
                    }

                    if ($color !== '') {
                        $colors[$color] = $color;
                    }
                }
            }

            $wishlistItems[$index]['sizes'] = array_values($sizes);
            $wishlistItems[$index]['colors'] = array_values($colors);
        }

        $variantStmt->close();
    }
}

$conn->close();

function wishlist_image_path(?string $imageUrl): string
{
    if (!empty($imageUrl)) {
        return '../../admin/uploads/' . $imageUrl;
    }

    return '../../Image/image1.jpg';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Wishlist | Auvish Closet</title>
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
      --brand-deep: #6e2619;
      --card: #ffffff;
      --muted: #6b625b;
      --line: #e8ddd4;
      --success-bg: #eaf6ef;
      --success-ink: #24613d;
      --error-bg: #fdf0ee;
      --error-ink: #9d3b2c;
      --shadow: 0 18px 40px rgba(30, 26, 23, 0.08);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Manrope", sans-serif;
      background: radial-gradient(circle at top left, #fff7ef, var(--bg) 45%);
      color: var(--ink);
      line-height: 1.5;
    }

    a {
      color: inherit;
      text-decoration: none;
    }

    main {
      padding: 1.5rem 5vw 2.5rem;
    }

    .hero {
      background: linear-gradient(135deg, rgba(159, 61, 42, 0.16), rgba(255, 248, 240, 0.96));
      border: 1px solid var(--line);
      border-radius: 24px;
      padding: 1.4rem;
      box-shadow: var(--shadow);
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      gap: 1rem;
      margin-bottom: 1.2rem;
    }

    .hero h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.7rem, 3vw, 2.4rem);
      margin-bottom: 0.35rem;
    }

    .hero p {
      color: #4d433d;
      max-width: 640px;
    }

    .hero-badge {
      align-self: center;
      background: #fff;
      border: 1px solid rgba(159, 61, 42, 0.2);
      color: var(--brand-deep);
      border-radius: 999px;
      padding: 0.7rem 1rem;
      font-weight: 800;
      box-shadow: 0 12px 30px rgba(159, 61, 42, 0.08);
    }

    .flash {
      padding: 0.85rem 1rem;
      border-radius: 14px;
      margin-bottom: 1rem;
      font-weight: 700;
      border: 1px solid transparent;
    }

    .wishlist-success {
      background: var(--success-bg);
      color: var(--success-ink);
      border-color: rgba(36, 97, 61, 0.18);
    }

    .wishlist-error {
      background: var(--error-bg);
      color: var(--error-ink);
      border-color: rgba(157, 59, 44, 0.18);
    }

    .wishlist-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 1.15rem;
    }

    .wishlist-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 22px;
      overflow: hidden;
      box-shadow: var(--shadow);
      display: flex;
      flex-direction: column;
    }

    .wishlist-card img {
      width: 100%;
      height: 280px;
      object-fit: cover;
      background: #f5ede6;
    }

    .wishlist-body {
      padding: 1rem;
      display: flex;
      flex-direction: column;
      gap: 0.7rem;
      flex: 1;
    }

    .wishlist-top {
      display: flex;
      justify-content: space-between;
      gap: 0.8rem;
      align-items: flex-start;
    }

    .wishlist-top h3 {
      font-size: 1.02rem;
    }

    .wishlist-tag {
      background: var(--brand-soft);
      color: var(--brand-deep);
      border-radius: 999px;
      padding: 0.35rem 0.7rem;
      font-size: 0.75rem;
      font-weight: 800;
      white-space: nowrap;
    }

    .wishlist-meta,
    .wishlist-note {
      color: var(--muted);
      font-size: 0.9rem;
    }

    .price-row {
      display: flex;
      align-items: baseline;
      gap: 0.55rem;
      flex-wrap: wrap;
    }

    .price-row .final-price {
      font-size: 1.15rem;
      font-weight: 800;
      color: var(--brand-deep);
    }

    .price-row .base-price {
      text-decoration: line-through;
      color: #86786f;
      font-size: 0.92rem;
    }

    .availability {
      font-size: 0.88rem;
      font-weight: 700;
      color: #24613d;
    }

    .availability.out {
      color: #9d3b2c;
    }

    .variant-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.7rem;
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .field label {
      font-size: 0.78rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #453933;
    }

    .field select {
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.72rem 0.8rem;
      background: #fff;
      color: var(--ink);
      outline: none;
      font: inherit;
    }

    .wishlist-actions {
      margin-top: auto;
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 0.7rem;
    }

    .wishlist-actions form {
      margin: 0;
    }

    .btn,
    .btn-ghost {
      border: 0;
      cursor: pointer;
      font: inherit;
      border-radius: 12px;
      padding: 0.8rem 1rem;
      font-weight: 800;
      width: 100%;
    }

    .btn {
      background: var(--brand);
      color: #fff;
    }

    .btn:disabled {
      cursor: not-allowed;
      opacity: 0.65;
    }

    .btn-ghost {
      background: #fff7f3;
      color: var(--brand-deep);
      border: 1px solid rgba(159, 61, 42, 0.18);
    }

    .empty-state {
      background: #fff;
      border: 1px dashed var(--line);
      border-radius: 22px;
      padding: 2rem 1.5rem;
      text-align: center;
      box-shadow: var(--shadow);
    }

    .empty-state i {
      font-size: 2rem;
      color: var(--brand);
      margin-bottom: 0.8rem;
    }

    .empty-state h2 {
      font-family: "Prata", serif;
      margin-bottom: 0.5rem;
    }

    .empty-state p {
      color: var(--muted);
      margin-bottom: 1rem;
    }

    @media (max-width: 640px) {
      .variant-grid,
      .wishlist-actions {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <section class="hero">
      <div>
        <h1>My Wishlist</h1>
        <p>Keep your favorite picks in one place, then move them to cart whenever you are ready to shop.</p>
      </div>
      <div class="hero-badge"><?php echo count($wishlistItems); ?> saved item<?php echo count($wishlistItems) === 1 ? '' : 's'; ?></div>
    </section>

    <?php if ($wishlistFlash['message'] !== ''): ?>
      <div class="flash <?php echo htmlspecialchars($wishlistFlash['class']); ?>">
        <?php echo htmlspecialchars($wishlistFlash['message']); ?>
      </div>
    <?php endif; ?>

    <?php if ($wishlistItems): ?>
      <section class="wishlist-grid">
        <?php foreach ($wishlistItems as $item): ?>
          <?php
            $basePrice = (float) $item['base_price'];
            $discount = (float) $item['discount'];
            $finalPrice = max(0, $basePrice - $discount);
            $hasStock = (int) $item['in_stock_variants'] > 0;
            $sizes = is_array($item['sizes'] ?? null) ? $item['sizes'] : array();
            $colors = is_array($item['colors'] ?? null) ? $item['colors'] : array();
            $cartFormId = 'wishlist_cart_' . (int) $item['id'];
          ?>
          <article class="wishlist-card">
            <img src="<?php echo htmlspecialchars(wishlist_image_path($item['image_url'] ?? null)); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>">

            <div class="wishlist-body">
              <div class="wishlist-top">
                <h3><?php echo htmlspecialchars($item['product_name']); ?></h3>
                <span class="wishlist-tag"><?php echo htmlspecialchars(ucfirst(strtolower((string) ($item['gender'] ?? 'UNISEX')))); ?></span>
              </div>

              <div class="price-row">
                <span class="final-price">LKR <?php echo number_format($finalPrice, 2); ?></span>
                <?php if ($discount > 0): ?>
                  <span class="base-price">LKR <?php echo number_format($basePrice, 2); ?></span>
                <?php endif; ?>
              </div>

              <p class="wishlist-meta"><?php echo htmlspecialchars((string) ($item['description'] ?? 'A hand-picked favorite from your wishlist.')); ?></p>
              <p class="wishlist-note">Saved on <?php echo htmlspecialchars(date('M d, Y', strtotime((string) $item['created_at']))); ?></p>
              <p class="availability<?php echo $hasStock ? '' : ' out'; ?>">
                <?php echo $hasStock ? 'Ready to add to cart' : 'Currently out of stock'; ?>
              </p>

              <?php if ($hasStock): ?>
                <div class="variant-grid">
                  <div class="field">
                    <label for="wishlist_size_<?php echo (int) $item['id']; ?>">Size</label>
                    <select
                      id="wishlist_size_<?php echo (int) $item['id']; ?>"
                      name="size"
                      form="<?php echo htmlspecialchars($cartFormId); ?>"
                      <?php echo count($sizes) > 0 ? 'required' : 'disabled'; ?>
                    >
                      <?php if ($sizes): ?>
                        <?php foreach ($sizes as $size): ?>
                          <option value="<?php echo htmlspecialchars($size); ?>"><?php echo htmlspecialchars($size); ?></option>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <option value="">Unavailable</option>
                      <?php endif; ?>
                    </select>
                  </div>

                  <div class="field">
                    <label for="wishlist_color_<?php echo (int) $item['id']; ?>">Color</label>
                    <select
                      id="wishlist_color_<?php echo (int) $item['id']; ?>"
                      name="color"
                      form="<?php echo htmlspecialchars($cartFormId); ?>"
                      <?php echo count($colors) > 0 ? 'required' : 'disabled'; ?>
                    >
                      <?php if ($colors): ?>
                        <?php foreach ($colors as $color): ?>
                          <option value="<?php echo htmlspecialchars($color); ?>"><?php echo htmlspecialchars($color); ?></option>
                        <?php endforeach; ?>
                      <?php else: ?>
                        <option value="">Unavailable</option>
                      <?php endif; ?>
                    </select>
                  </div>
                </div>
              <?php endif; ?>

              <div class="wishlist-actions">
                <form method="post" action="../checkout/cart.php" id="<?php echo htmlspecialchars($cartFormId); ?>">
                  <input type="hidden" name="product_id" value="<?php echo (int) $item['id']; ?>">
                  <input type="hidden" name="product_name" value="<?php echo htmlspecialchars($item['product_name']); ?>">
                  <input type="hidden" name="price" value="<?php echo htmlspecialchars((string) $finalPrice); ?>">
                  <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                  <button type="submit" name="add_to_cart" class="btn" <?php echo $hasStock ? '' : 'disabled'; ?>>Add to Cart</button>
                </form>

                <form method="post" action="wishlist_action.php">
                  <input type="hidden" name="product_id" value="<?php echo (int) $item['id']; ?>">
                  <input type="hidden" name="wishlist_action" value="remove">
                  <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($current_request_uri); ?>">
                  <button type="submit" class="btn-ghost">Remove</button>
                </form>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php else: ?>
      <section class="empty-state">
        <i class="fas fa-heart"></i>
        <h2>Your wishlist is empty</h2>
        <p>Save products from the home page or category listings, then come back here to add them to cart.</p>
        <a class="btn" href="../products/Productcategories.php" style="display:inline-flex; width:auto;">Browse Products</a>
      </section>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
