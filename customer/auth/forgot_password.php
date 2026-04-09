<?php
session_start();
require_once __DIR__ . "/mailhog_mailer.php";
date_default_timezone_set("Asia/Colombo");

$message = "";
$message_class = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");

    if ($email === "") {
        $message = "Email is required.";
        $message_class = "error";
    } else {
        $conn = new mysqli("localhost", "root", "1234", "auvishWeb");
        if ($conn->connect_error) {
            $message = "Database connection failed.";
            $message_class = "error";
        } else {
            $stmt = $conn->prepare("SELECT id, first_name, last_name, is_active FROM customer WHERE email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $customer = $result->fetch_assoc();
                $stmt->close();

                if (!$customer) {
                    $message = "No customer account was found for that email address.";
                    $message_class = "error";
                } elseif ((int)$customer["is_active"] !== 1) {
                    $message = "This customer account is disabled. Please contact support for help.";
                    $message_class = "error";
                } else {
                    $plain_token = bin2hex(random_bytes(32));
                    $token_hash = hash("sha256", $plain_token);
                    $expires_at = date("Y-m-d H:i:s", time() + 3600);

                    $update_stmt = $conn->prepare("UPDATE customer SET reset_token_hash = ?, reset_token_expires_at = ? WHERE id = ?");
                    if ($update_stmt) {
                        $customer_id = (int)$customer["id"];
                        $update_stmt->bind_param("ssi", $token_hash, $expires_at, $customer_id);
                        if ($update_stmt->execute()) {
                            $scheme = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
                            $host = $_SERVER["HTTP_HOST"] ?? "localhost";
                            $base_path = rtrim(dirname($_SERVER["PHP_SELF"]), "\\/");
                            $reset_link = $scheme . "://" . $host . $base_path . "/reset_password.php?token=" . urlencode($plain_token);

                            $full_name = trim(($customer["first_name"] ?? "") . " " . ($customer["last_name"] ?? ""));
                            if ($full_name === "") {
                                $full_name = "Customer";
                            }

                            $subject = "Customer Password Reset Request";
                            $body = "Hello " . $full_name . ",\r\n\r\n"
                                . "We received a request to reset your customer account password.\r\n"
                                . "Use this link within 1 hour:\r\n"
                                . $reset_link . "\r\n\r\n"
                                . "If you did not request this, please ignore this message.\r\n\r\n"
                                . "Auvish Closet";

                            if (mailhog_send_email($email, $subject, $body)) {
                                $message = "A password reset link has been sent to your email address.";
                                $message_class = "success";
                            } else {
                                $message = "Reset token created, but email could not be sent to MailHog.";
                                $message_class = "error";
                            }
                        } else {
                            $message = "Failed to generate reset token.";
                            $message_class = "error";
                        }
                        $update_stmt->close();
                    } else {
                        $message = "Reset feature requires DB columns (see SQL query).";
                        $message_class = "error";
                    }
                }
            } else {
                $message = "Unable to process request.";
                $message_class = "error";
            }

            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Customer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
    <style>
      :root {
        --bg: #f8f4ef;
        --bg-soft: #fff8f0;
        --card: #ffffff;
        --brand: #9f3d2a;
        --brand-deep: #7f2f1e;
        --brand-soft: #f3ddd4;
        --ink: #1e1a17;
        --muted: #6b625b;
        --line: #e8ddd4;
        --button: #9f3d2a;
        --shadow: 0 24px 50px rgba(30, 26, 23, 0.12);
      }

      * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
      }

      body {
        min-height: 100vh;
        display: grid;
        place-items: center;
        font-family: "Manrope", sans-serif;
        background:
          radial-gradient(circle at top right, rgba(159, 61, 42, 0.16), transparent 28%),
          linear-gradient(180deg, var(--bg-soft) 0%, var(--bg) 100%);
        margin: 0;
        padding: 1.4rem;
        color: var(--ink);
      }

      .reset-shell {
        width: 100%;
        max-width: 920px;
        background: var(--card);
        border: 1px solid rgba(30, 26, 23, 0.08);
        border-radius: 34px;
        box-shadow: var(--shadow);
        overflow: hidden;
        display: grid;
        grid-template-columns: 0.82fr 1fr;
      }

      .visual-panel {
        min-height: 460px;
        padding: 1.5rem;
        display: flex;
        align-items: flex-end;
        color: #fff;
        background:
          linear-gradient(180deg, rgba(159, 61, 42, 0.08), rgba(36, 23, 20, 0.8)),
          url('../../Image/forgot-pw-image.jpg') center/cover no-repeat;
      }

      .visual-tag {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.35rem 0.9rem;
        background: rgba(159, 61, 42, 0.95);
        font-size: 0.9rem;
        font-weight: 800;
      }

      .form-panel {
        padding: 1.6rem;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
      }

      .form-shell {
        width: 100%;
        max-width: 430px;
      }

      .eyebrow {
        color: #6a7ea1;
        font-size: 0.98rem;
        font-weight: 700;
        margin-bottom: 0.45rem;
      }

      .title {
        font-size: clamp(1.45rem, 2.4vw, 1.9rem);
        line-height: 1.08;
        margin-bottom: 0.7rem;
        color: #102a43;
        font-weight: 800;
      }

      .intro {
        color: #59708d;
        font-size: 0.94rem;
        line-height: 1.6;
        margin-bottom: 1.2rem;
      }

      .role-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 50px;
        border-radius: 20px;
        border: 1px solid var(--line);
        background: #fff;
        color: #102a43;
        font-weight: 800;
        font-size: 0.94rem;
        margin-bottom: 1.15rem;
      }

      label {
        display: block;
        margin-bottom: 0.6rem;
        font-weight: 800;
        color: #3f342d;
        font-size: 0.96rem;
      }

      input {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 20px;
        padding: 0.9rem 1.05rem;
        background: #fff;
        font-family: inherit;
        font-size: 0.95rem;
        color: var(--ink);
        outline: none;
        transition: border-color 0.18s, box-shadow 0.18s;
      }

      input:focus {
        border-color: rgba(159, 61, 42, 0.55);
        box-shadow: 0 0 0 4px rgba(159, 61, 42, 0.14);
      }

      button,
      .back-link {
        width: 100%;
        min-height: 50px;
        border-radius: 20px;
        font-weight: 800;
        font-size: 0.95rem;
        text-align: center;
        text-decoration: none;
      }

      button {
        margin-top: 1rem;
        border: 0;
        background: var(--button);
        color: #fff;
        font-family: inherit;
        cursor: pointer;
        box-shadow: 0 18px 32px rgba(159, 61, 42, 0.22);
        transition: transform 0.18s, box-shadow 0.18s, background 0.18s;
      }

      button:hover {
        transform: translateY(-1px);
        background: var(--brand-deep);
        box-shadow: 0 22px 38px rgba(127, 47, 30, 0.24);
      }

      .msg {
        margin-top: 0.9rem;
        font-weight: 700;
        border-radius: 16px;
        padding: 0.85rem 1rem;
      }

      .msg.success {
        color: #1f7a46;
        background: #edf9f2;
        border: 1px solid #ccead6;
      }

      .msg.error {
        color: #8a2334;
        background: #fff4f5;
        border: 1px solid #f2c8cf;
      }

      .links {
        margin-top: 1rem;
      }

      .back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--brand);
      }

      @media (max-width: 980px) {
        .reset-shell {
          grid-template-columns: 1fr;
          max-width: 580px;
        }

        .visual-panel {
          min-height: 220px;
        }
      }

      @media (max-width: 640px) {
        body {
          padding: 0.8rem;
        }

        .visual-panel,
        .form-panel {
          padding: 1.4rem;
        }
      }
    </style>
</head>
<body>
  <div class="reset-shell">
    <section class="visual-panel" aria-hidden="true">
      <div class="visual-copy">
        <div class="visual-tag">Recovery flow</div>
      </div>
    </section>

    <section class="form-panel">
      <div class="form-shell">
        <p class="eyebrow">Password reset</p>
        <h1 class="title">Forgot your password?</h1>
        <p class="intro">Enter your registered customer email and we will send a reset link with secure instructions.</p>

        <div class="role-pill" aria-hidden="true">Customer reset</div>

        <form method="POST">
          <label for="email">Registered email address</label>
          <input type="email" id="email" name="email" placeholder="name@gmail.com" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
          <button type="submit">Send reset link</button>
        </form>

        <?php if ($message !== ""): ?>
          <div class="msg <?php echo htmlspecialchars($message_class); ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="links">
          <a class="back-link" href="login.php">Back to login</a>
        </div>
      </div>
    </section>
  </div>
</body>
</html>
