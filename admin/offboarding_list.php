<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    header("Location: ../login.php");
    exit;
}

/* FETCH OFFBOARDING REQUESTS */
$sql = "
SELECT 
    o.offboarding_id,
    o.status,
    o.requested_at,
    o.support_doc,
    o.remarks,
    u.name,
    u.staff_no,
    u.department
FROM offboarding_requests o
JOIN users u ON o.user_id = u.user_id
ORDER BY o.requested_at DESC
";
$requests = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Offboarding Requests | Trackify Admin</title>
<style>
body{font-family:Inter,sans-serif;background:#f8fafc;margin:0}
.container{max-width:1100px;margin:40px auto}
table{width:100%;border-collapse:collapse;background:#fff}
th,td{padding:14px;border-bottom:1px solid #e5e7eb;text-align:left;font-size:.85rem}
th{text-transform:uppercase;font-size:.7rem;color:#64748b}
.status-pending{color:#b45309;font-weight:600}
.status-approved{color:#15803d;font-weight:600}
.status-rejected{color:#991b1b;font-weight:600}
.btn{padding:6px 12px;font-size:.7rem;font-weight:600;border:none;cursor:pointer}
.btn-approve{background:#15803d;color:#fff}
.btn-reject{background:#991b1b;color:#fff}
.btn-disabled{background:#cbd5e1;color:#475569;cursor:not-allowed}
a.doc{color:#2563eb;font-weight:600;text-decoration:none}
</style>
</head>
<body>

<div class="container">
<h2>Offboarding Requests</h2>

<table>
<thead>
<tr>
<th>Staff</th>
<th>Department</th>
<th>Remarks</th>
<th>Document</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php while ($r = $requests->fetch_assoc()): ?>
<tr>
<td><?= htmlspecialchars($r['name']) ?><br><small><?= $r['staff_no'] ?></small></td>
<td><?= htmlspecialchars($r['department']) ?></td>
<td><?= nl2br(htmlspecialchars($r['remarks'] ?? '-')) ?></td>
<td>
<a class="doc" href="../<?= htmlspecialchars($r['support_doc']) ?>" target="_blank">
View Document
</a>
</td>
<td class="status-<?= $r['status'] ?>">
<?= strtoupper($r['status']) ?>
</td>
<td>
<?php if ($r['status'] === 'pending'): ?>
<form action="offboarding_action.php" method="POST" style="display:inline">
<input type="hidden" name="offboarding_id" value="<?= $r['offboarding_id'] ?>">
<input type="hidden" name="action" value="approve">
<button class="btn btn-approve">Approve</button>
</form>

<form action="offboarding_action.php" method="POST" style="display:inline">
<input type="hidden" name="offboarding_id" value="<?= $r['offboarding_id'] ?>">
<input type="hidden" name="action" value="reject">
<button class="btn btn-reject">Reject</button>
</form>
<?php else: ?>
<button class="btn btn-disabled">Completed</button>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>

</body>
</html>
