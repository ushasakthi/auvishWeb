<?php
session_start();

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php?redirect=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '/customer/account/my_requests.php'));
    exit();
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

function requestStatusClass($status): string
{
    $status = strtoupper(trim((string) $status));
    $map = [
        'OPEN' => 'status-open',
        'IN_PROGRESS' => 'status-progress',
        'RESOLVED' => 'status-resolved',
        'CLOSED' => 'status-closed',
    ];

    return $map[$status] ?? 'status-open';
}

$customerId = (int) $_SESSION['customer_id'];
$requests = [];

$stmt = $conn->prepare(
    'SELECT id, subject, category, status, priority, message_text, admin_reply_text, created_at, replied_at, closed_at
     FROM support_inquiry
     WHERE customer_id = ?
     ORDER BY id DESC'
);

if ($stmt) {
    $stmt->bind_param('i', $customerId);
    $stmt->execute();
    $result = $stmt->get_result();
    $requests = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
}

$conn->close();

$customer_active_page = '';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Requests | Auvish Closet</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f8f4ef;
      --ink: #1e1a17;
      --brand: #9f3d2a;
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

    main {
      padding: 1.2rem 5vw 1.6rem;
    }

    .page {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      gap: 0.65rem;
    }

    .hero,
    .panel {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 0.9rem 1rem;
    }

    h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.45rem, 2.8vw, 2rem);
      margin-bottom: 0.15rem;
    }

    .subtitle {
      color: var(--muted);
      font-size: 0.95rem;
    }

    .request-list {
      display: grid;
      gap: 0.55rem;
    }

    .request-card {
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 0.8rem 0.9rem;
      background: #fff;
      display: grid;
      gap: 0.45rem;
    }

    .request-top {
      display: grid;
      grid-template-columns: minmax(0, 1fr) auto;
      gap: 0.7rem;
      align-items: start;
    }

    .request-title {
      font-size: 1rem;
      font-weight: 800;
      color: #3f342d;
      margin-bottom: 0.1rem;
      line-height: 1.25;
    }

    .request-code {
      color: var(--muted);
      font-size: 0.88rem;
    }

    .request-message {
      color: #514741;
      white-space: pre-wrap;
      line-height: 1.55;
    }

    .request-meta {
      display: flex;
      flex-wrap: wrap;
      justify-content: flex-end;
      gap: 0.45rem;
    }

    .pill {
      display: inline-flex;
      align-items: center;
      border-radius: 999px;
      padding: 0.26rem 0.58rem;
      font-size: 0.74rem;
      font-weight: 800;
      white-space: nowrap;
    }

    .status-open,
    .priority-medium {
      color: #8a5a00;
      background: #fff3d6;
    }

    .status-progress {
      color: #255aa8;
      background: #e7f0ff;
    }

    .status-resolved,
    .priority-low {
      color: #1f7a46;
      background: #e8f8ef;
    }

    .status-closed,
    .priority-high {
      color: #a63232;
      background: #fdeaea;
    }

    .meta-line {
      color: var(--muted);
      font-size: 0.86rem;
      border-top: 1px solid var(--line);
      padding-top: 0.55rem;
    }

    .reply-box {
      border-top: 1px solid var(--line);
      padding-top: 0.55rem;
      display: grid;
      gap: 0.35rem;
    }

    .reply-label {
      font-size: 0.82rem;
      font-weight: 800;
      color: #3f342d;
      text-transform: uppercase;
      letter-spacing: 0.04em;
    }

    .reply-text {
      color: #433833;
      white-space: pre-wrap;
      line-height: 1.55;
      background: #fffaf7;
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 0.7rem 0.8rem;
    }

    .empty-state {
      text-align: center;
      color: var(--muted);
      padding: 1.4rem 1rem;
    }

    .empty-state a {
      color: var(--brand);
      text-decoration: none;
      font-weight: 700;
    }

    @media (max-width: 720px) {
      .request-top {
        grid-template-columns: 1fr;
      }

      .request-meta {
        justify-content: flex-start;
      }
    }
  </style>
</head>
<body>
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <div class="page">
      <section class="hero">
        <h1>My Requests</h1>
        <p class="subtitle">Track the support inquiries you’ve submitted to Auvish Closet.</p>
      </section>

      <section class="panel">
        <?php if ($requests): ?>
          <div class="request-list">
            <?php foreach ($requests as $request): ?>
              <article class="request-card">
                <div class="request-top">
                  <div>
                    <div class="request-title"><?php echo h($request['subject']); ?></div>
                    <div class="request-code">Request #<?php echo (int) $request['id']; ?></div>
                  </div>
                  <div class="request-meta">
                    <span class="pill <?php echo h(requestStatusClass($request['status'])); ?>"><?php echo h(str_replace('_', ' ', $request['status'])); ?></span>
                    <span class="pill"><?php echo h(str_replace('_', ' ', $request['category'])); ?></span>
                  </div>
                </div>

                <div class="request-message"><?php echo h($request['message_text'] ?? ''); ?></div>

                <?php if (!empty($request['admin_reply_text'])): ?>
                  <div class="reply-box">
                    <div class="reply-label">Support Reply</div>
                    <div class="reply-text"><?php echo h($request['admin_reply_text']); ?></div>
                  </div>
                <?php endif; ?>

                <div class="meta-line">
                  Submitted: <?php echo h($request['created_at']); ?>
                  <?php if (!empty($request['replied_at'])): ?>
                    | Replied: <?php echo h($request['replied_at']); ?>
                  <?php endif; ?>
                  <?php if (!empty($request['closed_at'])): ?>
                    | Closed: <?php echo h($request['closed_at']); ?>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state">
            You haven’t submitted any requests yet.
            <br>
            <a href="../home-page/inquiry.php">Send a support inquiry</a>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
