<?php
session_start();
require_once __DIR__ . '/../../admin/auth/mailhog_mailer.php';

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
    } elseif ($password !== $confirm_password) {
        $_SESSION['message'] = "<span style='color: red;'>Password and confirm password do not match.</span>";
    } else {
        $conn = new mysqli('localhost', 'root', '', 'auvishWeb');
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
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $is_active = 1;

                $insert_stmt = $conn->prepare(
                    "INSERT INTO customer (email, password, first_name, last_name, is_active) VALUES (?, ?, ?, ?, ?)"
                );

                if ($insert_stmt) {
                    $insert_stmt->bind_param("ssssi", $email, $hashed_password, $first_name, $last_name, $is_active);

                    if ($insert_stmt->execute()) {
                        $subject = "Your Auvish Closet Account Is Created";
                        $body = "Hello " . $first_name . " " . $last_name . ",\r\n\r\n"
                            . "Your customer account has been created successfully and is now active.\r\n"
                            . "Please go to Manage Profile and update your address details.\r\n\r\n"
                            . "Regards,\r\n"
                            . "Auvish Closet";
                        mailhog_send_email($email, $subject, $body);

                        $_SESSION['message'] = "<span style='color: green;'>Registration successful. You can now log in.</span>";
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

        body.auth-page {
            min-height: 100vh;
            display: grid;
            place-items: center;
            font-family: "Manrope", sans-serif;
            background: radial-gradient(circle at 10% 0%, #fff8f0, var(--bg) 45%);
            color: var(--ink);
            padding: 1.2rem;
        }

        .register-container {
            width: 100%;
            max-width: 430px;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            padding: 1.2rem;
        }

        .brand {
            font-family: "Prata", serif;
            color: var(--brand);
            font-size: 1.5rem;
            letter-spacing: 0.03em;
            margin-bottom: 0.35rem;
            text-align: center;
        }

        h1 {
            font-family: "Prata", serif;
            font-size: 1.45rem;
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

        button:disabled {
            cursor: not-allowed;
            opacity: 0.7;
            transform: none;
        }

        .message {
            margin-top: 0.7rem;
            min-height: 1.2rem;
            text-align: center;
            font-weight: 700;
            font-size: 0.92rem;
            color: #3f342d;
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
<body class="auth-page">

    <div class="register-container">
        <div class="brand">Auvish Closet</div>
        <h1>Create an Account</h1>
        <form method="POST" id="registerForm">
            <div>
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($first_name); ?>" required>
            </div>

            <div>
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($last_name); ?>" required>
            </div>

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>

            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div>
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>

            <button type="submit" id="registerBtn">Register</button>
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
