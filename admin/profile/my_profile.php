<?php
require_once __DIR__ . "/../auth/activity_log.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION["admin_user_id"])) {
    header("Location: ../auth/adminlogin.php");
    exit;
}

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$admin_id = (int)$_SESSION["admin_user_id"];
$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($first_name === "" || $last_name === "") {
        $error_message = "First name and last name are required.";
    } else {
        $before_stmt = $conn->prepare("SELECT email, first_name, last_name, phone FROM system_users WHERE id = ? LIMIT 1");
        $before_user = null;
        if ($before_stmt) {
            $before_stmt->bind_param("i", $admin_id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_user = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        if (!$before_user) {
            $error_message = "Unable to load your profile.";
        } else {
            $email = trim((string)($before_user["email"] ?? ""));
            $update_stmt = $conn->prepare(
                "UPDATE system_users SET email = ?, first_name = ?, last_name = ?, phone = ? WHERE id = ?"
            );
            if ($update_stmt) {
                $update_stmt->bind_param("ssssi", $email, $first_name, $last_name, $phone, $admin_id);
                if ($update_stmt->execute()) {
                    $_SESSION["admin_email"] = $email;
                    $_SESSION["admin_name"] = trim($first_name . " " . $last_name);
                    $success_message = "Profile updated successfully.";

                    $old_full_name = trim(($before_user["first_name"] ?? "") . " " . ($before_user["last_name"] ?? ""));
                    $new_full_name = trim($first_name . " " . $last_name);
                    $description = "Updated own profile"
                        . ", email: " . ($before_user["email"] ?? "-") . " -> {$email}"
                        . ", name: " . ($old_full_name !== "" ? $old_full_name : "-") . " -> " . ($new_full_name !== "" ? $new_full_name : "-")
                        . ", phone: " . (($before_user["phone"] ?? "") !== "" ? $before_user["phone"] : "-") . " -> " . ($phone !== "" ? $phone : "-");
                    admin_log_activity($conn, "UPDATE", $description);
                } else {
                    $error_message = "Failed to update profile.";
                }
                $update_stmt->close();
            } else {
                $error_message = "Failed to prepare update query.";
            }
        }
    }
}

$user_stmt = $conn->prepare("SELECT role_id, email, first_name, last_name, phone FROM system_users WHERE id = ? LIMIT 1");
$user_stmt->bind_param("i", $admin_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result ? $user_result->fetch_assoc() : null;
$user_stmt->close();

if (!$user) {
    $conn->close();
    header("Location: ../auth/logout.php");
    exit;
}

$role_name = "";
if (!empty($user["role_id"])) {
    $role_stmt = $conn->prepare("SELECT role_name FROM user_roles WHERE id = ? LIMIT 1");
    if ($role_stmt) {
        $role_id = (int)$user["role_id"];
        $role_stmt->bind_param("i", $role_id);
        $role_stmt->execute();
        $role_result = $role_stmt->get_result();
        $role = $role_result ? $role_result->fetch_assoc() : null;
        $role_name = $role["role_name"] ?? "";
        $role_stmt->close();
    }
}

include("../layout/header.php");
?>

<style>
  .profile-wrap {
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
    text-align: center;
    background: #fff;
  }

  .error-message {
    color: #a63232;
  }

  .success-message {
    color: #1f7a46;
  }

  .form-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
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

  .form-group input {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .form-group input[readonly] {
    background: #f5f1ed;
    color: #6b625b;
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
  }

  @media (max-width: 768px) {
    .form-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<section class="profile-wrap">
  <h1 class="page-title">My <span>Profile</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <?php if ($success_message !== ""): ?>
    <div class="message-box success-message"><?php echo htmlspecialchars($success_message); ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label for="first_name">First Name</label>
          <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user["first_name"] ?? ""); ?>" required>
        </div>

        <div class="form-group">
          <label for="last_name">Last Name</label>
          <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user["last_name"] ?? ""); ?>" required>
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email_display" value="<?php echo htmlspecialchars($user["email"] ?? ""); ?>" readonly>
        </div>

        <div class="form-group">
          <label for="phone">Phone</label>
          <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user["phone"] ?? ""); ?>">
        </div>

        <div class="form-group">
          <label for="role_name">Role</label>
          <input type="text" id="role_name" value="<?php echo htmlspecialchars($role_name !== "" ? $role_name : "N/A"); ?>" readonly>
        </div>
      </div>

      <button class="submit-btn" type="submit">Update Profile</button>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
