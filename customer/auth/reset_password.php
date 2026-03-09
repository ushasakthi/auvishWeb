<?php
session_start();
date_default_timezone_set("Asia/Colombo");

$message = "";
$message_class = "";
$token = trim($_GET["token"] ?? $_POST["token"] ?? "");

if ($token === "") {
    $message = "Invalid or missing reset token.";
    $message_class = "error";
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && $token !== "") {
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($password === "" || $confirm_password === "") {
        $message = "Password and confirm password are required.";
        $message_class = "error";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
        $message_class = "error";
    } else {
        $token_hash = hash("sha256", $token);
        $current_datetime = date("Y-m-d H:i:s");

        $conn = new mysqli("localhost", "root", "", "auvishWeb");
        if ($conn->connect_error) {
            $message = "Database connection failed.";
            $message_class = "error";
        } else {
            $stmt = $conn->prepare("SELECT id FROM customer WHERE reset_token_hash = ? AND reset_token_expires_at > ? AND is_active = 1 LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("ss", $token_hash, $current_datetime);
                $stmt->execute();
                $result = $stmt->get_result();
                $customer = $result->fetch_assoc();
                $stmt->close();

                if ($customer) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $update_stmt = $conn->prepare("UPDATE customer SET password = ?, reset_token_hash = NULL, reset_token_expires_at = NULL WHERE id = ?");
                    if ($update_stmt) {
                        $customer_id = (int)$customer["id"];
                        $update_stmt->bind_param("si", $hashed_password, $customer_id);
                        if ($update_stmt->execute()) {
                            $message = "Password reset successful. You can now log in.";
                            $message_class = "success";
                        } else {
                            $message = "Failed to reset password.";
                            $message_class = "error";
                        }
                        $update_stmt->close();
                    } else {
                        $message = "Unable to prepare password update.";
                        $message_class = "error";
                    }
                } else {
                    $message = "Token is invalid or expired.";
                    $message_class = "error";
                }
            } else {
                $message = "Reset feature requires DB columns (see SQL query).";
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
    <title>Reset Password | Customer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
    <style>
      * {
        box-sizing: border-box;
      }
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
        margin-bottom: 0.7rem;
      }
      input[type="hidden"] {
        display: none;
      }
      button {
        margin-top: 0.2rem;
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
    <h1>Reset Password</h1>

    <?php if ($message_class !== "success"): ?>
      <form method="POST">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
        <label for="password">New Password</label>
        <input type="password" id="password" name="password" required>

        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" required>

        <button type="submit">Reset Password</button>
      </form>
    <?php endif; ?>

    <?php if ($message !== ""): ?>
      <div class="msg <?php echo htmlspecialchars($message_class); ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="links"><a href="login.php">Back to login</a></div>
  </div>
</body>
</html>
