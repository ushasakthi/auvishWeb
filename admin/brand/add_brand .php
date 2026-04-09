<?php
require_once __DIR__ . "/../auth/activity_log.php";
include("../layout/header.php");

$success_message = "";
$error_message = "";

$conn = new mysqli('localhost', 'root', '1234', 'auvishWeb')
;

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

/* ---------- ADD BRAND ---------- */
if (isset($_POST['add_brand'])) {

    $brand_name = $_POST['brand_name'];
    $description = $_POST['description'];

    $logo = $_FILES['logo']['name'];
    $target_dir = "uploads/";
    $target_file = $target_dir . basename($logo);

    if (move_uploaded_file($_FILES['logo']['tmp_name'], $target_file)) {

        $stmt = $conn->prepare("INSERT INTO brands (brand_name, description, logo) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $brand_name, $description, $logo);

        if ($stmt->execute()) {
            $new_brand_id = (int)$conn->insert_id;
            admin_log_activity(
                $conn,
                "CREATE",
                "Created legacy brand #{$new_brand_id} (brand_name: {$brand_name})"
            );
            $success_message = "Brand added successfully!";
        } else {
            $error_message = "Error adding brand.";
        }

        $stmt->close();

    } else {
        $error_message = "Error uploading logo.";
    }
}


/* ---------- EDIT BRAND ---------- */
if (isset($_POST['edit_brand'])) {

    $id = $_POST['id'];
    $brand_name = $_POST['brand_name'];
    $description = $_POST['description'];

    if ($_FILES['logo']['name'] != "") {

        $logo = $_FILES['logo']['name'];
        $target_dir = "uploads/";
        $target_file = $target_dir . basename($logo);

        move_uploaded_file($_FILES['logo']['tmp_name'], $target_file);

        $stmt = $conn->prepare("UPDATE brands SET brand_name=?, description=?, logo=? WHERE id=?");
        $stmt->bind_param("sssi", $brand_name, $description, $logo, $id);

    } else {

        $stmt = $conn->prepare("UPDATE brands SET brand_name=?, description=? WHERE id=?");
        $stmt->bind_param("ssi", $brand_name, $description, $id);
    }

    if ($stmt->execute()) {
        admin_log_activity(
            $conn,
            "UPDATE",
            "Updated legacy brand #{$id} (brand_name: {$brand_name})"
        );
        $success_message = "Brand updated successfully!";
    } else {
        $error_message = "Error updating brand.";
    }

    $stmt->close();
}


/* ---------- GET BRAND FOR EDIT ---------- */

$edit_brand = null;

if (isset($_GET['edit'])) {

    $id = $_GET['edit'];

    $result = $conn->query("SELECT * FROM brands WHERE id=$id");

    if ($result->num_rows > 0) {
        $edit_brand = $result->fetch_assoc();
    }
}
?>

<style>
.brand-wrap{
max-width:900px;
margin:auto;
}

.brand-form{
background:#fff;
border:1px solid #ddd;
padding:20px;
border-radius:12px;
margin-bottom:30px;
}

.brand-form input,
.brand-form textarea{
width:100%;
padding:10px;
margin-bottom:10px;
border:1px solid #ccc;
border-radius:8px;
}

.btn{
background:#111;
color:white;
padding:10px 18px;
border:none;
border-radius:8px;
cursor:pointer;
}

.table{
width:100%;
border-collapse:collapse;
}

.table th,.table td{
border:1px solid #ddd;
padding:10px;
text-align:center;
}

.logo-img{
width:60px;
}
</style>

<section class="brand-wrap">

<h2>Brand Management</h2>

<?php if($success_message!=""){ ?>
<div style="color:green"><?= $success_message ?></div>
<?php } ?>

<?php if($error_message!=""){ ?>
<div style="color:red"><?= $error_message ?></div>
<?php } ?>


<!-- ADD / EDIT BRAND FORM -->

<form class="brand-form" method="POST" enctype="multipart/form-data">

<input type="hidden" name="id" value="<?= $edit_brand['id'] ?? '' ?>">

<label>Brand Name</label>
<input type="text" name="brand_name" required
 value="<?= $edit_brand['brand_name'] ?? '' ?>">

<label>Description</label>
<textarea name="description"><?= $edit_brand['description'] ?? '' ?></textarea>

<label>Brand Logo</label>
<input type="file" name="logo" accept="image/*">

<?php if($edit_brand){ ?>

<button class="btn" type="submit" name="edit_brand">Update Brand</button>

<?php } else { ?>

<button class="btn" type="submit" name="add_brand">Add Brand</button>

<?php } ?>

</form>


<!-- BRAND LIST -->

<table class="table">

<tr>
<th>ID</th>
<th>Logo</th>
<th>Brand</th>
<th>Description</th>
<th>Action</th>
</tr>

<?php

$result = $conn->query("SELECT * FROM brands");

while($row = $result->fetch_assoc()){
?>

<tr>

<td><?= $row['id'] ?></td>

<td>
<img class="logo-img" src="uploads/<?= $row['logo'] ?>">
</td>

<td><?= $row['brand_name'] ?></td>

<td><?= $row['description'] ?></td>

<td>
<a href="add_brand.php?edit=<?= $row['id'] ?>">Edit</a>
</td>

</tr>

<?php } ?>

</table>

</section>

<?php include("../layout/footer.php"); ?>


