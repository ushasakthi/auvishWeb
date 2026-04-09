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
        $conn = new mysqli("localhost", "root", "1234", "auvishWeb");
        if ($conn->connect_error) {
            $message = "Database connection failed.";
            $message_class = "error";
        } else {
            $stmt = $conn->prepare("SELECT id, role_id, email, password, first_name, last_name, is_active, failed_login_attempts, email_verified_at FROM system_users WHERE email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                $stmt->close();

                if ($user && (int)$user["is_active"] !== 1) {
                    $message = "Account disabled. Contact admin";
                    $message_class = "error";
                } elseif ($user && empty($user["email_verified_at"])) {
                    $message = "Please verify your email before signing in.";
                    $message_class = "error";
                } elseif ($user && password_verify($password, $user["password"])) {
                    $reset_attempts_stmt = $conn->prepare("UPDATE system_users SET failed_login_attempts = 0 WHERE id = ?");
                    if ($reset_attempts_stmt) {
                        $user_id = (int)$user["id"];
                        $reset_attempts_stmt->bind_param("i", $user_id);
                        $reset_attempts_stmt->execute();
                        $reset_attempts_stmt->close();
                    }

                    $_SESSION["admin_user_id"] = (int)$user["id"];
                    $_SESSION["admin_role_id"] = (int)$user["role_id"];
                    $_SESSION["admin_email"] = $user["email"];
                    $_SESSION["admin_name"] = trim(($user["first_name"] ?? "") . " " . ($user["last_name"] ?? ""));
                    header("Location: ../dashboard/index.php");
                    exit;
                } else {
                    if ($user) {
                        $failed_attempts = ((int)($user["failed_login_attempts"] ?? 0)) + 1;

                        if ($failed_attempts >= 3) {
                            $disable_stmt = $conn->prepare("UPDATE system_users SET failed_login_attempts = ?, is_active = 0 WHERE id = ?");
                            if ($disable_stmt) {
                                $user_id = (int)$user["id"];
                                $disable_stmt->bind_param("ii", $failed_attempts, $user_id);
                                $disable_stmt->execute();
                                $disable_stmt->close();
                            }
                            $message = "Account disabled after 3 failed login attempts. Contact admin.";
                        } else {
                            $attempt_stmt = $conn->prepare("UPDATE system_users SET failed_login_attempts = ? WHERE id = ?");
                            if ($attempt_stmt) {
                                $user_id = (int)$user["id"];
                                $attempt_stmt->bind_param("ii", $failed_attempts, $user_id);
                                $attempt_stmt->execute();
                                $attempt_stmt->close();
                            }
                            $message = "Invalid credentials.";
                        }
                    } else {
                        $message = "Invalid credentials.";
                    }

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
            font-family: "Manrope", sans-serif;
            background:
                radial-gradient(circle at top right, rgba(159, 61, 42, 0.16), transparent 28%),
                linear-gradient(180deg, var(--bg-soft) 0%, var(--bg) 100%);
            color: var(--ink);
            padding: 1.4rem;
            display: grid;
            place-items: center;
        }

        .login-container {
            background: var(--card);
            border: 1px solid rgba(30, 26, 23, 0.08);
            border-radius: 34px;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 1060px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 0.95fr 1fr;
        }

        .visual-panel {
            position: relative;
            min-height: 540px;
            padding: 1.6rem;
            color: #ffffff;
            background:
                linear-gradient(180deg, rgba(159, 61, 42, 0.08), rgba(36, 23, 20, 0.8)),
                url('../../Image/login-image') center/cover no-repeat;
            display: flex;
            align-items: flex-end;
        }

        .visual-copy {
            max-width: 580px;
        }

        .visual-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: rgba(159, 61, 42, 0.95);
            color: #ffffff;
            border-radius: 999px;
            padding: 0.35rem 0.9rem;
            font-size: 0.9rem;
            font-weight: 800;
        }

        .form-panel {
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
        }

        .form-shell {
            width: 100%;
            max-width: 480px;
        }

        .top-row {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            margin-bottom: 1.7rem;
        }

        .welcome {
            color: var(--muted);
            font-size: 0.97rem;
            font-weight: 600;
            margin-bottom: 0.35rem;
        }

        .title {
            font-size: clamp(1.65rem, 2.8vw, 2.25rem);
            line-height: 1.05;
            color: var(--ink);
            font-weight: 800;
        }

        form {
            display: grid;
            gap: 1.2rem;
        }

        label {
            font-weight: 800;
            color: #3f342d;
            font-size: 0.96rem;
            margin-bottom: 0.55rem;
            display: block;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 1rem 1.2rem;
            font-size: 0.98rem;
            background: #ffffff;
            color: var(--ink);
            outline: none;
            font-family: inherit;
            transition: border-color 0.18s, box-shadow 0.18s;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: rgba(159, 61, 42, 0.55);
            box-shadow: 0 0 0 4px rgba(159, 61, 42, 0.14);
        }

        .form-meta {
            display: flex;
            justify-content: flex-end;
            margin-top: -0.15rem;
        }

        .form-meta a,
        .auth-links a {
            color: var(--brand);
            text-decoration: none;
            font-weight: 800;
        }

        button {
            border: 0;
            border-radius: 20px;
            background: var(--button);
            color: #ffffff;
            padding: 1.05rem 1.2rem;
            font-weight: 800;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 0.15rem;
            transition: transform 0.18s, box-shadow 0.18s;
            box-shadow: 0 18px 32px rgba(159, 61, 42, 0.22);
        }

        button:hover {
            transform: translateY(-1px);
            background: var(--brand-deep);
            box-shadow: 0 22px 38px rgba(127, 47, 30, 0.24);
        }

        p.message {
            margin-top: 1rem;
            min-height: 1.2rem;
            font-weight: 700;
            font-size: 0.92rem;
        }

        .message.error {
            color: #8a2334;
            background: #fff4f5;
            border: 1px solid #f2c8cf;
            border-radius: 16px;
            padding: 0.8rem 1rem;
        }

        .message.success {
            color: #1f7a46;
            background: #edf9f2;
            border: 1px solid #ccead6;
            border-radius: 16px;
            padding: 0.8rem 1rem;
        }

        .auth-links {
            margin-top: 1rem;
            color: var(--muted);
            font-size: 0.95rem;
        }

        @media (max-width: 980px) {
            .login-container {
                grid-template-columns: 1fr;
                max-width: 640px;
            }

            .visual-panel {
                min-height: 280px;
            }
        }

        @media (max-width: 640px) {
            body {
                padding: 0.8rem;
            }

            .form-panel,
            .visual-panel {
                padding: 1.4rem;
            }

            .top-row,
            .form-meta,
            .auth-links {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <section class="visual-panel" aria-hidden="true">
            <div class="visual-copy">
                <div class="visual-tag">Admin panel</div>
            </div>
        </section>

        <section class="form-panel">
            <div class="form-shell">
                <div class="top-row">
                    <div>
                        <p class="welcome">Welcome back</p>
                        <h2 class="title">Sign In</h2>
                    </div>
                </div>

                <form method="POST">
                    <div>
                        <label for="email">Admin email</label>
                        <input type="email" id="email" name="email" placeholder="admin@gmail.com" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                    </div>

                    <div>
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                    </div>

                    <div class="form-meta">
                        <a href="forgot_password.php">Forgot password?</a>
                    </div>

                    <button type="submit">Sign in to Dashboard</button>
                </form>

                <?php if ($message !== ""): ?>
                    <p class="message <?php echo htmlspecialchars($message_class); ?>" id="message"><?php echo htmlspecialchars($message); ?></p>
                <?php endif; ?>

                <p class="auth-links"><a href="../../customer/home-page/Home.php">Back to store</a></p>
            </div>
        </section>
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
