<?php
$conn = new mysqli("localhost", "root", "", "auvishWeb");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$feedback_message = "";
$feedback_class = "";

if ($id <= 0) {
    header("Location: admininquiry.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = trim($_POST['response'] ?? '');

    if ($response === '') {
        $feedback_message = "Please enter a response before submitting.";
        $feedback_class = "error-message";
    } else {
        $update_sql = "UPDATE inquiries SET response = ?, is_responded = 1 WHERE id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $response, $id);

        if ($stmt->execute()) {
            header("Location: view_inquiry.php?id=$id&saved=1");
            exit;
        }

        $feedback_message = "Error submitting the response.";
        $feedback_class = "error-message";
        $stmt->close();
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $feedback_message = "Response submitted successfully.";
    $feedback_class = "success-message";
}

$stmt = $conn->prepare("SELECT * FROM inquiries WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$inquiry = $result->fetch_assoc();
$stmt->close();

include("../layout/header.php");
?>

<style>
  .inquiry-view-wrap {
    max-width: 920px;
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

  .success-message {
    color: #1f7a46;
  }

  .error-message {
    color: #a63232;
  }

  .detail-card {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 18px;
    box-shadow: var(--shadow);
    padding: 1.2rem;
  }

  .detail-item {
    margin-bottom: 0.7rem;
  }

  .detail-item:last-child {
    margin-bottom: 0;
  }

  .detail-item strong {
    color: #3f342d;
  }

  .response-box {
    margin-top: 1rem;
    border-top: 1px solid var(--line);
    padding-top: 1rem;
  }

  .response-box h3 {
    font-family: "Prata", serif;
    margin-bottom: 0.6rem;
    font-size: 1.2rem;
  }

  .response-box textarea {
    width: 100%;
    min-height: 140px;
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 0.62rem 0.75rem;
    font-size: 0.93rem;
    background: #fff;
    outline: none;
    font-family: inherit;
    resize: vertical;
  }

  .submit-btn {
    border: 0;
    border-radius: 10px;
    background: var(--brand);
    color: #fff;
    padding: 0.58rem 1rem;
    font-weight: 700;
    cursor: pointer;
    margin-top: 0.65rem;
    transition: transform 0.18s, opacity 0.18s;
  }

  .submit-btn:hover {
    transform: translateY(-1px);
    opacity: 0.92;
  }

  .back-link {
    display: inline-block;
    margin-top: 0.9rem;
    color: var(--brand);
    font-weight: 700;
    text-decoration: none;
  }

  .back-link:hover {
    text-decoration: underline;
  }
</style>

<section class="inquiry-view-wrap">
  <h1 class="page-title">Inquiry <span>Details</span></h1>

  <?php if ($feedback_message !== ""): ?>
    <div class="message-box <?php echo $feedback_class; ?>"><?php echo htmlspecialchars($feedback_message); ?></div>
  <?php endif; ?>

  <?php if (!$inquiry): ?>
    <div class="message-box error-message">No inquiry found.</div>
    <a class="back-link" href="admininquiry.php">Back to Admin Inquiry Dashboard</a>
  <?php else: ?>
    <div class="detail-card">
      <div class="detail-item"><strong>Name:</strong> <?php echo htmlspecialchars($inquiry['name']); ?></div>
      <div class="detail-item"><strong>Email:</strong> <?php echo htmlspecialchars($inquiry['email']); ?></div>
      <div class="detail-item"><strong>Phone Number:</strong> <?php echo htmlspecialchars($inquiry['phone']); ?></div>
      <div class="detail-item"><strong>Subject:</strong> <?php echo htmlspecialchars($inquiry['subject']); ?></div>
      <div class="detail-item"><strong>Message:</strong><br><?php echo nl2br(htmlspecialchars($inquiry['message'])); ?></div>

      <div class="response-box">
        <?php if ((int)$inquiry['is_responded'] === 1): ?>
          <h3>Response</h3>
          <div class="detail-item"><?php echo nl2br(htmlspecialchars($inquiry['response'])); ?></div>
        <?php else: ?>
          <h3>Respond to Inquiry</h3>
          <form method="POST">
            <textarea name="response" placeholder="Write your response here..." required></textarea>
            <button class="submit-btn" type="submit">Submit Response</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <a class="back-link" href="admininquiry.php">Back to Admin Inquiry Dashboard</a>
  <?php endif; ?>
</section>

<?php
$conn->close();
include("../layout/footer.php");
?>
