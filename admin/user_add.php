<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) die("Unauthorized");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $conn->prepare("
        INSERT INTO users (staff_no, name, department, status)
        VALUES (?,?,?,?)
    ");
    $stmt->bind_param(
        "ssss",
        $_POST['staff_no'],
        $_POST['name'],
        $_POST['department'],
        $_POST['status']
    );
    $stmt->execute();

    header("Location: users.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add User</title>
    <style>
        body { font-family: Arial, sans-serif; }
        label { display:block; margin-top:10px; font-weight:bold; }
        input, select { width:300px; padding:6px; }
        button { margin-top:15px; padding:8px 16px; }
    </style>
</head>
<body>

<h2>Add User</h2>

<form method="post">

<label>Staff No</label>
<input name="staff_no" required>

<label>Name</label>
<input name="name" required>

<label>Department</label>
<input name="department">

<label>Status</label>
<select name="status">
    <option value="active">Active</option>
    <option value="inactive">Inactive</option>
</select>

<br>
<button type="submit">Save User</button>
<a href="users.php">Cancel</a>

</form>

</body>
</html>
