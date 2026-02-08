<?php
session_start();
include '../db.php';
if (!isset($_SESSION['admin'])) die("Unauthorized");

/* ======================
   AUDIT STATUS HELPER
====================== */
function auditBadge($condition) {
    switch ($condition) {
        case 'new':
            return '<span class="audit-badge audit-new">NEW</span>';
        case 'good':
            return '<span class="audit-badge audit-good">GOOD</span>';
        case 'fair':
            return '<span class="audit-badge audit-fair">FAIR</span>';
        case 'poor':
            return '<span class="audit-badge audit-poor">POOR</span>';
        default:
            return '<span class="audit-badge audit-unknown">UNKNOWN</span>';
    }
}

$sql = "
SELECT
    a.asset_id, a.asset_tag, a.asset_name, a.location,
    a.status, a.condition_status, c.category_name,
    u.name AS assigned_user
FROM assets a
LEFT JOIN users u ON a.assigned_to = u.user_id
LEFT JOIN asset_categories c ON a.category_id = c.category_id
ORDER BY a.asset_id DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Inventory Registry | Trackify Premium</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-100: #f1f5f9;
            --border: #eeeeee;
            --accent: #334155;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #ffffff;
            margin: 0;
            color: var(--slate-900);
            padding: 60px 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 40px;
        }

        /* Header Section */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 50px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 30px;
        }

        .page-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin: 0;
        }

        .header-actions { display: flex; gap: 15px; }

        /* Button - Corporate Style */
        .btn {
            padding: 12px 24px;
            text-decoration: none;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.2s;
        }

        .btn-back { color: var(--slate-600); border: 1px solid var(--border); }
        .btn-add { background: var(--slate-900); color: white; border: 1px solid var(--slate-900); }
        
        .btn:hover { opacity: 0.8; }

        /* ===== ACTION PILL BUTTONS ===== */

.pill-actions {
    display: flex;
    gap: 16px;
    justify-content: flex-end;
    margin-bottom: 16px;
}

/* BASE */
.pill-btn {
    display: inline-flex;
    align-items: center;
    gap: 12px;

    padding: 16px 28px;
    border-radius: 999px;

    font-size: 0.9rem;
    font-weight: 700;
    letter-spacing: 1px;
    text-transform: uppercase;

    border: none;
    cursor: pointer;
    text-decoration: none;

    transition: all 0.25s ease;
}

/* ICON */
.pill-icon {
    width: 20px;
    height: 20px;
    fill: currentColor;
}

/* PRINT – DARK */
.pill-print {
    background: #0f172a;
    color: #ffffff;
    box-shadow: 0 10px 28px rgba(15,23,42,0.35);
}

.pill-print:hover {
    background: #1e293b;
    transform: translateY(-2px);
}

/* CSV – GREEN (EXCEL STYLE) */
.pill-csv {
    background: #16a34a;          /* Excel green */
    color: #ffffff;
    box-shadow: 0 10px 28px rgba(22,163,74,0.35);
}

.pill-csv:hover {
    background: #15803d;
    transform: translateY(-2px);
}

        /* Table Design */
        .table-wrapper { width: 100%; margin-top: 20px; }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        th {
            text-align: left;
            padding: 15px 10px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            border-bottom: 2px solid var(--slate-900);
        }

        .table-actions {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 12px;
}

/* ===== AUDIT STATUS BADGE ===== */
.audit-badge {
    padding: 6px 14px;
    border-radius: 999px;
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    display: inline-block;
}

.audit-new {
    background: #ecfdf5;
    color: #059669;
}

.audit-good {
    background: #eff6ff;
    color: #2563eb;
}

.audit-fair {
    background: #fff7ed;
    color: #ea580c;
}

.audit-poor {
    background: #fef2f2;
    color: #dc2626;
}

.audit-unknown {
    background: #f1f5f9;
    color: #475569;
}

.btn-download {
    padding: 8px 16px;
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: var(--slate-900);
    border: 1px solid var(--border);
    background: #ffffff;
    text-decoration: none;
    transition: 0.2s ease;
}

.btn-download:hover {
    background: var(--slate-900);
    color: #ffffff;
    border-color: var(--slate-900);
}

        td {
            padding: 20px 10px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tr:hover td { background-color: #fafafa; }

        /* Asset Detail Styling */
        .asset-tag {
            font-family: 'Courier New', monospace;
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
            display: block;
            margin-bottom: 4px;
        }

        .asset-name {
            font-weight: 500;
            font-size: 1rem;
            color: var(--slate-900);
        }

        /* Status & Badges */
        .badge {
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 2px;
        }

        .status-available { background: #f0fdf4; color: #166534; border: 1px solid #dcfce7; }
        .status-inuse { background: #eff6ff; color: #1e40af; border: 1px solid #dbeafe; }

        .cond-indicator {
            font-size: 0.7rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-top: 8px;
            color: #64748b;
        }

        .dot { height: 6px; width: 6px; border-radius: 50%; display: inline-block; }
        .dot-good { background-color: #10b981; }
        .dot-issue { background-color: #ef4444; }

        /* QR Thumbnail */
        .qr-thumb {
            width: 50px;
            height: 50px;
            object-fit: contain;
            background: #ffffff;
            padding: 4px;
            filter: grayscale(100%);
            opacity: 0.6;
            transition: 0.3s;
            border: 1px solid var(--border);
            image-rendering: pixelated;
        }

        .qr-thumb:hover { filter: grayscale(0%); opacity: 1; transform: scale(1.1); }

        /* Actions */
        .action-links a {
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 600;
            margin-left: 15px;
            text-transform: uppercase;
            color: var(--slate-600);
        }

        .edit-link:hover { color: var(--slate-900); }
        .delete-link { color: #ccced1; }
        .delete-link:hover { color: #be123c; }

    </style>
</head>
<body>

<div class="container">
    <div class="page-header">
        <div>
            <h2>Inventory Registry</h2>
            <p style="font-weight: 300; color: #64748b; margin-top: 5px;">Comprehensive ledger of corporate assets and holdings.</p>
        </div>
        <div class="header-actions">
            <a href="dashboard.php" class="btn btn-back">Dashboard</a>
            <a href="asset_add.php" class="btn btn-add">Add New Entry</a>
        </div>
    </div>

    <div class="table-wrapper">

    <div class="table-actions pill-actions">

    <!-- PRINT -->
    <button onclick="printTableOnly()" class="pill-btn pill-print">
        <svg viewBox="0 0 24 24" class="pill-icon">
            <path d="M6 9V3h12v6H6zm12 2h1a3 3 0 013 3v4h-4v3H6v-3H2v-4a3 3 0 013-3h1v2H5a1 1 0 00-1 1v2h16v-2a1 1 0 00-1-1h-1v-2z"/>
        </svg>
        <span>PRINT</span>
    </button>

    <!-- CSV -->
    <a href="asset_download.php" class="pill-btn pill-csv">
        <svg viewBox="0 0 24 24" class="pill-icon">
            <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zm1 7V3.5L18.5 9H15zM8 13h8v2H8v-2zm0 4h8v2H8v-2z"/>
        </svg>
        <span>CSV</span>
    </a>

</div>  

    <table>
        <thead>
            <tr>
                <th>Asset Identification</th>
                <th>Category / Location</th>
                <th>Audit Status</th>
                <th>Custodian</th>
                <th style="text-align:center">Digital Tag</th>
                <th style="text-align:right">Management</th>
            </tr>
        </thead>

            <tbody>
                <?php while ($a = $result->fetch_assoc()): 
                    $qr_file = "temp/qr_asset_" . $a['asset_id'] . ".png";
                ?>
                <tr>
                    <td>
                        <span class="asset-tag"><?= $a['asset_tag'] ?></span>
                        <span class="asset-name"><?= htmlspecialchars($a['asset_name']) ?></span>
                    </td>
                    <td>
                        <div style="color: var(--slate-900); font-weight: 500;"><?= $a['category_name'] ?></div>
                        <div style="color: #94a3b8; font-size: 0.8rem;"><?= $a['location'] ?></div>
                    </td>
                    <td>
                        <?= auditBadge($a['condition_status']) ?>
                        <div style="margin-top:6px; font-size:0.65rem; color:#94a3b8;">
                            <?= strtoupper(str_replace('_',' ', $a['status'])) ?>
                        </div>
                    </td>
                    <td>
                        <span style="font-size: 0.85rem; color: <?= $a['assigned_user'] ? 'var(--slate-900)' : '#cbd5e1' ?>;">
                            <?= $a['assigned_user'] ? '👤 '.htmlspecialchars($a['assigned_user']) : '—' ?>
                        </span>
                    </td>
                    <td align="center">
                        <?php if (file_exists($qr_file)): ?>
                            <img
                                src="<?= $qr_file ?>"
                                class="qr-thumb"
                                alt="QR"
                                style="cursor:pointer"
                                onclick="openQR(
                            '<?= $qr_file ?>',
                            '<?= $a['asset_tag'] ?>',
                            '<?= htmlspecialchars($a['asset_name'], ENT_QUOTES) ?>',
                            '<?= $a['category_name'] ?>',
                            '<?= $a['location'] ?>'
                        )"
                        <?php else: ?>
                            <span style="color:#e2e8f0; font-size: 0.65rem;">N/A</span>
                        <?php endif; ?>
                    </td>
                    <td align="right" class="action-links">
                        <a href="asset_edit.php?id=<?= $a['asset_id'] ?>" class="edit-link">Edit</a>
                        <a href="asset_delete.php?id=<?= $a['asset_id'] ?>" class="delete-link" onclick="return confirm('Archive this record?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

<!-- PRINT TABLE (HIDDEN) -->
<div id="printTableArea" style="display:none;">
    <h2 style="margin-bottom:16px;">Asset Inventory Report</h2>

    <table border="1" cellspacing="0" cellpadding="8" width="100%">
        <thead>
            <tr>
                <th>Asset Tag</th>
                <th>Asset Name</th>
                <th>Category</th>
                <th>Location</th>
                <th>Status</th>
                <th>Custodian</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // RESET POINTER
            $result->data_seek(0);
            while ($p = $result->fetch_assoc()):
            ?>
            <tr>
                <td><?= $p['asset_tag'] ?></td>
                <td><?= htmlspecialchars($p['asset_name']) ?></td>
                <td><?= $p['category_name'] ?></td>
                <td><?= $p['location'] ?></td>
                <td><?= strtoupper($p['status']) ?></td>
                <td><?= $p['assigned_user'] ?: '-' ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

        <!-- QR MODAL -->
        <div id="qrModal" style="
            display:none;
            position:fixed;
            inset:0;
            background:rgba(15,23,42,0.6);
            z-index:9999;
        ">
            <div style="
                background:#ffffff;
                max-width:420px;
                margin:10vh auto;
                padding:30px;
                border-radius:8px;
                text-align:center;
                position:relative;
            ">
                <button onclick="closeQR()" style="
                    position:absolute;
                    top:10px;
                    right:12px;
                    border:none;
                    background:none;
                    font-size:20px;
                    cursor:pointer;
                ">×</button>

                <h3 style="margin-bottom:20px;">Asset QR Code</h3>

                <img id="qrModalImg"
                    src=""
                    style="
                        width:260px;
                        height:260px;
                        object-fit:contain;
                        border:1px solid #e5e7eb;
                        padding:10px;
                        background:#fff;
                    ">

                <div id="qrModalTag"
                    style="
                        margin-top:12px;
                        font-family:'Courier New', monospace;
                        font-size:14px;
                        font-weight:700;
                        letter-spacing:1px;
                        color:#0f172a;
                    ">
                </div>

                <div style="margin-top:20px; display:flex; justify-content:center; gap:12px;">
                    <button onclick="printQR()" class="btn btn-add">Print Label</button>
                    <button onclick="closeQR()" class="btn btn-back">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
/* ===============================
   PRINT ASSET TABLE (CSV-LIKE)
   STABLE • NO NEW TAB • TABLE ONLY
=============================== */

function printTableOnly() {
    const printArea = document.getElementById('printTableArea');

    if (!printArea) {
        alert('Print table area tidak dijumpai.');
        return;
    }

    // Simpan page asal
    const originalContent = document.body.innerHTML;

    // Inject HTML khas untuk print
    document.body.innerHTML = `
        <html>
        <head>
            <title>Asset Inventory Report</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    padding: 24px;
                }
                h2 {
                    text-align: center;
                    margin-bottom: 20px;
                }
                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 12px;
                }
                th, td {
                    border: 1px solid #000;
                    padding: 6px 8px;
                    text-align: left;
                }
                th {
                    background: #0f172a;
                    color: #ffffff;
                }
                tr:nth-child(even) {
                    background: #f8fafc;
                }
                @media print {
                    body {
                        margin: 0;
                    }
                }
            </style>
        </head>
        <body>
            ${printArea.innerHTML}
        </body>
        </html>
    `;

    window.print();

    // Restore page
    document.body.innerHTML = originalContent;
    location.reload();
}
</script>

</body>
</html>