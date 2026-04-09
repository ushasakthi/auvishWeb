<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
  die('Connection failed: ' . $conn->connect_error);
}

function h($value): string
{
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$customerReviews = [];
$reviewStmt = $conn->prepare(
  'SELECT
      r.rating,
      r.comment,
      r.created_at,
      p.product_name,
      c.first_name,
      c.last_name
   FROM review r
   INNER JOIN customer c ON c.id = r.customer_id
   INNER JOIN products p ON p.id = r.product_id
   WHERE r.rating >= 4
   ORDER BY r.created_at DESC, r.id DESC
   LIMIT 8'
);

if ($reviewStmt) {
  $reviewStmt->execute();
  $reviewResult = $reviewStmt->get_result();
  $customerReviews = $reviewResult ? $reviewResult->fetch_all(MYSQLI_ASSOC) : [];
  $reviewStmt->close();
}

$customer_active_page = 'about';
$show_customer_auth_links = false;
?>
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
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 0.85rem;
      justify-content: start;
    }

    .review {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 0.8rem;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
      min-height: 190px;
    }

    .review h3 {
      font-size: 0.95rem;
      margin-bottom: 0.15rem;
    }

    .review .date {
      color: var(--muted);
      font-size: 0.76rem;
      margin-bottom: 0.35rem;
    }

    .review p {
      color: #3f342d;
      margin-bottom: 0.55rem;
      font-size: 0.86rem;
      line-height: 1.45;
    }

    .review .product {
      color: var(--brand);
      font-size: 0.76rem;
      font-weight: 800;
      margin-bottom: 0.35rem;
    }

    .stars {
      color: #d68a00;
      letter-spacing: 0.1em;
      font-size: 0.82rem;
      font-weight: 700;
    }

    .empty-review-state {
      grid-column: 1 / -1;
      text-align: center;
      color: var(--muted);
      background: var(--card);
      border: 1px dashed var(--line);
      border-radius: 16px;
      padding: 1.1rem;
      box-shadow: 0 8px 20px rgba(25, 20, 16, 0.05);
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

      .reviews-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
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

      .reviews-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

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
      <?php if ($customerReviews): ?>
        <?php foreach ($customerReviews as $review): ?>
          <?php
            $reviewerName = trim(($review['first_name'] ?? '') . ' ' . ($review['last_name'] ?? ''));
            $reviewerName = $reviewerName !== '' ? $reviewerName : 'Customer';
            $reviewDate = !empty($review['created_at']) ? date('F j, Y', strtotime((string) $review['created_at'])) : 'Recent review';
            $rating = max(0, min(5, (int) ($review['rating'] ?? 0)));
          ?>
          <article class="review">
            <h3><?php echo h($reviewerName); ?></h3>
            <div class="date"><?php echo h($reviewDate); ?></div>
            <div class="product"><?php echo h($review['product_name'] ?? 'Product'); ?></div>
            <p><?php echo h($review['comment'] !== '' ? $review['comment'] : 'Customer left a rating for this product.'); ?></p>
            <div class="stars">
              <?php for ($star = 1; $star <= 5; $star++): ?>
                <?php echo $star <= $rating ? '&#9733;' : '&#9734;'; ?>
              <?php endfor; ?>
            </div>
          </article>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-review-state">No customer reviews have been posted yet.</div>
      <?php endif; ?>
    </div>
  </section>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
<?php
$conn->close();
?>

