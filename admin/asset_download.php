<?php
session_start();
include '../db.php';

if (!isset($_SESSION['admin'])) {
    die('Unauthorized access');
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=trackify_assets_' . date('Ymd_His') . '.csv');

$output = fopen('php://output', 'w');

/* Header CSV */
fputcsv($output, [
    'Asset Tag',
    'Asset Name',
    'Category',
    'Location',
    'Status',
    'Condition',
    'Assigned User'
]);

$sql = "
SELECT 
    a.asset_tag,
    a.asset_name,
    c.category_name,
    a.location,
    a.status,
    a.condition_status,
    u.name AS assigned_user
FROM assets a
LEFT JOIN asset_categories c ON a.category_id = c.category_id
LEFT JOIN users u ON a.assigned_to = u.user_id
ORDER BY a.asset_id DESC
";

$result = $conn->query($sql);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['asset_tag'],
        $row['asset_name'],
        $row['category_name'],
        $row['location'],
        $row['status'],
        $row['condition_status'],
        $row['assigned_user'] ?? ''
    ]);
}

fclose($output);
exit;
