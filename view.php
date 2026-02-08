<?php
// PUBLIC VIEW – NO LOGIN REQUIRED
include 'db.php';

/*
 URL expected:
 view.php?type=asset&id=1
*/

// Basic validation
if (
    !isset($_GET['type']) ||
    $_GET['type'] !== 'asset' ||
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    die("Invalid request");
}

$asset_id = intval($_GET['id']);

/* =========================
   GET ASSET DETAILS
========================= */
$stmt = $conn->prepare("
    SELECT
        a.asset_tag,
        a.asset_name,
        a.brand,
        a.model,
        a.location,
        a.department,
        a.status,
        a.condition_status,
        c.category_name,
        u.staff_no,
        u.name AS assigned_user
    FROM assets a
    LEFT JOIN asset_categories c
        ON a.category_id = c.category_id
    LEFT JOIN users u
        ON a.assigned_to = u.user_id
    WHERE a.asset_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $asset_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Asset not found");
}

$asset = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Asset Information | Trackify</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f8;
    margin: 0;
    padding: 20px;
}
.container {
    max-width: 720px;
    margin: 40px auto;
    background: #fff;
    padding: 25px;
    border-radius: 8px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.1);
}
h2 {
    margin-top: 0;
    border-bottom: 2px solid #ddd;
    padding-bottom: 10px;
    color: #1e293b;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}
th, td {
    padding: 12px 10px;
    border-bottom: 1px solid #e0e0e0;
    text-align: left;
}
th {
    width: 35%;
    background: #f8f8f8;
    color: #475569;
}
.badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 13px;
    display: inline-block;
}
.active { background: #d4edda; color: #155724; }
.maintenance { background: #fff3cd; color: #856404; }
.disposed { background: #f8d7da; color: #721c24; }
.shared { background: #e2e3e5; color: #383d41; }

.btn-home {
    display: block;
    width: fit-content;
    margin: 25px auto 0;
    padding: 12px 25px;
    background: #1e293b;
    color: #fff;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    transition: 0.3s;
}
.btn-home:hover {
    background: #334155;
    transform: translateY(-2px);
}
.footer {
    margin-top: 25px;
    font-size: 13px;
    color: #94a3b8;
    text-align: center;
}
</style>
</head>

<body>

<div class="container">

<h2>Asset Details</h2>

<table>
<tr>
    <th>Asset Tag</th>
    <td><strong><?= htmlspecialchars($asset['asset_tag']) ?></strong></td>
</tr>
<tr>
    <th>Asset Name</th>
    <td><?= htmlspecialchars($asset['asset_name']) ?></td>
</tr>
<tr>
    <th>Category</th>
    <td><?= htmlspecialchars($asset['category_name'] ?? '-') ?></td>
</tr>
<tr>
    <th>Brand / Model</th>
    <td><?= htmlspecialchars(trim($asset['brand'].' '.$asset['model'])) ?></td>
</tr>
<tr>
    <th>Location</th>
    <td><?= htmlspecialchars($asset['location'] ?? '-') ?></td>
</tr>
<tr>
    <th>Department</th>
    <td><?= htmlspecialchars($asset['department'] ?? '-') ?></td>
</tr>
<tr>
    <th>Assigned To</th>
    <td>
        <?php if ($asset['assigned_user']): ?>
            <?= htmlspecialchars($asset['staff_no'].' - '.$asset['assigned_user']) ?>
        <?php else: ?>
            <span class="badge shared">Shared / Not Assigned</span>
        <?php endif; ?>
    </td>
</tr>
<tr>
    <th>Status</th>
    <td>
        <span class="badge <?= htmlspecialchars(strtolower($asset['status'])) ?>">
            <?= ucfirst($asset['status']) ?>
        </span>
    </td>
</tr>
</table>

<a href="index.php" class="btn-home">Back to Home</a>

<div class="footer">
    Trackify Asset Management System<br>
    This page is read-only for verification purposes.
</div>

</div>

</body>
</html>