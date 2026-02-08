<?php
session_start();
include '../db.php';
include 'lib/qrlib.php';

/* ===============================
   AUTH GUARD
   =============================== */
if (!isset($_SESSION['admin']['admin_id'])) {
    die("Unauthorized access. Please login again.");
}

$registered_by = $_SESSION['admin']['admin_id'];

/* ===============================
   HANDLE FORM SUBMIT
   =============================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $assigned_to = !empty($_POST['assigned_to']) ? $_POST['assigned_to'] : NULL;

    $stmt = $conn->prepare("
        INSERT INTO assets (
            asset_name, category_id, brand, model, serial_number,
            location, department, status, condition_status,
            purchase_date, purchase_cost, supplier, warranty_expiry,
            remarks, assigned_to, registered_by
        )
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "sissssssssdsssii",
        $_POST['asset_name'],
        $_POST['category_id'],
        $_POST['brand'],
        $_POST['model'],
        $_POST['serial_number'],
        $_POST['location'],
        $_POST['department'],
        $_POST['status'],
        $_POST['condition_status'],
        $_POST['purchase_date'],
        $_POST['purchase_cost'],
        $_POST['supplier'],
        $_POST['warranty_expiry'],
        $_POST['remarks'],
        $assigned_to,
        $registered_by
    );

    $stmt->execute();
    $asset_id = $conn->insert_id;

    /* ===============================
       GENERATE ASSET TAG
       =============================== */
    $stmt = $conn->prepare("SELECT prefix FROM asset_categories WHERE category_id = ?");
    $stmt->bind_param("i", $_POST['category_id']);
    $stmt->execute();
    $cat = $stmt->get_result()->fetch_assoc();

    $prefix  = $cat['prefix'] ?? 'AST';
    $year    = date('Y');
    $running = str_pad($asset_id, 5, '0', STR_PAD_LEFT);
    $asset_tag = "{$prefix}-{$year}-{$running}";

    $stmt = $conn->prepare("UPDATE assets SET asset_tag = ? WHERE asset_id = ?");
$stmt->bind_param("si", $asset_tag, $asset_id);
$stmt->execute();

/* ===============================
   GENERATE QR CODE
=============================== */

// Pastikan folder temp wujud
$qr_dir = __DIR__ . "/temp/";
if (!is_dir($qr_dir)) {
    mkdir($qr_dir, 0777, true);
}

// Nama fail QR ikut asset_id
$qr_file = $qr_dir . "qr_asset_" . $asset_id . ".png";

// 🔴 URL PENUH ke view.php (INI YANG PENTING)
$qr_data = "http://localhost/trackify/view.php?type=asset&id=" . $asset_id;

// Generate QR
QRcode::png(
    $qr_data,
    $qr_file,
    QR_ECLEVEL_L,
    6
);

// Redirect lepas siap semua
header("Location: assets.php");
exit;
}

/* ===============================
   DATA FOR FORM
   =============================== */
$categories = $conn->query("
    SELECT category_id, category_name, prefix
    FROM asset_categories
    WHERE status = 'active'
    ORDER BY category_name
");

$users = $conn->query("
    SELECT user_id, staff_no, name
    FROM users
    WHERE status = 'active'
    ORDER BY name
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Asset Registration | Trackify Premium</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --slate-900: #0f172a;
            --slate-600: #475569;
            --slate-200: #e2e8f0;
            --gold-subtle: #94a3b8;
            --bg-soft: #fcfcfc;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-soft);
            color: var(--slate-900);
            margin: 0;
            padding: 60px 0;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 40px;
        }

        /* Header Style */
        .form-header {
            border-bottom: 1px solid var(--slate-200);
            padding-bottom: 30px;
            margin-bottom: 50px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .form-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin: 0;
            font-weight: 600;
        }

        .btn-back {
            text-decoration: none;
            color: var(--gold-subtle);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* Form Layout */
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            color: var(--slate-900);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .section-title::after {
            content: "";
            height: 1px;
            background: var(--slate-200);
            flex-grow: 1;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-bottom: 40px;
        }

        .full-width { grid-column: span 3; }
        .two-thirds { grid-column: span 2; }

        /* Input Elements */
        .form-group { margin-bottom: 20px; }

        label {
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            color: var(--slate-600);
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 0;
            border: none;
            border-bottom: 1.5px solid var(--slate-200);
            background: transparent;
            font-size: 0.95rem;
            border-radius: 0;
            transition: border-color 0.3s ease;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-bottom-color: var(--slate-900);
        }

        input[readonly] {
            color: var(--gold-subtle);
            font-family: 'Courier New', Courier, monospace;
            letter-spacing: 1px;
        }

        /* Custom Styling for Select */
        select { cursor: pointer; }

        /* Actions */
        .form-footer {
            margin-top: 50px;
            padding-top: 30px;
            display: flex;
            justify-content: flex-end;
        }

        .btn-submit {
            background: var(--slate-900);
            color: white;
            padding: 18px 45px;
            border: none;
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: #334155;
        }

        /* Tooltip-like hint */
        .hint {
            font-size: 0.7rem;
            color: #94a3b8;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="form-header">
        <div>
            <h2>New Asset Entry</h2>
            <p style="color: #64748b; margin: 8px 0 0 0; font-weight: 300;">Fill in the official credentials for inventory registration.</p>
        </div>
        <a href="assets.php" class="btn-back">Return to Index</a>
    </div>

    <form method="post">
        
        <div class="section-title">Identity & Classification</div>
        <div class="grid-3">
            <div class="form-group">
                <label>Asset Class</label>
                <select name="category_id" id="category" required>
                    <option value="">Select Asset Class</option>
                    <?php while ($c = $categories->fetch_assoc()): ?>
                        <option 
                            value="<?= $c['category_id'] ?>"
                            data-class="<?= htmlspecialchars($c['category_name']) ?>"
                            data-prefix="<?= htmlspecialchars($c['prefix']) ?>"
                        >
                            <?= htmlspecialchars($c['category_name']) ?>
                        </option>
                    <?php endwhile; ?>
            </select>
            </div>
            <div class="form-group">
                <label>Model / Specification</label>
                <select name="model" id="model_select" required>
                <option value="">Select Model / Specification</option>
            </select>
            </div>
            <div class="form-group">
                <label>Generated Tag</label>
                <input type="text" id="asset_tag_preview" readonly placeholder="PREFIX-YYYY-00000">
            </div>
            <div class="form-group">
                <label>Serial Number</label>
                <input name="serial_number" placeholder="Enter S/N">
            </div>
            <div class="form-group two-thirds">
                <label>Formal Asset Name</label>
                <input name="asset_name" placeholder="Full descriptive name" required>
            </div>
            <div class="form-group">
                <label>Brand / Manufacturer</label>
                <input name="brand" placeholder="e.g. Dell, Logitech">
            </div>
        </div>

        <div class="section-title">Deployment & Custody</div>
        <div class="grid-3">
            <div class="form-group">
                <label>Physical Location</label>
                <input name="location" placeholder="Floor, Room or Wing">
            </div>
            <div class="form-group">
                <label>Department</label>
                <input name="department" placeholder="Department code/name">
            </div>
            <div class="form-group">
                <label>Primary Custodian</label>
                <select name="assigned_to">
                    <option value="">Unassigned</option>
                    <?php while ($u = $users->fetch_assoc()): ?>
                        <option value="<?= $u['user_id'] ?>">
                            <?= htmlspecialchars($u['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Operational Status</label>
                <select name="status">
                    <option value="ready">Ready To Deploy</option>
                    <option value="deployed">Deployed</option>
                    <option value="maintenance">Under Maintenance</option>
                    <option value="pending_disposal">Pending Disposal</option>
                    <option value="disposed">Disposed / Archived</option>
                </select>
            </div>
            <div class="form-group">
                <label>Physical Condition</label>
                <select name="condition_status">
                    <option value="new">New</option>
                    <option value="good" selected>Good</option>
                    <option value="fair">Fair</option>
                    <option value="poor">Faulty</option>
                </select>
            </div>
        </div>

        <div class="section-title">Financial Audit</div>
        <div class="grid-3">
            <div class="form-group">
                <label>Acquisition Date</label>
                <input type="date" name="purchase_date">
            </div>
            <div class="form-group">
                <label>Valuation (MYR)</label>
                <input type="number" step="0.01" name="purchase_cost" placeholder="0.00">
            </div>
            <div class="form-group">
                <label>Warranty Expiration</label>
                <input type="date" name="warranty_expiry">
            </div>
            <div class="form-group full-width">
                <label>Additional Executive Notes</label>
                <textarea name="remarks" placeholder="Notes for audit trails..."></textarea>
            </div>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn-submit">Register Record</button>
        </div>

    </form>
</div>

<script>
/* ===============================
   ASSET CLASS → MODEL → BRAND MAP
   =============================== */

const ASSET_TEMPLATES = {

    "Laptop": {
        asset_name: "Corporate Laptop",
        models: [
            // Apple
            { name: "MacBook Air M3 13\" | 8GB RAM | 512GB SSD + Charger", brand: "Apple" },
            { name: "MacBook Air M3 13\" | 16GB RAM | 512GB SSD + Charger", brand: "Apple" },
            { name: "MacBook Air M3 15\" | 16GB RAM | 512GB SSD + Charger", brand: "Apple" },

            { name: "MacBook Pro M3 14\" | 16GB RAM | 512GB SSD + Charger", brand: "Apple" },
            { name: "MacBook Pro M3 Pro 14\" | 18GB RAM | 1TB SSD + Charger", brand: "Apple" },
            { name: "MacBook Pro M3 Max 16\" | 36GB RAM | 1TB SSD + Charger", brand: "Apple" },

            // HP
            { name: "HP EliteBook 840 G10 | i7 | 16GB RAM | 512GB SSD + Charger", brand: "HP" },
            { name: "HP EliteBook 840 G11 | i7 | 16GB RAM | 512GB SSD + Charger", brand: "HP" },
            { name: "HP Dragonfly G4 | i7 | 16GB RAM | 1TB SSD + Charger", brand: "HP" },
            { name: "HP ZBook Firefly G10 | i7 | 32GB RAM | 1TB SSD + Charger", brand: "HP" }
        ]
    },

    "Tablet": {
        asset_name: "Corporate Tablet",
        models: [
            // Apple
            { name: "iPad Pro M4 11\" | 256GB | Wi-Fi + Charger", brand: "Apple" },
            { name: "iPad Pro M4 13\" | 256GB | Wi-Fi + Charger", brand: "Apple" },
            { name: "iPad Air M2 11\" | 256GB | Wi-Fi + Charger", brand: "Apple" },
            { name: "iPad Air M2 13\" | 256GB | Wi-Fi + Charger", brand: "Apple" },
            { name: "iPad Gen 10 | 256GB | Wi-Fi + Charger", brand: "Apple" },

            // Samsung
            { name: "Galaxy Tab S9 | 256GB | Wi-Fi + Charger", brand: "Samsung" },
            { name: "Galaxy Tab S10 Ultra | 256GB | Wi-Fi + Charger", brand: "Samsung" },
            { name: "Galaxy Tab S9 FE | 256GB | Wi-Fi + Charger", brand: "Samsung" }
        ]
    },

    "Monitor": {
        asset_name: "Corporate Monitor",
        models: [
            { name: "Dell UltraSharp U2424H | 24\" | FHD IPS", brand: "Dell" },
            { name: "Dell UltraSharp U2724D | 27\" | QHD IPS", brand: "Dell" },
            { name: "HP E24 G5 | 24\" | FHD IPS", brand: "HP" },
            { name: "Samsung ViewFinity S8 | 27\" | 4K UHD", brand: "Samsung" }
        ]
    },

    "Extension Wire": {
        asset_name: "Extension Wire (SIRIM)",
        models: [
            { name: "Schneider APC Extension | 6-Way | Surge Protected | SIRIM", brand: "Schneider Electric" },
            { name: "Belkin Surge Protector | 6-Way | SIRIM", brand: "Belkin" },
            { name: "UMS Heavy Duty Extension | 6-Way | SIRIM", brand: "UMS" }
        ]
    },

    "PA System": {
        asset_name: "PA System",
        models: [
            { name: "Bose S1 Pro+ | Portable Event Speaker", brand: "Bose" },
            { name: "JBL EON One | Portable PA System", brand: "JBL" },
            { name: "Jabra Speak 750 | Conference Speaker", brand: "Jabra" },
            { name: "Logitech Rally Bar | Conference Room System", brand: "Logitech" },
            { name: "Yamaha / TOA | Hall PA System", brand: "Yamaha / TOA" }
        ]
    },

    "USB Hub": {
        asset_name: "USB-C Hub",
        models: [
            { name: "Ugreen USB-C Hub | 7-in-1 | 4K@60Hz", brand: "Ugreen" },
            { name: "Ugreen Revodok Pro | Thunderbolt Dock", brand: "Ugreen" }
        ]
    },

    "Ethernet Cable": {
        asset_name: "Ethernet Cable (High Duty)",
        models: [
            { name: "Ugreen Cat 7 Braided | 2m", brand: "Ugreen" },
            { name: "Ugreen Cat 8 Braided | 2m", brand: "Ugreen" },
            { name: "Linkup Cat 8 Shielded | 2m", brand: "Linkup" }
        ]
    },

    "HDMI Cable": {
        asset_name: "HDMI Cable",
        models: [
            { name: "Ugreen HDMI 2.1 | 8K@60Hz | Nylon Braided | 2m", brand: "Ugreen" }
        ]
    }

};


/* ===============================
   ELEMENT REFERENCES
   =============================== */

const categorySelect = document.getElementById('category');
const modelSelect    = document.getElementById('model_select');
const nameField      = document.querySelector('input[name="asset_name"]');
const brandField     = document.querySelector('input[name="brand"]');
const tagPreview     = document.getElementById('asset_tag_preview');

let currentModels = [];

/* ===============================
   ON ASSET CLASS CHANGE
   =============================== */

categorySelect.addEventListener('change', function () {
    const selected   = this.options[this.selectedIndex];
    const assetClass = selected.getAttribute('data-class');
    const prefix     = selected.getAttribute('data-prefix');

    // Reset fields
    modelSelect.innerHTML = '<option value="">Select Model / Specification</option>';
    brandField.value = '';
    brandField.readOnly = true;

    if (ASSET_TEMPLATES[assetClass]) {
        const template = ASSET_TEMPLATES[assetClass];

        // Asset Name
        nameField.value = template.asset_name;
        nameField.readOnly = true;

        // Populate models
        currentModels = template.models;
        template.models.forEach((m, index) => {
            const opt = document.createElement('option');
            opt.value = index;
            opt.textContent = m.name;
            modelSelect.appendChild(opt);
        });
    } else {
        nameField.value = '';
        nameField.readOnly = false;
        currentModels = [];
    }

    // Asset Tag Preview
    if (prefix) {
        const year = new Date().getFullYear();
        tagPreview.value = prefix + '-' + year + '-XXXXX';
    } else {
        tagPreview.value = '';
    }
});

/* ===============================
   ON MODEL CHANGE → AUTO BRAND
   =============================== */

modelSelect.addEventListener('change', function () {
    const idx = this.value;

    if (currentModels[idx]) {
        // ✔ Formal Asset Name ikut model
        nameField.value = currentModels[idx].name;
        nameField.readOnly = true;

        // ✔ Brand ikut model
        brandField.value = currentModels[idx].brand;
        brandField.readOnly = true;
    } else {
        nameField.value = '';
        brandField.value = '';
        nameField.readOnly = false;
        brandField.readOnly = false;
    }
});
</script>

</body>
</html>