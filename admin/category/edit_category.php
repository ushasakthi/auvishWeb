<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Edit Category");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
if ($id <= 0) {
    header("Location: categories.php");
    exit;
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $current_image = $_POST["current_image"] ?? "";

    if ($name === "") {
        $error_message = "Category name is required.";
    } else {
        $before_stmt = $conn->prepare("SELECT name, image FROM category WHERE id = ?");
        $before_category = null;
        if ($before_stmt) {
            $before_stmt->bind_param("i", $id);
            $before_stmt->execute();
            $before_result = $before_stmt->get_result();
            $before_category = $before_result ? $before_result->fetch_assoc() : null;
            $before_stmt->close();
        }

        $new_image_name = $current_image;

        if (isset($_FILES["image"]) && (int)($_FILES["image"]["error"] ?? 1) === 0) {
            $original_name = $_FILES["image"]["name"] ?? "";
            $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            $allowed_extensions = array("jpg", "jpeg", "png", "webp");

            if (!in_array($extension, $allowed_extensions, true)) {
                $error_message = "Only JPG, JPEG, PNG and WEBP images are allowed.";
            } else {
                $upload_dir = __DIR__ . "/../uploads/";
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $new_image_name = "cat_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $extension;
                $target_path = $upload_dir . $new_image_name;

                if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_path)) {
                    $error_message = "Failed to upload category image.";
                }
            }
        }

        if ($error_message === "") {
            $update_stmt = $conn->prepare("UPDATE category SET name = ?, image = ? WHERE id = ?");
            if ($update_stmt) {
                $update_stmt->bind_param("ssi", $name, $new_image_name, $id);
                if ($update_stmt->execute()) {
                    $update_stmt->close();
                    $old_name = trim($before_category["name"] ?? "");
                    $old_image = trim($before_category["image"] ?? "");
                    $description = "Updated category #{$id}"
                        . ", name: " . ($old_name !== "" ? $old_name : "-") . " -> {$name}"
                        . ", image: " . ($old_image !== "" ? $old_image : "-") . " -> " . ($new_image_name !== "" ? $new_image_name : "-");
                    admin_log_activity($conn, "UPDATE", $description);
                    header("Location: categories.php?success=updated");
                    exit;
                }
                $error_message = "Failed to update category.";
                $update_stmt->close();
            } else {
                $error_message = "Failed to prepare query.";
            }
        }
    }
}

$stmt = $conn->prepare("SELECT id, name, image, is_active FROM category WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$category = $result->fetch_assoc();
$stmt->close();

if (!$category) {
    header("Location: categories.php");
    exit;
}

include("../layout/header.php");
?>

<style>
  .category-edit-wrap {
    max-width: 840px;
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

  .form-card input[type="text"],
  .form-card input[type="file"] {
    width: 100%;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
    margin-bottom: 0.7rem;
  }

  .thumb {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 12px;
    border: 1px solid var(--line);
    background: #f6f2ed;
    margin-bottom: 0.7rem;
  }

  .status-info {
    margin-bottom: 0.65rem;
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
    margin-top: 0.2rem;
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

<section class="category-edit-wrap">
  <h1 class="page-title">Edit <span>Category</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="form-card">
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="current_image" value="<?php echo htmlspecialchars($category["image"] ?? ""); ?>">

      <label for="name">Category Name</label>
      <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($category["name"]); ?>" required>

      <label>Current Image</label>
      <?php if (!empty($category["image"])): ?>
        <img class="thumb" src="<?php echo htmlspecialchars("../uploads/" . $category["image"]); ?>" alt="Category Image">
      <?php else: ?>
        <div class="status-info">No image uploaded.</div>
      <?php endif; ?>

      <label for="image">Replace Image (Optional)</label>
      <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">

      <div class="status-info">
        Current Status: <?php echo ((int)$category["is_active"] === 1) ? "Enabled" : "Disabled"; ?>
      </div>

      <button class="submit-btn" type="submit">Update Category</button>
      <a class="cancel-link" href="categories.php">Cancel</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
