<?php
require_once __DIR__ . "/../auth/permission.php";
require_once __DIR__ . "/../auth/activity_log.php";
admin_require_permission("Add Category");

$conn = new mysqli("localhost", "root", "1234", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");

    if ($name === "") {
        $error_message = "Category name is required.";
    } elseif (!isset($_FILES["image"]) || (int)($_FILES["image"]["error"] ?? 1) !== 0) {
        $error_message = "Category image is required.";
    } else {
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

            $new_file_name = "cat_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $extension;
            $target_path = $upload_dir . $new_file_name;

            if (!move_uploaded_file($_FILES["image"]["tmp_name"], $target_path)) {
                $error_message = "Failed to upload category image.";
            } else {
                $stmt = $conn->prepare("INSERT INTO category (name, image, is_active) VALUES (?, ?, 1)");
                if ($stmt) {
                    $stmt->bind_param("ss", $name, $new_file_name);
                    if ($stmt->execute()) {
                        $new_category_id = (int)$conn->insert_id;
                        $stmt->close();
                        admin_log_activity(
                            $conn,
                            "CREATE",
                            "Created category #{$new_category_id} (name: {$name}, image: {$new_file_name}, status: Enabled)"
                        );
                        header("Location: categories.php?success=added");
                        exit;
                    }
                    $error_message = "Failed to add category.";
                    $stmt->close();
                } else {
                    $error_message = "Failed to prepare query.";
                }
            }
        }
    }
}

include("../layout/header.php");
?>

<style>
  .category-wrap {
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

  .card-box label {
    display: block;
    margin-bottom: 0.35rem;
    font-weight: 700;
    color: #3f342d;
  }

  .card-box input[type="text"],
  .card-box input[type="file"] {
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

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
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

<section class="category-wrap">
  <h1 class="page-title">Create <span>Category</span></h1>

  <?php if ($error_message !== ""): ?>
    <div class="message-box error-message"><?php echo htmlspecialchars($error_message); ?></div>
  <?php endif; ?>

  <div class="card-box">
    <form method="POST" enctype="multipart/form-data">
      <label for="name">Category Name</label>
      <input type="text" id="name" name="name" placeholder="Enter category name" required>

      <label for="image">Category Image</label>
      <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" required>

      <button class="submit-btn" type="submit">Create Category</button>
      <a class="cancel-link" href="categories.php">Back to Summary</a>
    </form>
  </div>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
