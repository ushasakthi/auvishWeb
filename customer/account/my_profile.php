<?php
session_start();

if (empty($_SESSION['logged_in']) || empty($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$customer_id = (int) $_SESSION['customer_id'];
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

    if ($first_name === '' || $last_name === '') {
        $message = 'First name and last name are required.';
        $message_type = 'error';
    } else {
        $existing_stmt = $conn->prepare("SELECT email FROM customer WHERE id = ? LIMIT 1");
        $existing_email = '';
        if ($existing_stmt) {
            $existing_stmt->bind_param("i", $customer_id);
            $existing_stmt->execute();
            $existing_result = $existing_stmt->get_result();
            $existing_customer = $existing_result ? $existing_result->fetch_assoc() : null;
            $existing_email = trim((string)($existing_customer['email'] ?? ''));
            $existing_stmt->close();
        }

        if ($existing_email === '') {
            $message = 'Unable to load your email address right now.';
            $message_type = 'error';
        } else {
            $update_stmt = $conn->prepare(
                "UPDATE customer 
                 SET first_name = ?, last_name = ?, email = ?, phone = ?, address_line1 = ?, address_line2 = ?, city = ?, postal_code = ?, country = ?
                 WHERE id = ?"
            );
            $update_stmt->bind_param(
                "sssssssssi",
                $first_name,
                $last_name,
                $existing_email,
                $phone,
                $address_line1,
                $address_line2,
                $city,
                $postal_code,
                $country,
                $customer_id
            );

            if ($update_stmt->execute()) {
                $_SESSION['customer_first_name'] = $first_name;
                $_SESSION['customer_last_name'] = $last_name;
                $_SESSION['customer_email'] = $existing_email;
                $message = 'Profile updated successfully.';
                $message_type = 'success';
            } else {
                $message = 'Unable to update profile right now. Please try again.';
                $message_type = 'error';
            }

            $update_stmt->close();
        }
    }
}

$stmt = $conn->prepare(
    "SELECT first_name, last_name, email, phone, address_line1, address_line2, city, postal_code, country 
     FROM customer 
     WHERE id = ? LIMIT 1"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$profile = $result ? $result->fetch_assoc() : null;
$stmt->close();
$conn->close();

if (!$profile) {
    session_unset();
    session_destroy();
    header('Location: ../auth/login.php');
    exit();
}

$customer_active_page = '';
$show_customer_auth_links = false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Profile | Auvish Closet</title>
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
      padding: 1.5rem 5vw 2rem;
    }

    .profile-card {
      background: var(--card);
      border: 1px solid var(--line);
      border-radius: 18px;
      box-shadow: var(--shadow);
      padding: 1.3rem;
      max-width: 980px;
      margin: 0 auto;
    }

    .profile-title {
      font-family: "Prata", serif;
      font-size: clamp(1.45rem, 2.8vw, 2rem);
      margin-bottom: 0.3rem;
    }

    .profile-subtitle {
      color: var(--muted);
      margin-bottom: 1rem;
    }

    .message {
      border-radius: 10px;
      padding: 0.6rem 0.75rem;
      margin-bottom: 0.95rem;
      font-weight: 700;
      font-size: 0.92rem;
    }

    .message.success {
      background: #e8f8ef;
      color: #1f7a46;
      border: 1px solid #b9e6cb;
    }

    .message.error {
      background: #fdecec;
      color: #a63232;
      border: 1px solid #f4c1c1;
    }

    .profile-form {
      display: grid;
      gap: 0.95rem;
    }

    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.85rem;
    }

    .field {
      display: flex;
      flex-direction: column;
      gap: 0.3rem;
    }

    .field.full {
      grid-column: span 2;
    }

    label {
      font-size: 0.9rem;
      font-weight: 700;
      color: #3f342d;
    }

    input {
      width: 100%;
      border: 1px solid var(--line);
      border-radius: 10px;
      padding: 0.62rem 0.75rem;
      font-size: 0.93rem;
      background: #fff;
      outline: none;
      font-family: inherit;
    }

    input[readonly] {
      background: #f5f1ed;
      color: #6b625b;
    }

    .btn {
      border: 0;
      border-radius: 10px;
      background: var(--brand);
      color: #fff;
      padding: 0.62rem 1rem;
      font-weight: 700;
      cursor: pointer;
      width: fit-content;
      transition: transform 0.18s, opacity 0.18s;
    }

    .btn:hover {
      transform: translateY(-1px);
      opacity: 0.92;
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

      .form-grid {
        grid-template-columns: 1fr;
      }

      .field.full {
        grid-column: span 1;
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
  <?php require_once __DIR__ . '/../layout/header.php'; ?>

  <main>
    <section class="profile-card">
      <h1 class="profile-title">Manage Profile</h1>
      <p class="profile-subtitle">Update your account and address details.</p>

      <?php if ($message !== ''): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>

      <form method="POST" class="profile-form">
        <div class="form-grid">
          <div class="field">
            <label for="first_name">First Name *</label>
            <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($profile['first_name'] ?? ''); ?>" required>
          </div>

          <div class="field">
            <label for="last_name">Last Name *</label>
            <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($profile['last_name'] ?? ''); ?>" required>
          </div>

          <div class="field">
            <label for="email">Email *</label>
            <input type="email" id="email" name="email_display" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" readonly>
          </div>

          <div class="field">
            <label for="phone">Phone</label>
            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>">
          </div>

          <div class="field full">
            <label for="address_line1">Address Line 1</label>
            <input type="text" id="address_line1" name="address_line1" value="<?php echo htmlspecialchars($profile['address_line1'] ?? ''); ?>">
          </div>

          <div class="field full">
            <label for="address_line2">Address Line 2</label>
            <input type="text" id="address_line2" name="address_line2" value="<?php echo htmlspecialchars($profile['address_line2'] ?? ''); ?>">
          </div>

          <div class="field">
            <label for="city">City</label>
            <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($profile['city'] ?? ''); ?>">
          </div>

          <div class="field">
            <label for="postal_code">Postal Code</label>
            <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($profile['postal_code'] ?? ''); ?>">
          </div>

          <div class="field">
            <label for="country">Country</label>
            <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($profile['country'] ?? ''); ?>">
          </div>
        </div>

        <button type="submit" class="btn">Update Profile</button>
      </form>
    </section>
  </main>

  <?php require_once __DIR__ . '/../layout/footer.php'; ?>
</body>
</html>
