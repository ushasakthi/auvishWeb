<?php
session_start();

if (!empty($_SESSION["admin_user_id"])) {
    header("Location: ../dashboard/index.php");
    exit;
}

$message = "";
$message_class = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $message = "Email and password are required.";
        $message_class = "error";
    } else {
        $conn = new mysqli("localhost", "root", "", "auvishWeb");
        if ($conn->connect_error) {
            $message = "Database connection failed.";
            $message_class = "error";
        } else {
            $stmt = $conn->prepare("SELECT id, role_id, email, password, first_name, last_name, is_active FROM system_users WHERE email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();

                if ($user && (int)$user["is_active"] !== 1) {
                    $message = "Account disabled. Contact admin";
                    $message_class = "error";
                } elseif ($user && password_verify($password, $user["password"])) {
                    $_SESSION["admin_user_id"] = (int)$user["id"];
                    $_SESSION["admin_role_id"] = (int)$user["role_id"];
                    $_SESSION["admin_email"] = $user["email"];
                    $_SESSION["admin_name"] = trim(($user["first_name"] ?? "") . " " . ($user["last_name"] ?? ""));
                    header("Location: ../dashboard/index.php");
                    exit;
                } else {
                    $message = "Invalid credentials.";
                    $message_class = "error";
                }
            } else {
                $message = "Login query failed.";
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
    <title>Admin Login | Auvish Closet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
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
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: "Manrope", sans-serif;
            background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%);
            color: var(--ink);
            padding: 1.2rem;
      }

      .login-container {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            padding: 1.2rem;
            width: 100%;
            max-width: 430px;
      }

      .brand {
            font-family: "Prata", serif;
            color: var(--brand);
            font-size: 1.5rem;
            letter-spacing: 0.03em;
            text-align: center;
            margin-bottom: 0.25rem;
      }

      .admin-badge {
            display: inline-block;
            background: var(--brand-soft);
            color: var(--brand);
            border-radius: 999px;
            padding: 0.2rem 0.6rem;
            font-size: 0.76rem;
            font-weight: 800;
            margin: 0 auto 0.75rem;
            text-align: center;
      }

      h1 {
            font-family: "Prata", serif;
            font-size: 1.4rem;
            margin-bottom: 1rem;
            text-align: center;
      }

      form {
            display: grid;
            gap: 0.75rem;
      }

      label {
            font-weight: 700;
            color: #3f342d;
            font-size: 0.92rem;
            margin-bottom: 0.15rem;
            display: block;
      }

      input[type="email"],
      input[type="password"] {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 0.62rem 0.75rem;
            font-size: 0.93rem;
            background: #fff;
            outline: none;
            font-family: inherit;
      }

      button {
            border: 0;
            border-radius: 10px;
            background: var(--brand);
            color: #fff;
            padding: 0.6rem 1rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 0.3rem;
            transition: transform 0.18s, opacity 0.18s;
      }

      button:hover {
            transform: translateY(-1px);
            opacity: 0.92;
      }

      p.message {
            margin-top: 0.7rem;
            min-height: 1.2rem;
            text-align: center;
            font-weight: 700;
            font-size: 0.92rem;
      }

      .message.error {
            color: #b00020;
            background: #fde8ec;
            border: 1px solid #f5c2cc;
            border-radius: 8px;
            padding: 0.5rem 0.65rem;
      }

      .auth-links {
            margin-top: 0.8rem;
            text-align: center;
            color: var(--muted);
            font-size: 0.9rem;
      }

      .auth-links a {
            color: var(--brand);
            font-weight: 700;
            text-decoration: none;
      }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="brand">Auvish Closet</div>
        <div style="text-align:center;"><span class="admin-badge">ADMIN PANEL</span></div>
        <h1>Admin Login</h1>
        <form method="POST">
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <button type="submit">Login</button>
        </form>

        <?php if ($message !== ""): ?>
            <p class="message <?php echo htmlspecialchars($message_class); ?>" id="message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>
        <p class="auth-links"><a href="forgot_password.php">Forgot password?</a></p>
        <p class="auth-links"><a href="../../customer/home-page/Home.php">Back to store</a></p>
    </div>

    <script>
        const messageElement = document.getElementById('message');
        if (messageElement && messageElement.textContent.trim() !== '') {
            setTimeout(() => {
                messageElement.style.display = 'none';
            }, 4000);
        }
    </script>

</body>
</html>
