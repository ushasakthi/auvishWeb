<?php
// Connect to the database
$conn = new mysqli("localhost", "root", "", "Velvetvogue");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$sql = "SELECT * FROM inquiries";  
$result = $conn->query($sql);

echo "<h2>Admin Inquiry Dashboard</h2>";
echo "<table border='1' style='width:100%;'>
      <tr>
        <th>Name</th>
        <th>Email</th>
        <th>Phone Number</th>
        <th>Subject</th>
        <th>Message</th>
        <th>Status</th>
        <th>Action</th>
      </tr>";
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
       
        $status = $row['is_responded'] ? "Responded" : "Pending";
        

        if ($row['is_responded'] == 0) {
            $actionLink = "<a href='view_inquiry.php?id=" . $row['id'] . "'>Respond</a>";
        } else {
            $actionLink = "<a href='view_inquiry.php?id=" . $row['id'] . "'>View Response</a>";
        }

        echo "<tr>
                <td>" . $row['name'] . "</td>
                <td>" . $row['email'] . "</td>
                <td>" . $row['phone'] . "</td>
                <td>" . $row['subject'] . "</td>
                <td>" . $row['message'] . "</td>
                <td>" . $status . "</td>
                <td>" . $actionLink . "</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p>No inquiries found.</p>";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" type="text/css" href="admin.css">
  <title>Admin - Inquiry Dashboard</title>
  <style>
      body {
          font-family: Arial, sans-serif;
          box-shadow: 0 0 10px rgba(21, 136, 218, 0); 
          margin: 0;
          padding: 0;
          background-color:rgb(158, 224, 244);
      }

      h2 {
          text-align: center;
          color: #333;
          margin-top: 20px;
      }

      .container {
          width: 90%;
          margin: 0 auto;
      }

      table {
          width: 100%;
          margin-top: 30px;
          border-collapse: collapse;
          background-color: #fff;
          box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
      }

      table th, table td {
          padding: 12px;
          text-align: left;
          border-bottom: 1px solid #ddd;
      }

      table th {
          background-color:rgb(4, 15, 28);
          color: white;
      }

      table tr:hover {
          background-color: #f1f1f1;
      }

      table td a {
          color: #007bff;
          text-decoration: none;
          font-weight: bold;
      }

      table td a:hover {
          text-decoration: underline;
      }

      .no-inquiries {
          text-align: center;
          font-size: 18px;
          color: #555;
      }

      footer {
    background-color: #333;
    color: #08c962;
    text-align: center;
    padding: 10px 0;
    position: fixed;
    width: 100%;
    left: 0; 
    bottom: 0;
}  
  footer p {
    margin: 0;
    font-size: 14px;
  }
      /* Responsive Design */
      @media (max-width: 768px) {
          table, .container {
              width: 100%;
          }

          table th, table td {
              padding: 10px;
          }

          footer {
              font-size: 12px;
          }
      }
  </style>
</head>
<body>
    
  <!-- Footer Section -->
 <footer class="footer">
  <div class="footer-bottom">
      <p>&copy; 2024 Powered by <strong>Velvetvogue</strong>. All Rights Reserved.</p>
  </div>
</footer>
  
</body>
</html>
