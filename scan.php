<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Asset Verification | Trackify</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/html5-qrcode"></script>

  <style>
    :root {
      --primary: #0f172a;
      --accent: #3b82f6;
      --slate-500: #64748b;
      --bg-gradient: radial-gradient(circle at top right, #f8fafc, #e2e8f0);
    }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--bg-gradient);
      margin: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      color: var(--primary);
      padding: 20px;
    }

    .container {
      width: 100%;
      max-width: 420px;
      text-align: center;
      animation: fadeIn 0.8s ease-out;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .header { margin-bottom: 40px; }

    .header h2 {
      font-family: 'Playfair Display', serif;
      font-size: 2rem;
      margin: 0 0 10px 0;
      letter-spacing: -1px;
    }

    .header p {
      font-size: 0.85rem;
      color: var(--slate-500);
      line-height: 1.6;
      margin: 0;
      font-weight: 400;
    }

    /* Premium Scanner Housing */
    #reader {
      border: 1px solid rgba(255, 255, 255, 0.8) !important;
      background: rgba(255, 255, 255, 0.4);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      border-radius: 32px;
      overflow: hidden;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.08);
      padding: 15px !important;
    }

    /* Library Customization */
    #reader video {
      border-radius: 20px;
      object-fit: cover;
    }

    #reader__scan_region {
        background: #000;
        border-radius: 20px;
    }

    .instruction-note {
      background: white;
      padding: 18px;
      border-radius: 20px;
      margin-top: 30px;
      font-size: 0.8rem;
      color: var(--primary);
      display: flex;
      align-items: center;
      gap: 12px;
      text-align: left;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);
      border: 1px solid rgba(0,0,0,0.03);
    }

    .status-dot {
      height: 10px;
      width: 10px;
      background-color: #10b981;
      border-radius: 50%;
      box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
      flex-shrink: 0;
    }

    .btn-return {
      margin-top: 50px;
      display: inline-flex;
      align-items: center;
      color: var(--slate-500);
      text-decoration: none;
      font-size: 0.75rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 1.5px;
      transition: all 0.3s;
    }

    .btn-return:hover {
      color: var(--primary);
      transform: translateX(-5px);
    }

    /* Hide the library button styling to keep it clean */
    #reader button {
        background: var(--primary) !important;
        border: none !important;
        padding: 10px 20px !important;
        border-radius: 8px !important;
        color: white !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 0.8rem !important;
        text-transform: uppercase !important;
        letter-spacing: 1px !important;
        cursor: pointer !important;
    }
  </style>
</head>
<body>

<div class="container">
  <div class="header">
    <h2>Verify Asset</h2>
    <p>Position the QR code within the frame for <br>instant technical data retrieval.</p>
  </div>

  <div id="reader"></div>

  <div class="instruction-note">
    <div class="status-dot"></div>
    <span><strong>System Active:</strong> Please grant camera permissions if prompted to initialize the sensor.</span>
  </div>

  <a class="btn-return" href="index.php">
    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="margin-right: 10px;">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path>
    </svg>
    Return to Gateway
  </a>
</div>

<script>
function onScanSuccess(decodedText, decodedResult) {
  // Visual feedback before redirection
  document.querySelector('.status-dot').style.backgroundColor = "#3b82f6";
  
  html5QrCode.stop().then(() => {
    window.location.href = decodedText;
  }).catch(() => {
    window.location.href = decodedText;
  });
}

const html5QrCode = new Html5Qrcode("reader");
const config = { 
  fps: 20, 
  qrbox: { width: 250, height: 250 },
  aspectRatio: 1.0 
};

html5QrCode.start(
  { facingMode: "environment" },
  config,
  onScanSuccess
);
</script>

</body>
</html>