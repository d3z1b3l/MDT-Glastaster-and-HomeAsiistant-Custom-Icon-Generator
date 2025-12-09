<?php
// index.php
?>
<!DOCTYPE html>
<html lang="de">
<head>
  <meta charset="UTF-8">
  <title>Icon Tools – Glastaster II & Home Assistant</title>
  <style>
    body {
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      margin: 20px;
      background: #f5f5f5;
      color: #333;
    }
    .container {
      max-width: 900px;
      margin: 0 auto;
      background: #ffffff;
      padding: 20px;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }
    h1 {
      font-size: 22px;
      margin-top: 0;
      margin-bottom: 6px;
    }
    h2 {
      font-size: 18px;
      margin-bottom: 6px;
    }
    p {
      font-size: 14px;
      line-height: 1.5;
      margin-top: 4px;
      margin-bottom: 8px;
    }
    .mode-switch {
      display: flex;
      gap: 10px;
      margin: 10px 0 16px;
      flex-wrap: wrap;
    }
    .mode-btn {
      padding: 8px 14px;
      border-radius: 999px;
      border: 1px solid #2563eb;
      font-size: 14px;
      cursor: pointer;
      background: white;
      color: #2563eb;
    }
    .mode-btn.active {
      background: #2563eb;
      color: white;
    }
    .mode-section {
      display: none;
      margin-top: 10px;
      padding-top: 10px;
      border-top: 1px solid #e5e7eb;
    }
    .mode-section.active {
      display: block;
    }
    input[type="file"] {
      margin: 10px 0 12px;
    }
    .controls-row {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
      margin-bottom: 10px;
    }
    .controls-row label {
      font-size: 13px;
    }
    .controls-row input[type="text"],
    .controls-row input[type="number"] {
      padding: 4px 8px;
      font-size: 13px;
      border-radius: 8px;
      border: 1px solid #ccc;
      min-width: 120px;
    }
    .controls-row .radio-group {
      display: flex;
      gap: 10px;
      align-items: center;
      font-size: 13px;
    }
    .preview-wrapper {
      display: flex;
      gap: 20px;
      align-items: flex-start;
      margin-top: 10px;
      flex-wrap: wrap;
    }
    .preview-block {
      text-align: center;
      font-size: 13px;
    }
    canvas {
      border: 1px solid #ccc;
      image-rendering: pixelated;
      image-rendering: crisp-edges;
      background: #fff;
    }
    button {
      display: inline-block;
      padding: 8px 14px;
      border-radius: 999px;
      border: none;
      font-size: 14px;
      cursor: pointer;
      margin-top: 4px;
      text-decoration: none;
      text-align: center;
      background: #2563eb;
      color: white;
    }
    button:disabled {
      background: #9ca3af;
      cursor: not-allowed;
    }
    .footer {
      margin-top: 14px;
      font-size: 12px;
      color: #666;
    }
  </style>
</head>
<body>
<div class="container">
  <h1>Icon Tools</h1>
  <p>Wähle oben den Modus aus:</p>

  <div class="mode-switch">
    <button class="mode-btn active" data-mode="glastaster">Glastaster II Smart Icon Converter</button>
    <button class="mode-btn" data-mode="ha">Home Assistant Custom Icon Converter (SVG)</button>
  </div>

  <?php include 'glastaster.php'; ?>
  <?php include 'ha_converter.php'; ?>
</div>

<script>
  // Modus-Umschaltung
  const modeButtons = document.querySelectorAll('.mode-btn');
  const modeSections = {
    glastaster: document.getElementById('mode-glastaster'),
    ha: document.getElementById('mode-ha')
  };

  modeButtons.forEach(btn => {
    btn.addEventListener('click', () => {
      const mode = btn.dataset.mode;
      modeButtons.forEach(b => b.classList.toggle('active', b === btn));
      Object.keys(modeSections).forEach(m => {
        modeSections[m].classList.toggle('active', m === mode);
      });
    });
  });
</script>
</body>
</html>
