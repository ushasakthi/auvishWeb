<?php 
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../checkout/order_notifications.php';

$is_customer_logged_in = !empty($_SESSION['logged_in']) && !empty($_SESSION['customer_id']);

// Database connection
$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
$success_message = "";
$error_message = "";
$form_data = array(
    'name' => trim((string)($_SESSION['customer_first_name'] ?? '') . ' ' . (string)($_SESSION['customer_last_name'] ?? '')),
    'email' => (string)($_SESSION['customer_email'] ?? ''),
    'phone' => (string)($_SESSION['customer_phone'] ?? ''),
    'subject' => '',
    'message' => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $form_data = array(
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'subject' => $subject,
        'message' => $message,
    );
    if (!$is_customer_logged_in) {
        $error_message = "Please log in to submit a support inquiry.";
    } elseif (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        $customer_id = (int)$_SESSION['customer_id'];
        $category = 'INQUIRY';
        $priority = 'MEDIUM';
        $status = 'OPEN';

        $stmt = $conn->prepare("INSERT INTO support_inquiry (customer_id, subject, category, status, priority, message_text) 
        VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $customer_id, $subject, $category, $status, $priority, $message);

        if ($stmt->execute()) {
            $new_inquiry_id = (int)$conn->insert_id;
            $success_message = "Your inquiry has been submitted successfully. 
            We will get back to you shortly.";
            if (!send_support_inquiry_created_notification($conn, $new_inquiry_id)) {
                error_log('Support inquiry created notification email failed for inquiry ' . $new_inquiry_id);
            }
            $form_data['subject'] = '';
            $form_data['message'] = '';
        } else {
            $error_message = "Failed to submit your inquiry. Please try again.";
        }

        $stmt->close();
    }
}

$conn->close();
?>
<?php
$customer_active_page = 'inquiry';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Support/Inquiry | Auvish Closet</title>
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

    main {
      padding: 1.6rem 5vw 2.2rem;
    }

    .support-shell {
      max-width: 1040px;
      margin: 0 auto;
      display: grid;
      gap: 1rem;
    }

    .intro-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.2rem;
    }

    h1 {
      font-family: "Prata", serif;
      font-size: clamp(1.9rem, 3.5vw, 2.6rem);
      line-height: 1.15;
      margin-bottom: 0.55rem;
    }

    h1 span {
      color: var(--brand);
    }

    .intro-copy {
      color: var(--muted);
      max-width: 62ch;
    }

    .content-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 280px;
      gap: 1rem;
      align-items: start;
    }

    .inquiry-form {
      width: 100%;
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.15rem;
    }

    .card-heading {
      font-family: "Prata", serif;
      font-size: 1.3rem;
      margin-bottom: 0.3rem;
    }

    .card-subtitle {
      color: var(--muted);
      margin-bottom: 1rem;
    }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
    }

    .form-group {
      margin-bottom: 0.85rem;
    }

    .form-group label {
      display: block;
      font-weight: 700;
      margin-bottom: 0.35rem;
      color: #3f342d;
    }

    .required {
      color: #a63232;
    }

    .form-group input,
    .form-group textarea {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.72rem 0.82rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .form-group input:focus,
    .form-group textarea:focus {
      border-color: #d19b8d;
      box-shadow: 0 0 0 4px rgba(159, 61, 42, 0.08);
    }

    .btn {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.7rem 1rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.18s, opacity 0.18s;
    }

    .btn:hover {
      transform: translateY(-1px);
      opacity: 0.92;
    }

    .success-message,
    .error-message {
      border-radius: 12px;
      padding: 0.7rem 0.8rem;
      margin-bottom: 0.95rem;
      font-weight: 700;
      border: 1px solid var(--line);
      background: #fff;
    }

    .success-message {
      color: #1f7a46;
    }

    .error-message {
      color: #a63232;
    }

    .faq-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1rem;
      display: grid;
      gap: 0.75rem;
    }

    .faq-card h3 {
      font-family: "Prata", serif;
      font-size: 1.08rem;
    }

    .faq-item {
      padding: 0.8rem 0.85rem;
      border-radius: 12px;
      border: 1px solid var(--line);
      background: #fff;
    }

    .faq-item strong {
      display: block;
      margin-bottom: 0.28rem;
      color: #3f342d;
    }

    .faq-item span {
      color: var(--muted);
      font-size: 0.92rem;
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

      .content-grid {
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

      .form-grid {
        grid-template-columns: 1fr;
      }
    }
  </style>

</head>
<body>
<?php require_once __DIR__ . '/../layout/header.php'; ?>
  <main>
    <div class="support-shell">
      <section class="intro-card">
        <h1>Support <span>/ Inquiry</span></h1>
        <p class="intro-copy">Send us your question or issue and our team will review it as soon as possible. If your inquiry is about an order, include the order code for a faster response.</p>
      </section>

      <section class="content-grid">
        <div class="inquiry-form">
          <div class="card-heading">Send an Inquiry</div>
          <div class="card-subtitle">Tell us what you need, and we’ll get back to you with the next step.</div>

          <?php if (!empty($success_message)): ?>
            <p class="success-message"><?php echo htmlspecialchars($success_message); ?></p>
          <?php endif; ?>

          <?php if (!empty($error_message)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error_message); ?></p>
          <?php endif; ?>

          <form action="inquiry.php" method="POST">
            <div class="form-grid">
              <div class="form-group">
                <label for="name">Name <span class="required">*</span></label>
                <input type="text" name="name" id="name" placeholder="Enter your name" value="<?php echo htmlspecialchars($form_data['name']); ?>" <?php echo $is_customer_logged_in ? 'disabled' : 'required'; ?> required>
                <?php if ($is_customer_logged_in): ?>
                  <input type="hidden" name="name" value="<?php echo htmlspecialchars($form_data['name']); ?>">
                <?php endif; ?>
              </div>

              <div class="form-group">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" name="email" id="email" placeholder="Enter your email" value="<?php echo htmlspecialchars($form_data['email']); ?>" <?php echo $is_customer_logged_in ? 'disabled' : 'required'; ?> required>
                <?php if ($is_customer_logged_in): ?>
                  <input type="hidden" name="email" value="<?php echo htmlspecialchars($form_data['email']); ?>">
                <?php endif; ?>
              </div>
            </div>

            <div class="form-grid">
              <div class="form-group">
                <label for="phone">Phone Number</label>
                <input type="text" name="phone" id="phone" placeholder="Enter your phone number" value="<?php echo htmlspecialchars($form_data['phone']); ?>">
              </div>

              <div class="form-group">
                <label for="subject">Subject <span class="required">*</span></label>
                <input type="text" name="subject" id="subject" placeholder="What do you need help with?" value="<?php echo htmlspecialchars($form_data['subject']); ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label for="message">Message <span class="required">*</span></label>
              <textarea name="message" id="message" rows="7" placeholder="Include your order code, product details, or a short explanation of the issue." required><?php echo htmlspecialchars($form_data['message']); ?></textarea>
            </div>

            <button type="submit" class="btn">Submit Inquiry</button>
          </form>
        </div>

        <aside class="faq-card">
          <h3>Before You Send</h3>

          <div class="faq-item">
            <strong>For order issues</strong>
            <span>Add your order code so we can locate the purchase faster.</span>
          </div>

          <div class="faq-item">
            <strong>For product questions</strong>
            <span>Mention the product name, size, or color you’re asking about.</span>
          </div>

          <div class="faq-item">
            <strong>For returns or refunds</strong>
            <span>Include what happened, when it arrived, and what resolution you need.</span>
          </div>

          <div class="faq-item">
            <strong>For account help</strong>
            <span>Tell us what page or step you were on when the issue happened.</span>
          </div>
        </aside>
      </section>
    </div>
  </main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>

