<?php
// Connect to the database
$conn = new mysqli("localhost", "root", "", "Velvetvogue");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$id = $_GET['id']; 
$sql = "SELECT * FROM inquiries WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<h2>Inquiry Details</h2>";
    echo "<div class='inquiry-details'>";
    echo "<p><strong>Name:</strong> " . $row['name'] . "</p>";
    echo "<p><strong>Email:</strong> " . $row['email'] . "</p>";
    echo "<p><strong>Phone Number:</strong> " . $row['phone'] . "</p>";
    echo "<p><strong>Subject:</strong> " . $row['subject'] . "</p>";
    echo "<p><strong>Message:</strong> " . nl2br($row['message']) . "</p>";
    
    if ($row['is_responded'] == 1) {
        echo "<p><strong>Response:</strong> " . nl2br($row['response']) . "</p>"; 
    } else {
        echo "<h3>Respond to Inquiry</h3>";
        echo "<form method='POST'>
                <textarea name='response' placeholder='Write your response here...' required></textarea><br><br>
                <button type='submit'>Submit Response</button>
              </form>";
    }   
    echo "</div>";
} else {
    echo "<p>No inquiry found.</p>";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $row['is_responded'] == 0) {
    $response = $_POST['response'];
    $update_sql = "UPDATE inquiries SET response = ?, is_responded = 1 WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $response, $id);
    
    if ($stmt->execute()) {
        echo "<p>Response submitted successfully.</p>";
        header("Location: view_inquiry.php?id=$id");
        exit;
    } else {
        echo "<p>Error submitting the response.</p>";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Inquiry</title>
    <link rel="stylesheet" type="text/css" href="admin.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color:rgb(158, 224, 244);
            margin: 0;
            padding: 0;
        }

        .container {
            width: 70%;
            margin: 20px auto;
            padding: 20px;
            background-color: white;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }

        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }

        .inquiry-details {
            padding: 10px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            background-color: #f9f9f9;
        }

        .inquiry-details p {
            font-size: 16px;
            line-height: 1.3;
            color: #555;
        }

        .inquiry-details .label {
            font-weight: bold;
            margin-right: 10px;
        }

        textarea {
            width: 100%;
            height: 150px;
            padding: 10px;
            font-size: 14px;
            border: 1px solid #ccc;
            border-radius: 5px;
            margin-bottom: 15px;
            resize: vertical;
        }

        button {
            background-color: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background-color: #218838;
        }

        button:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
        }
        .back-link {
            display: block;
            margin-top: 05px;
            text-align: center;
            font-size: 23px;
        }

        .back-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: bold;
        }

        
        @media (max-width: 768px) {
            .container {
                width: 100%;
                padding: 10px;
            }

            textarea {
                height: 100px;
            }

            button {
                font-size: 14px;
                padding: 8px 16px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="back-link">
            <a href="admininquiry.php">Back to Admin Inquirie Dashboard</a>
        </div>
    </div>
</body>
</html>
