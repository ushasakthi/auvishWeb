<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Edit Brand");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: brands.php");
    exit;
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");

    if ($name === "") {
        $error_message = "Brand name is required.";
    } else {
        $before_stmt = $conn->prepare("SELECT name FROM brand WHERE id = ?");
        $old_name = "";
        if ($before_stmt) {
            $before_stmt->bind_param("i", $id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_brand = $before_result ? $before_result->fetch_assoc() : null;
            $old_name = trim($before_brand["name"] ?? "");
            $before_stmt->close();
        }

        $update_stmt = $conn->prepare("UPDATE brand SET name = ? WHERE id = ?");
        if ($update_stmt) {
            $update_stmt->bind_param("si", $name, $id);
            if ($update_stmt->execute()) {
                $update_stmt->close();
                admin_log_activity($conn, "UPDATE", "Updated brand #{$id} name: " . ($old_name !== "" ? $old_name : "-") . " -> {$name}");
                header("Location: brands.php?success=updated");
                exit;
            }
            $error_message = "Failed to update brand.";
            $update_stmt->close();
        } else {
            $error_message = "Failed to prepare query.";
        }
    }
}

$stmt = $conn->prepare("SELECT id, name, is_active FROM brand WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$brand = $result->fetch_assoc();
$stmt->close();

if (!$brand) {
    header("Location: brands.php");
    exit;
}

include("../layout/header.php");
?>

<style>
  .brand-edit-wrap {
    max-width: 800px;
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

  .form-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
  }

  .form-card label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .form-card input[type="text"] {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
  }

  .status-info {
    margin-top: 0.65rem;
    color: var(--muted);
    font-size: 0.9rem;
    font-weight: 700;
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
</style>

<section class="brand-edit-wrap">
  <h1 class="page-title">Edit <span>Brand</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST">
      <label for="name">Brand Name</label>
      <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($brand["name"]); ?>" required>

      <div class="status-info">
        Current Status: <?php echo ((int)$brand["is_active"] === 1) ? "Enabled" : "Disabled"; ?>
      </div>

      <button class="submit-btn" type="submit">Update Brand</button>
      <a class="cancel-link" href="brands.php">Cancel</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
