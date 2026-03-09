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
        $conn = new mysqli("localhost", "root", "", "auvishWeb");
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

                if ($customer && (int)$customer["is_active"] === 1) {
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
                                $message = "If the account exists and is active, a reset link has been sent.";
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
                } else {
                    $message = "If the account exists and is active, a reset link has been sent.";
                    $message_class = "success";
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
      * { box-sizing: border-box; }
      body {
        min-height: 100vh;
        display: grid;
        place-items: center;
        font-family: "Manrope", sans-serif;
        background: radial-gradient(circle at 10% 0%, #fff8f0, #f8f4ef 45%);
        margin: 0;
        padding: 1.2rem;
      }
      .box {
        width: 100%;
        max-width: 430px;
        background: #fff;
        border: 1px solid #e8ddd4;
        border-radius: 18px;
        padding: 1.2rem;
      }
      h1 {
        font-family: "Prata", serif;
        font-size: 1.35rem;
        margin: 0 0 1rem;
        text-align: center;
      }
      label {
        display: block;
        margin-bottom: 0.35rem;
        font-weight: 700;
      }
      input {
        width: 100%;
        border: 1px solid #e8ddd4;
        border-radius: 10px;
        padding: 0.62rem 0.75rem;
      }
      button {
        margin-top: 0.8rem;
        border: 0;
        border-radius: 10px;
        background: #9f3d2a;
        color: #fff;
        padding: 0.6rem 1rem;
        font-weight: 700;
        width: 100%;
      }
      .msg { margin-top: 0.8rem; text-align: center; font-weight: 700; }
      .msg.success { color: #1f7a46; }
      .msg.error { color: #a63232; }
      .links { margin-top: 0.8rem; text-align: center; }
      .links a { color: #9f3d2a; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
  <div class="box">
    <h1>Forgot Password</h1>
    <form method="POST">
      <label for="email">Customer Email</label>
      <input type="email" id="email" name="email" required>
      <button type="submit">Send Reset Link</button>
    </form>
    <?php if ($message !== ""): ?>
      <div class="msg <?php echo htmlspecialchars($message_class); ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <div class="links"><a href="login.php">Back to login</a></div>
  </div>
</body>
</html>
