<?php
session_start();
require_once __DIR__ . '/../../admin/auth/mailhog_mailer.php';
require_once __DIR__ . '/../../shared/password_strength.php';
require_once __DIR__ . '/../../shared/account_verification.php';

$first_name = '';
$last_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($first_name === '' || $last_name === '' || $email === '' || $password === '' || $confirm_password === '') {
        $_SESSION['message'] = "<span style='color: red;'>All fields are required.</span>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message'] = "<span style='color: red;'>Please enter a valid email address.</span>";
    } elseif (password_strength_error($password) !== '') {
        $_SESSION['message'] = "<span style='color: red;'>" . htmlspecialchars(password_strength_error($password), ENT_QUOTES, 'UTF-8') . "</span>";
    } elseif ($password !== $confirm_password) {
        $_SESSION['message'] = "<span style='color: red;'>Password and confirm password do not match.</span>";
    } else {
        $conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;
        if ($conn->connect_error) {
            die('Connection failed: ' . $conn->connect_error);
        }

        $check_stmt = $conn->prepare("SELECT id FROM customer WHERE email = ? LIMIT 1");
        if (!$check_stmt) {
            $_SESSION['message'] = "<span style='color: red;'>Unable to process registration right now.</span>";
        } else {
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            $check_stmt->store_result();

            if ($check_stmt->num_rows > 0) {
                $_SESSION['message'] = "<span style='color: red;'>This email is already registered.</span>";
            } else {
                $verification_payload = build_email_verification_payload();
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $is_active = 1;

                $insert_stmt = $conn->prepare(
                    "INSERT INTO customer (
                        email,
                        password,
                        first_name,
                        last_name,
                        is_active,
                        email_verification_token_hash,
                        email_verification_expires_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                if ($insert_stmt) {
                    $insert_stmt->bind_param(
                        "ssssiss",
                        $email,
                        $hashed_password,
                        $first_name,
                        $last_name,
                        $is_active,
                        $verification_payload['token_hash'],
                        $verification_payload['expires_at']
                    );

                    if ($insert_stmt->execute()) {
                        $verification_link = build_auth_absolute_url(
                            '/auvishWeb/customer/auth/verify_email.php?token=' . urlencode($verification_payload['plain_token'])
                        );
                        mailhog_send_customer_verification_email($email, trim($first_name . ' ' . $last_name), $verification_link);

                        $_SESSION['message'] = "<span style='color: green;'>Registration successful. Please verify your email before logging in.</span>";
                        header('Location: login.php');
                        exit;
                    } else {
                        $_SESSION['message'] = "<span style='color: red;'>Registration failed. Please try again.</span>";
                    }
                    $insert_stmt->close();
                } else {
                    $_SESSION['message'] = "<span style='color: red;'>Unable to process registration right now.</span>";
                }
            }
            $check_stmt->close();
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
    <title>Register | Auvish Closet</title>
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
            --button: #241714;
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

        .register-container {
            width: 100%;
            max-width: 980px;
            background: var(--card);
            border: 1px solid rgba(30, 26, 23, 0.08);
            border-radius: 34px;
            box-shadow: var(--shadow);
            overflow: hidden;
            display: grid;
            grid-template-columns: 0.84fr 1fr;
        }

        .visual-panel {
            min-height: 620px;
            padding: 1.4rem;
            display: flex;
            align-items: flex-end;
            color: #fff;
            background:
                linear-gradient(180deg, rgba(159, 61, 42, 0.04), rgba(22, 17, 15, 0.72)),
                url('../../Image/customer-login-image.jpg') center/cover no-repeat;
        }

        .visual-tag {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            padding: 0.35rem 0.9rem;
            background: rgba(130, 81, 108, 0.88);
            font-size: 0.88rem;
            font-weight: 800;
        }

        .form-panel {
            padding: 1.45rem;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
        }

        .form-shell {
            width: 100%;
            max-width: 450px;
        }

        .title {
            font-size: clamp(1.2rem, 1.8vw, 1.55rem);
            line-height: 1.08;
            margin-bottom: 0.5rem;
            color: #102a43;
            font-weight: 800;
        }

        .intro {
            color: #59708d;
            font-size: 0.96rem;
            line-height: 1.6;
            margin-bottom: 0.95rem;
        }

        form {
            display: grid;
            gap: 0.8rem;
        }

        .two-col {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        label {
            font-weight: 800;
            color: #3f342d;
            font-size: 0.95rem;
            margin-bottom: 0.35rem;
            display: block;
        }

        input {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 20px;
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

        button {
            border: 0;
            border-radius: 20px;
            background: var(--brand);
            color: #fff;
            padding: 0.95rem 1.1rem;
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            margin-top: 0.1rem;
            transition: transform 0.18s, box-shadow 0.18s;
            box-shadow: 0 18px 32px rgba(159, 61, 42, 0.22);
        }

        button:hover {
            transform: translateY(-1px);
            background: var(--brand-deep);
            box-shadow: 0 22px 38px rgba(127, 47, 30, 0.24);
        }

        button:disabled {
            cursor: not-allowed;
            opacity: 0.7;
            transform: none;
        }

        .message {
            margin-top: 0.65rem;
            min-height: 1.2rem;
            font-weight: 700;
            font-size: 0.92rem;
            color: #3f342d;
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
            margin-top: 0.2rem;
            color: var(--muted);
            font-size: 0.95rem;
            text-align: center;
            border: 1px solid var(--line);
            border-radius: 20px;
            min-height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
        }

        .auth-links a {
            color: var(--brand);
            font-weight: 800;
            text-decoration: none;
        }

        .password-hint {
            margin-top: 0.4rem;
            color: #59708d;
            font-size: 0.84rem;
            line-height: 1.45;
        }

        @media (max-width: 980px) {
            .register-container {
                grid-template-columns: 1fr;
                max-width: 560px;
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

            .two-col {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="auth-page">

    <div class="register-container">
        <section class="visual-panel" aria-hidden="true">
            <div class="visual-copy">
                <div class="visual-tag">New account</div>
            </div>
        </section>

        <section class="form-panel">
            <div class="form-shell">
                <h1 class="title">Create customer account</h1>
                <p class="intro">Register with a valid email to shop, save wishlists, track orders, and receive offers.</p>

                <form method="POST" id="registerForm">
                    <div class="two-col">
                        <div>
                            <label for="first_name">First name</label>
                            <input type="text" id="first_name" name="first_name" placeholder="First name" value="<?php echo htmlspecialchars($first_name); ?>" required>
                        </div>

                        <div>
                            <label for="last_name">Last name</label>
                            <input type="text" id="last_name" name="last_name" placeholder="Last name" value="<?php echo htmlspecialchars($last_name); ?>" required>
                        </div>
                    </div>

                    <div>
                        <label for="email">Email address</label>
                        <input type="email" id="email" name="email" placeholder="hello@email.com" value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>

                    <div>
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create password"
                            minlength="8"
                            pattern="<?php echo htmlspecialchars(password_strength_html_pattern()); ?>"
                            title="<?php echo htmlspecialchars(password_strength_requirements_text()); ?>"
                            required
                        >
                        <div class="password-hint"><?php echo htmlspecialchars(password_strength_requirements_text()); ?></div>
                    </div>

                    <div>
                        <label for="confirm_password">Confirm password</label>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter password"
                            minlength="8"
                            pattern="<?php echo htmlspecialchars(password_strength_html_pattern()); ?>"
                            title="<?php echo htmlspecialchars(password_strength_requirements_text()); ?>"
                            required
                        >
                    </div>

                    <button type="submit" id="registerBtn">Create account</button>
                </form>

                <p class="message">
                    <?php
                    if (isset($_SESSION['message'])) {
                        echo $_SESSION['message'];
                        unset($_SESSION['message']);
                    }
                    ?>
                </p>
                <p class="auth-links">Already have an account? <a href="login.php">Login</a></p>
            </div>
        </section>
    </div>

    <script>
        const registerForm = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');

        if (registerForm && registerBtn) {
            registerForm.addEventListener('submit', function () {
                registerBtn.disabled = true;
                registerBtn.textContent = 'Saving...';
            });
        }
    </script>

</body>
</html>
