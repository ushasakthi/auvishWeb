<?php
session_start();

function customer_safe_redirect_target($target): string
{
    $target = trim((string) $target);
    if ($target === '') {
        return '../home-page/Home.php';
    }

    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
        return '../home-page/Home.php';
    }

    $path = (string) ($parts['path'] ?? '');
    $allowedPrefixes = array(
        '/auvishWeb/customer/',
        '/customer/',
        '../',
        './',
    );

    $isAllowed = false;
    foreach ($allowedPrefixes as $prefix) {
        if ($path !== '' && strpos($path, $prefix) === 0) {
            $isAllowed = true;
            break;
        }
    }

    if ($isAllowed && strpos($path, '../') === 0) {
        $remainingPath = substr($path, 3);
        if ($remainingPath === '' || strpos($remainingPath, '..') !== false) {
            return '../home-page/Home.php';
        }
    }

    return $isAllowed ? $target : '../home-page/Home.php';
}

$redirect_target = customer_safe_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }

    $stmt = $conn->prepare("SELECT id, email, password, first_name, last_name, is_active, failed_login_attempts, email_verified_at FROM customer WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result ? $result->fetch_assoc() : null;

    if ($customer) {
        if ((int) $customer['is_active'] !== 1) {
            $_SESSION['message'] = "<span style='color: red;'>Account disabled. Contact admin.</span>";
        } elseif (empty($customer['email_verified_at'])) {
            $_SESSION['message'] = "<span style='color: red;'>Please verify your email before logging in.</span>";
        } elseif (password_verify($password, $customer['password'])) {
            $reset_attempts_stmt = $conn->prepare("UPDATE customer SET failed_login_attempts = 0 WHERE id = ?");
            if ($reset_attempts_stmt) {
                $customer_id = (int) $customer['id'];
                $reset_attempts_stmt->bind_param("i", $customer_id);
                $reset_attempts_stmt->execute();
                $reset_attempts_stmt->close();
            }

            $_SESSION['message'] = "<span style='color: green;'>Login successful!</span>";
            $_SESSION['logged_in'] = true;
            $_SESSION['customer_id'] = (int) $customer['id'];
            $_SESSION['customer_email'] = $customer['email'];
            $_SESSION['customer_first_name'] = $customer['first_name'] ?? '';
            $_SESSION['customer_last_name'] = $customer['last_name'] ?? '';
            header("Location: " . $redirect_target);
            exit();
        } else {
            $failed_attempts = ((int) ($customer['failed_login_attempts'] ?? 0)) + 1;

            if ($failed_attempts >= 3) {
                $disable_stmt = $conn->prepare("UPDATE customer SET failed_login_attempts = ?, is_active = 0 WHERE id = ?");
                if ($disable_stmt) {
                    $customer_id = (int) $customer['id'];
                    $disable_stmt->bind_param("ii", $failed_attempts, $customer_id);
                    $disable_stmt->execute();
                    $disable_stmt->close();
                }
                $_SESSION['message'] = "<span style='color: red;'>Account disabled after 3 failed login attempts. Contact admin.</span>";
            } else {
                $attempt_stmt = $conn->prepare("UPDATE customer SET failed_login_attempts = ? WHERE id = ?");
                if ($attempt_stmt) {
                    $customer_id = (int) $customer['id'];
                    $attempt_stmt->bind_param("ii", $failed_attempts, $customer_id);
                    $attempt_stmt->execute();
                    $attempt_stmt->close();
                }
                $_SESSION['message'] = "<span style='color: red;'>Incorrect email or password.</span>";
            }
        }
    } else {
        $_SESSION['message'] = "<span style='color: red;'>Incorrect email or password.</span>";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Auvish Closet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700;800&family=Prata&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f8f4ef;
            --bg-soft: #fff8f0;
            --ink: #1e1a17;
            --brand: #9f3d2a;
            --brand-deep: #7f2f1e;
            --brand-soft: #f3ddd4;
            --card: #ffffff;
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

        body.auth-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: "Manrope", sans-serif;
            background:
                radial-gradient(circle at top right, rgba(159, 61, 42, 0.16), transparent 28%),
                linear-gradient(180deg, var(--bg-soft) 0%, var(--bg) 100%);
            color: var(--ink);
            padding: 1.4rem;
        }

        .login-container {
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
                linear-gradient(180deg, rgba(159, 61, 42, 0.05), rgba(20, 15, 14, 0.8)),
                url('../../Image/customer-login-image.jpg') center/cover no-repeat;
        }

        .visual-tag {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.38rem 0.95rem;
            background: rgba(159, 61, 42, 0.92);
            font-size: 0.92rem;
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
            color: var(--brand);
            font-size: 0.98rem;
            font-weight: 700;
            margin-bottom: 0.45rem;
        }

        .title {
            font-size: clamp(1.3rem, 2vw, 1.65rem);
            line-height: 1.08;
            margin-bottom: 0.7rem;
            color: var(--ink);
            font-weight: 800;
        }

        .intro {
            color: var(--muted);
            font-size: 0.94rem;
            line-height: 1.6;
            margin-bottom: 1.2rem;
        }

        form {
            display: grid;
            gap: 1.05rem;
        }

        label {
            font-weight: 800;
            color: #3f342d;
            font-size: 0.96rem;
            margin-bottom: 0.55rem;
            display: block;
        }

        input {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 0.9rem 1.05rem;
            font-size: 0.95rem;
            background: #fff;
            outline: none;
            font-family: inherit;
            transition: border-color 0.18s, box-shadow 0.18s;
        }

        input:focus {
            border-color: rgba(159, 61, 42, 0.55);
            box-shadow: 0 0 0 4px rgba(159, 61, 42, 0.14);
        }

        .form-meta {
            display: flex;
            justify-content: flex-end;
            margin-top: -0.1rem;
        }

        button {
            border: 0;
            border-radius: 20px;
            background: var(--button);
            color: #fff;
            padding: 0.95rem 1.1rem;
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            transition: transform 0.18s, box-shadow 0.18s;
            box-shadow: 0 18px 32px rgba(159, 61, 42, 0.22);
        }

        button:hover {
            transform: translateY(-1px);
            background: var(--brand-deep);
            box-shadow: 0 22px 38px rgba(127, 47, 30, 0.24);
        }

        .secondary-link {
            width: 100%;
            min-height: 50px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 20px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--brand);
            font-weight: 800;
            font-size: 0.95rem;
            text-decoration: none;
        }

        .message {
            margin-top: 0.9rem;
            min-height: 1.2rem;
            font-weight: 700;
            font-size: 0.92rem;
        }

        .message span {
            display: block;
            border-radius: 16px;
            padding: 0.85rem 1rem;
        }

        .message span[style*='red'] {
            color: #8a2334 !important;
            background: #fff4f5;
            border: 1px solid #f2c8cf;
        }

        .message span[style*='green'] {
            color: #1f7a46 !important;
            background: #edf9f2;
            border: 1px solid #ccead6;
        }

        .auth-links {
            color: var(--muted);
            font-size: 0.95rem;
        }

        .auth-links a {
            color: var(--brand);
            font-weight: 800;
            text-decoration: none;
        }

        @media (max-width: 980px) {
            .login-container {
                grid-template-columns: 1fr;
                max-width: 580px;
            }

            .visual-panel {
                min-height: 220px;
            }
        }

        @media (max-width: 640px) {
            body.auth-page {
                padding: 0.8rem;
            }

            .visual-panel,
            .form-panel {
                padding: 1.4rem;
            }

            .form-meta {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body class="auth-page">
    <div class="login-container">
        <section class="visual-panel" aria-hidden="true">
            <div class="visual-copy">
                <div class="visual-tag">Customer portal</div>
            </div>
        </section>

        <section class="form-panel">
            <div class="form-shell">
                <p class="eyebrow">New season arrivals</p>
                <h1 class="title">Sign in to shop</h1>
                <p class="intro">Access your wishlist, track orders, and continue your style picks.</p>

                <form method="POST">
                    <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_target); ?>">
                    <div>
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="hello@email.com" value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
                    </div>

                    <div>
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                    </div>

                    <div class="form-meta">
                        <a class="auth-links" href="forgot_password.php">Forgot password?</a>
                    </div>

                    <button type="submit">Login</button>
                    <a class="secondary-link" href="Registration.php">Create account</a>
                </form>

                <p class="message" id="message">
                    <?php 
                    if (isset($_SESSION['message'])) {
                        echo $_SESSION['message']; 
                        unset($_SESSION['message']); 
                    }
                    ?>
                </p>
            </div>
        </section>
    </div>

    <script>
     
        const messageElement = document.getElementById('message');
        if (messageElement && messageElement.innerHTML.trim() !== '') {
            setTimeout(() => {
                messageElement.innerHTML = ''; 
            }, 8000); 
        }
    </script>
</body>
</html>
