<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) die("Unauthorized");

$result = $conn->query("
SELECT m.*, a.asset_name
FROM maintenance_logs m
JOIN assets a ON m.asset_id = a.asset_id
ORDER BY m.maintenance_date DESC
");
?>
<h2>Maintenance Logs</h2>
<table border="1">
<tr><th>Asset</th><th>Description</th><th>Date</th><th>Cost</th></tr>
<?php while ($m = $result->fetch_assoc()): ?>
<tr>
  <td><?= $m['asset_name'] ?></td>
  <td><?= $m['description'] ?></td>
  <td><?= $m['maintenance_date'] ?></td>
  <td><?= $m['cost'] ?></td>
</tr>
<?php endwhile; ?>
</table>
