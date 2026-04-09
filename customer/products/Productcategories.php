<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$customer_active_page = 'categories';
$show_customer_auth_links = true;

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$categories = array();
$categories_result = $conn->query(
    "SELECT id, name, image
     FROM category
     WHERE is_active = 1
     ORDER BY name ASC"
);

if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $categories[] = $row;
    }
    $categories_result->close();
}

$conn->close();
?>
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

    main {
      padding: 1.2rem 5vw 2rem;
    }

    .hero {
      background: linear-gradient(135deg, rgba(159, 61, 42, 0.12), rgba(255, 248, 240, 0.95));
      border: 1px solid var(--line);
      border-radius: 20px;
      padding: 1rem 1.1rem;
      margin-bottom: 1rem;
      box-shadow: var(--shadow);
    }

    .hero-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      background: #fff;
      border: 1px solid var(--line);
      border-radius: 999px;
      padding: 0.28rem 0.65rem;
      font-size: 0.74rem;
      font-weight: 800;
      color: var(--brand);
      margin-bottom: 0.55rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
    }

    .heading {
      font-family: "Prata", serif;
      font-size: clamp(1.35rem, 2.4vw, 1.95rem);
      margin-bottom: 0.25rem;
    }

    .heading span {
      color: var(--brand);
    }

    .hero p {
      max-width: 620px;
      color: #4d433d;
      font-size: 0.88rem;
    }

    .category-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 0.85rem;
    }

    .category-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
      transition: 0.25s ease;
      display: flex;
      flex-direction: column;
      min-height: 100%;
    }

    .category-card:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow);
    }

    .category-media {
      aspect-ratio: 5 / 3;
      background: linear-gradient(135deg, #f9eee8, #efe3da);
      overflow: hidden;
    }

    .category-media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .category-fallback {
      width: 100%;
      height: 100%;
      display: grid;
      place-items: center;
      color: var(--brand);
      font-size: 2rem;
    }

    .card-content {
      padding: 0.85rem;
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
      flex: 1;
    }

    .card-content h3 {
      font-size: 0.98rem;
      font-family: "Prata", serif;
    }

    .card-content p {
      color: var(--muted);
      font-size: 0.86rem;
      flex: 1;
    }

    .btn {
      border: 1px solid transparent;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      font-weight: 700;
      padding: 0.62rem 0.8rem;
      text-align: center;
      transition: 0.2s ease;
      font-size: 0.9rem;
    }

    .btn:hover {
      transform: translateY(-1px);
      filter: brightness(1.05);
    }

    .empty-state {
      background: #fff;
      border: 1px dashed var(--line);
      border-radius: 18px;
      padding: 1.5rem;
      text-align: center;
      color: var(--muted);
      box-shadow: var(--shadow);
    }

    @media (max-width: 720px) {
      main {
        padding-inline: 1rem;
      }

      .hero {
        padding: 0.9rem;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <section class="hero">
      <div class="hero-eyebrow"><i class="fas fa-layer-group"></i> Browse Collections</div>
      <h1 class="heading">Active <span>Product Categories</span></h1>
      <p>Select a category to explore its products. Filters are available after opening a category.</p>
    </section>

    <?php if (count($categories) > 0): ?>
      <section class="category-grid">
        <?php foreach ($categories as $category): ?>
          <?php $image_path = !empty($category['image']) ? '../../admin/uploads/' . $category['image'] : ''; ?>
          <article class="category-card">
            <div class="category-media">
              <?php if ($image_path !== ''): ?>
                <img src="<?php echo htmlspecialchars($image_path); ?>" alt="<?php echo htmlspecialchars($category['name']); ?>">
              <?php else: ?>
                <div class="category-fallback"><i class="fas fa-tags"></i></div>
              <?php endif; ?>
            </div>
            <div class="card-content">
              <h3><?php echo htmlspecialchars($category['name']); ?></h3>
              <p>Explore currently active products in the <?php echo htmlspecialchars($category['name']); ?> collection.</p>
              <a class="btn" href="category-products.php?category_id=<?php echo (int) $category['id']; ?>">Explore</a>
            </div>
          </article>
        <?php endforeach; ?>
      </section>
    <?php else: ?>
      <div class="empty-state">No active categories are available right now.</div>
    <?php endif; ?>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>

