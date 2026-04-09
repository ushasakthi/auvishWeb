<?php
session_start();
date_default_timezone_set("Asia/Colombo");

$message = "";
$message_class = "error";
$token = trim($_GET["token"] ?? "");

if ($token === "") {
    $message = "Invalid or missing verification token.";
} else {
    $conn = new mysqli("localhost", "root", "1234", "auvishWeb");
    if ($conn->connect_error) {
        $message = "Database connection failed.";
    } else {
        $token_hash = hash("sha256", $token);
        $current_datetime = date("Y-m-d H:i:s");

        $stmt = $conn->prepare(
            "SELECT id
             FROM customer
             WHERE email_verification_token_hash = ?
               AND email_verification_expires_at > ?
               AND email_verified_at IS NULL
               AND is_active = 1
             LIMIT 1"
        );

        if ($stmt) {
            $stmt->bind_param("ss", $token_hash, $current_datetime);
            $stmt->execute();
            $result = $stmt->get_result();
            $customer = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($customer) {
                $verified_at = date("Y-m-d H:i:s");
                $update_stmt = $conn->prepare(
                    "UPDATE customer
                     SET email_verified_at = ?, email_verification_token_hash = NULL, email_verification_expires_at = NULL
                     WHERE id = ?"
                );

                if ($update_stmt) {
                    $customer_id = (int) $customer["id"];
                    $update_stmt->bind_param("si", $verified_at, $customer_id);
                    if ($update_stmt->execute()) {
                        $message = "Email verified successfully. You can now log in.";
                        $message_class = "success";
                    } else {
                        $message = "Failed to verify your email.";
                    }
                    $update_stmt->close();
                } else {
                    $message = "Unable to prepare verification update.";
                }
            } else {
                $message = "Verification link is invalid, expired, or already used.";
            }
        } else {
            $message = "Verification feature requires DB columns (see SQL query).";
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email | Customer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
    <style>
      :root {
        --bg: #f8f4ef;
        --bg-soft: #fff8f0;
        --card: #ffffff;
        --brand: #9f3d2a;
        --ink: #1e1a17;
        --line: #e8ddd4;
        --shadow: 0 24px 50px rgba(30, 26, 23, 0.12);
      }
      * { box-sizing: border-box; margin: 0; padding: 0; }
      body {
        min-height: 100vh;
        display: grid;
        place-items: center;
        font-family: "Manrope", sans-serif;
        background: radial-gradient(circle at top right, rgba(159, 61, 42, 0.16), transparent 28%), linear-gradient(180deg, var(--bg-soft) 0%, var(--bg) 100%);
        padding: 1.4rem;
        color: var(--ink);
      }
      .shell {
        width: 100%;
        max-width: 560px;
        background: var(--card);
        border: 1px solid rgba(30, 26, 23, 0.08);
        border-radius: 28px;
        box-shadow: var(--shadow);
        padding: 1.8rem;
        text-align: center;
      }
      .title {
        font-family: "Prata", serif;
        font-size: clamp(1.4rem, 2.5vw, 2rem);
        margin-bottom: 0.8rem;
      }
      .msg {
        border-radius: 16px;
        padding: 0.95rem 1rem;
        font-weight: 700;
        margin-bottom: 1rem;
      }
      .msg.success { color: #1f7a46; background: #edf9f2; border: 1px solid #ccead6; }
      .msg.error { color: #8a2334; background: #fff4f5; border: 1px solid #f2c8cf; }
      .back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 48px;
        padding: 0 1.1rem;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--brand);
        text-decoration: none;
        font-weight: 800;
      }
    </style>
</head>
<body>
  <div class="shell">
    <h1 class="title">Customer Email Verification</h1>
    <div class="msg <?php echo htmlspecialchars($message_class); ?>"><?php echo htmlspecialchars($message); ?></div>
    <a class="back-link" href="login.php">Back to login</a>
  </div>
</body>
</html>
