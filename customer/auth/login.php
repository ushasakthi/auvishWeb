<?php
session_start();

$redirect_target = trim((string) ($_GET['redirect'] ?? $_POST['redirect'] ?? ''));
if ($redirect_target === '' || strpos($redirect_target, '/customer/') === false) {
    $redirect_target = '../home-page/Home.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

  
    $conn = new mysqli('localhost', 'root', '', 'auvishWeb');
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }   
    $stmt = $conn->prepare("SELECT id, email, password, first_name, last_name, is_active FROM customer WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer = $result ? $result->fetch_assoc() : null;

    if ($customer) {
        if ((int) $customer['is_active'] !== 1) {
            $_SESSION['message'] = "<span style='color: red;'>Account disabled. Contact admin.</span>";
        } elseif (password_verify($password, $customer['password'])) {
            $_SESSION['message'] = "<span style='color: green;'>Login successful!</span>";
            $_SESSION['logged_in'] = true;
            $_SESSION['customer_id'] = (int) $customer['id'];
            $_SESSION['customer_email'] = $customer['email'];
            $_SESSION['customer_first_name'] = $customer['first_name'] ?? '';
            $_SESSION['customer_last_name'] = $customer['last_name'] ?? '';
            header("Location: " . $redirect_target);
            exit();
        } else {
            $_SESSION['message'] = "<span style='color: red;'>Incorrect email or password.</span>";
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

        .login-container {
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

        .message {
            margin-top: 0.7rem;
            min-height: 1.2rem;
            text-align: center;
            font-weight: 700;
            font-size: 0.92rem;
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
    <div class="login-container">
        <div class="brand">Auvish Closet</div>
        <h1>Login to Your Account</h1>
        <form method="POST">
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect_target); ?>">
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

       
        <p class="message" id="message">
            <?php 
            if (isset($_SESSION['message'])) {
                echo $_SESSION['message']; 
                unset($_SESSION['message']); 
            }
            ?>
        </p>
        <p class="auth-links"><a href="forgot_password.php">Forgot password?</a></p>
        <p class="auth-links">New here? <a href="Registration.php">Create an account</a></p>
    </div>

    <script>
     
        const messageElement = document.getElementById('message');
        if (messageElement && messageElement.innerHTML.trim() !== '') {
            setTimeout(() => {
                messageElement.innerHTML = ''; 
            }, 3000); 
        }
    </script>
</body>
</html>
