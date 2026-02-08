<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) die("Unauthorized");

$result = $conn->query("SELECT * FROM users");
?>
<h2>Users</h2>

<a href="user_add.php">+ Add User</a>

<table border="1">
<tr>
  <th>Staff No</th><th>Name</th><th>Department</th><th>Status</th>
</tr>
<?php while ($u = $result->fetch_assoc()): ?>
<tr>
  <td><?= $u['staff_no'] ?></td>
  <td><?= $u['name'] ?></td>
  <td><?= $u['department'] ?></td>
  <td><?= $u['status'] ?></td>
</tr>
<?php endwhile; ?>
</table>
