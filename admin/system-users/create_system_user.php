<?php
require_once __DIR__ . "/mailhog_mailer.php";
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
require_once __DIR__ . "/../../shared/password_strength.php";
require_once __DIR__ . "/../../shared/account_verification.php";
admin_require_permission("Create System User");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $role_id = (int)($_POST["role_id"] ?? 0);
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $is_active = 1;

    if ($role_id <= 0 || $email === "" || $password === "" || $first_name === "" || $last_name === "") {
        $error_message = "Role, email, password, first name and last name are required.";
    } elseif (password_strength_error($password) !== "") {
        $error_message = password_strength_error($password);
    } else {
        $verification_payload = build_email_verification_payload();
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $insert_stmt = $conn->prepare(
            "INSERT INTO system_users (
                role_id,
                email,
                password,
                first_name,
                last_name,
                phone,
                is_active,
                email_verification_token_hash,
                email_verification_expires_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        if ($insert_stmt) {
            $insert_stmt->bind_param(
                "isssssiss",
                $role_id,
                $email,
                $hashed_password,
                $first_name,
                $last_name,
                $phone,
                $is_active,
                $verification_payload['token_hash'],
                $verification_payload['expires_at']
            );
            if ($insert_stmt->execute()) {
                $new_user_id = (int)$conn->insert_id;
                $insert_stmt->close();
                $full_name = trim($first_name . " " . $last_name);
                $verification_link = build_auth_absolute_url(
                    '/auvishWeb/admin/auth/verify_email.php?token=' . urlencode($verification_payload['plain_token'])
                );
                $description = "Created system user #{$new_user_id} ({$email})"
                    . ", name: " . ($full_name !== "" ? $full_name : "-")
                    . ", role_id: {$role_id}"
                    . ", phone: " . ($phone !== "" ? $phone : "-")
                    . ", status: Active";
                admin_log_activity($conn, "CREATE", $description);
                $mail_sent = mailhog_send_system_user_welcome($email, $full_name, $password, $verification_link);
                header("Location: system_users.php?created=1&mail_sent=" . ($mail_sent ? "1" : "0"));
                exit;
            }

            if ((int)$conn->errno === 1062) {
                $error_message = "Email already exists.";
            } else {
                $error_message = "Failed to add system user.";
            }
            $insert_stmt->close();
        } else {
            $error_message = "Failed to prepare insert query.";
        }
    }
}

$roles_result = $conn->query("SELECT id, role_name FROM user_roles ORDER BY role_name ASC");

include("../layout/header.php");
?>

<style>
  .user-wrap {
    max-width: 900px;
    margin: 1rem auto 0;
  }

  .page-title {
    font-family: "Prata", serif;
    color: var(--ink);
    font-size: clamp(1.45rem, 2.6vw, 2rem);
    margin-bottom: 0.85rem;
    text-align: center;
  }

  .page-title span {
    color: var(--brand);
  }

  .message-box {
    border-radius: 12px;
    padding: 0.7rem 0.8rem;
    margin-bottom: 0.85rem;
    font-weight: 700;
    border: 1px solid var(--line);
    background: #fff;
    text-align: center;
  }

  .error-message {
    color: #a63232;
  }

  .card-box {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.1rem;
    margin-bottom: 1rem;
  }

  .form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.8rem;
  }

  .form-group label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .form-group input,
  .form-group select {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 0.75rem;
    margin-right: 0.6rem;
  }

  .cancel-link {
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
  }

  .cancel-link:hover {
    text-decoration: underline;
  }

  .password-hint {
    margin-top: 0.35rem;
    color: var(--muted);
    font-size: 0.84rem;
    line-height: 1.45;
  }

  @media (max-width: 768px) {
    .form-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="user-wrap">
  <h1 class="page-title">Create System <span>User</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="card-box">
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label for="role_id">Role</label>
          <select id="role_id" name="role_id" required>
            <option value="">Select role</option>
            <?php if ($roles_result && $roles_result->num_rows > 0): ?>
              <?php while ($role = $roles_result->fetch_assoc()): ?>
                <option value="<?php echo (int)$role["id"]; ?>"><?php echo htmlspecialchars($role["role_name"]); ?></option>
              <?php endwhile; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <input
            type="password"
            id="password"
            name="password"
            minlength="8"
            pattern="<?php echo htmlspecialchars(password_strength_html_pattern()); ?>"
            title="<?php echo htmlspecialchars(password_strength_requirements_text()); ?>"
            required
          >
          <div class="password-hint"><?php echo htmlspecialchars(password_strength_requirements_text()); ?></div>
        </div>

        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" id="phone" name="phone" placeholder="Optional">
        </div>

        <div class="form-group">
          <label for="first_name">First Name</label>
          <input type="text" id="first_name" name="first_name" required>
        </div>

        <div class="form-group">
          <label for="last_name">Last Name</label>
          <input type="text" id="last_name" name="last_name" required>
        </div>
      </div>

      <button class="submit-btn" type="submit">Create System User</button>
      <a class="cancel-link" href="system_users.php">Back to Summary</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
