<?php
// ha_converter.php
?>
<div id="mode-ha" class="mode-section">
  <h2>Home Assistant Custom Icon Converter (SVG)</h2>
  <p>
    PNG/JPG laden → auf gewünschte Größe skalieren (Seitenverhältnis bleibt erhalten, Rand bleibt transparent) →
    optional <b>Schwarz/Weiß</b>, invertieren, „schwarzes Symbol weiß“ oder Farbe mit der Pipette transparent machen
    → als <b>SVG</b> speichern für <code>hass-custom_icons</code>.
  </p>

  <input id="ha-fileInput" type="file" accept="image/*">

  <div class="controls-row">
    <label>
      Dateiname (ohne Endung):
      <input id="ha-fileNameInput" type="text" value="custom_icon">
    </label>
    <label>
      Icongröße (px):
      <input id="ha-sizeInput" type="number" min="8" max="512" value="32">
    </label>
    <div class="radio-group">
      <label><input type="radio" name="ha-colorMode" value="color" checked> Farbe beibehalten</label>
      <label><input type="radio" name="ha-colorMode" value="bw"> Schwarz/Weiß</label>
    </div>
  </div>

  <div class="controls-row">
    <button id="ha-invertBtn" disabled>Invertieren</button>
    <label>
      <input type="checkbox" id="ha-whiteSymbol" disabled>
      Schwarzes Symbol weiß (Hintergrund bleibt transparent)
    </label>
  </div>

  <div class="controls-row">
    <button id="ha-pipetteBtn" disabled>Pipette</button>
    <label>
      Pipetten-Schwellwert:
      <input id="ha-pipetteThreshold" type="range" min="0" max="255" value="40" disabled>
      <span id="ha-pipetteValue">40</span>
    </label>
    <div id="ha-pipetteColorPreview" style="width:20px;height:20px;border-radius:4px;border:1px solid #ccc;background:#ffffff;"></div>
  </div>

  <div class="preview-wrapper">
    <div class="preview-block">
      <div>Vorschau (in Originalgröße)</div>
      <!-- Vorschau-Canvas mit grauem Hintergrund -->
      <canvas id="ha-previewCanvas" width="32" height="32" style="width:32px;height:32px;"></canvas>
      <!-- Export-Canvas (unsichtbar, transparent) -->
      <canvas id="ha-exportCanvas" width="32" height="32" style="display:none;"></canvas>
    </div>
  </div>

  <button id="ha-downloadSvg" disabled>Als SVG speichern</button>

  <div class="footer">
    SVG enthält nur ein eingebettetes PNG-Image (keine Skripte). Für farbdynamische Vektor-Icons bräuchte man
    Pfade mit <code>currentColor</code>; hier geht es um vorhandene PNGs.
  </div>
</div>

<script>
  (function initHA() {
    const fileInput = document.getElementById('ha-fileInput');
    const fileNameInput = document.getElementById('ha-fileNameInput');
    const sizeInput = document.getElementById('ha-sizeInput');

    const previewCanvas = document.getElementById('ha-previewCanvas');
    const previewCtx = previewCanvas.getContext('2d');

    const exportCanvas = document.getElementById('ha-exportCanvas');
    const exportCtx = exportCanvas.getContext('2d');

    const downloadSvgBtn = document.getElementById('ha-downloadSvg');
    const colorModeInputs = document.querySelectorAll('input[name="ha-colorMode"]');
    const invertBtn = document.getElementById('ha-invertBtn');
    const whiteSymbolCheckbox = document.getElementById('ha-whiteSymbol');

    const pipetteBtn = document.getElementById('ha-pipetteBtn');
    const pipetteThresholdInput = document.getElementById('ha-pipetteThreshold');
    const pipetteValueSpan = document.getElementById('ha-pipetteValue');
    const pipetteColorPreview = document.getElementById('ha-pipetteColorPreview');

    let originalImage = null;
    let currentFileName = 'custom_icon';
    let currentColorMode = 'color';
    let currentSize = 32;
    let invertEnabled = false;
    let whiteSymbolEnabled = false;

    let pipetteEnabled = false;
    let pipetteColor = null; // {r,g,b}
    let pipetteThreshold = parseInt(pipetteThresholdInput.value, 10) || 40;

    function sanitizeFileName(name, fallback) {
      let v = (name || '').trim();
      if (!v) v = fallback;
      v = v.replace(/[\\/:*?"<>|]/g, '_');
      return v;
    }

    function updateSizeFromInput() {
      const val = parseInt(sizeInput.value, 10);
      if (!isNaN(val) && val >= 8 && val <= 512) {
        currentSize = val;
      } else {
        currentSize = 32;
      }
    }

    function resetPreview() {
      previewCanvas.width = currentSize;
      previewCanvas.height = currentSize;
      previewCanvas.style.width = currentSize + 'px';
      previewCanvas.style.height = currentSize + 'px';

      exportCanvas.width = currentSize;
      exportCanvas.height = currentSize;

      // Vorschau-Hintergrund leicht grau
      previewCtx.fillStyle = '#dddddd';
      previewCtx.fillRect(0, 0, previewCanvas.width, previewCanvas.height);
    }

    function updateInvertButtonLabel() {
      invertBtn.textContent = invertEnabled ? 'Inversion zurücksetzen' : 'Invertieren';
    }

    function updatePipetteButtonLabel() {
      pipetteBtn.textContent = pipetteEnabled ? 'Pipette aktiv (ins Icon klicken)' : 'Pipette';
    }

    function updatePipetteUIState() {
      const hasImage = !!originalImage;
      pipetteBtn.disabled = !hasImage;
      pipetteThresholdInput.disabled = !hasImage || !pipetteColor;
    }

    function updatePipettePreview() {
      if (pipetteColor) {
        pipetteColorPreview.style.background = `rgb(${pipetteColor.r}, ${pipetteColor.g}, ${pipetteColor.b})`;
      } else {
        pipetteColorPreview.style.background = '#ffffff';
      }
    }

    function processHAImage() {
      if (!originalImage) {
        resetPreview();
        downloadSvgBtn.disabled = true;
        invertBtn.disabled = true;
        whiteSymbolCheckbox.disabled = true;
        updatePipetteUIState();
        return;
      }

      updateSizeFromInput();

      // Canvasgrößen setzen
      previewCanvas.width = currentSize;
      previewCanvas.height = currentSize;
      previewCanvas.style.width = currentSize + 'px';
      previewCanvas.style.height = currentSize + 'px';

      exportCanvas.width = currentSize;
      exportCanvas.height = currentSize;

      const w = originalImage.naturalWidth;
      const h = originalImage.naturalHeight;
      const scale = Math.min(currentSize / w, currentSize / h);
      const newW = Math.max(1, Math.round(w * scale));
      const newH = Math.max(1, Math.round(h * scale));

      const offsetX = Math.floor((currentSize - newW) / 2);
      const offsetY = Math.floor((currentSize - newH) / 2);

      // Export-Canvas: transparenter Hintergrund, Bild zentriert
      exportCtx.clearRect(0, 0, currentSize, currentSize);
      exportCtx.drawImage(originalImage, 0, 0, w, h, offsetX, offsetY, newW, newH);

      let imgData = exportCtx.getImageData(0, 0, currentSize, currentSize);
      let data = imgData.data;
      const THRESHOLD_BW = 128;

      // 1) Pipette zuerst: gewählte Farbe + Schwellwert transparent machen
      if (pipetteColor) {
        const { r: pr, g: pg, b: pb } = pipetteColor;
        const thr = pipetteThreshold;
        const thrSq = thr * thr;

        for (let i = 0; i < data.length; i += 4) {
          const r = data[i];
          const g = data[i + 1];
          const b = data[i + 2];
          const a = data[i + 3];
          if (a === 0) continue;

          const dr = r - pr;
          const dg = g - pg;
          const db = b - pb;
          const distSq = dr * dr + dg * dg + db * db;

          if (distSq <= thrSq) {
            data[i + 3] = 0; // transparent
          }
        }
      }

      // 2) optional Schwarz/Weiß
      if (currentColorMode === 'bw') {
        for (let i = 0; i < data.length; i += 4) {
          const r = data[i];
          const g = data[i + 1];
          const b = data[i + 2];
          const a = data[i + 3];
          if (a === 0) continue;
          const gray = 0.299 * r + 0.587 * g + 0.114 * b;
          const v = gray >= THRESHOLD_BW ? 255 : 0;
          data[i] = data[i + 1] = data[i + 2] = v;
        }
      }

      // 3) optional invertieren (nur nicht-transparente Pixel)
      if (invertEnabled) {
        for (let i = 0; i < data.length; i += 4) {
          const a = data[i + 3];
          if (a === 0) continue;
          data[i]     = 255 - data[i];     // R
          data[i + 1] = 255 - data[i + 1]; // G
          data[i + 2] = 255 - data[i + 2]; // B
        }
      }

      // 4) schwarzes Symbol weiß färben (nur wirklich dunkle Pixel)
      if (whiteSymbolEnabled) {
        for (let i = 0; i < data.length; i += 4) {
          const r = data[i];
          const g = data[i + 1];
          const b = data[i + 2];
          const a = data[i + 3];
          if (a === 0) continue;
          const gray = 0.299 * r + 0.587 * g + 0.114 * b;
          if (gray < 80) {
            data[i] = data[i + 1] = data[i + 2] = 255;
          }
        }
      }

      // zurück ins Export-Canvas (transparent, nur Symbol / Alpha geändert)
      exportCtx.putImageData(imgData, 0, 0);

      // Vorschau: grauer Hintergrund + Exportbild darüber
      previewCtx.fillStyle = '#dddddd';
      previewCtx.fillRect(0, 0, previewCanvas.width, previewCanvas.height);
      previewCtx.drawImage(exportCanvas, 0, 0);

      downloadSvgBtn.disabled = false;
      invertBtn.disabled = false;
      whiteSymbolCheckbox.disabled = false;
      updatePipetteUIState();
    }

    fileNameInput.addEventListener('input', () => {
      currentFileName = sanitizeFileName(fileNameInput.value, 'custom_icon');
    });

    sizeInput.addEventListener('input', () => {
      updateSizeFromInput();
      processHAImage();
    });

    colorModeInputs.forEach(r => {
      r.addEventListener('change', () => {
        currentColorMode = document.querySelector('input[name="ha-colorMode"]:checked').value;
        processHAImage();
      });
    });

    invertBtn.addEventListener('click', () => {
      invertEnabled = !invertEnabled;
      updateInvertButtonLabel();
      processHAImage();
    });

    whiteSymbolCheckbox.addEventListener('change', () => {
      whiteSymbolEnabled = whiteSymbolCheckbox.checked;
      processHAImage();
    });

    pipetteBtn.addEventListener('click', () => {
      pipetteEnabled = !pipetteEnabled;
      updatePipetteButtonLabel();
    });

    pipetteThresholdInput.addEventListener('input', () => {
      pipetteThreshold = parseInt(pipetteThresholdInput.value, 10) || 0;
      pipetteValueSpan.textContent = pipetteThreshold;
      if (pipetteColor) {
        processHAImage();
      }
    });

    previewCanvas.addEventListener('click', (ev) => {
      if (!pipetteEnabled || !originalImage) return;

      const rect = previewCanvas.getBoundingClientRect();
      const scaleX = previewCanvas.width / rect.width;
      const scaleY = previewCanvas.height / rect.height;
      const x = Math.floor((ev.clientX - rect.left) * scaleX);
      const y = Math.floor((ev.clientY - rect.top) * scaleY);

      // aus Export-Canvas lesen (da dort die echte Transparenz vorliegt)
      const pixel = exportCtx.getImageData(x, y, 1, 1).data;
      const a = pixel[3];
      if (a === 0) {
        // auf komplett transparent geklickt → Pipette nicht setzen
        return;
      }

      pipetteColor = { r: pixel[0], g: pixel[1], b: pixel[2] };
      updatePipettePreview();
      pipetteThresholdInput.disabled = false;
      processHAImage();
    });

    fileInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
          originalImage = img;
          invertEnabled = false;
          whiteSymbolEnabled = false;
          pipetteEnabled = false;
          pipetteColor = null;
          whiteSymbolCheckbox.checked = false;
          pipetteThresholdInput.disabled = true;
          updateInvertButtonLabel();
          updatePipetteButtonLabel();
          updatePipettePreview();
          processHAImage();
        };
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });

    downloadSvgBtn.addEventListener('click', () => {
      if (!originalImage) return;
      // PNG aus dem Export-Canvas (transparent, kein grauer Hintergrund)
      const pngDataUrl = exportCanvas.toDataURL('image/png');
      const base64 = pngDataUrl.replace(/^data:image\/png;base64,/, '');

      const size = currentSize;
      const svg =
        '<?xml version="1.0" encoding="UTF-8"?>\n' +
        '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" ' +
        'width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + ' ' + size + '">\n' +
        '  <image x="0" y="0" width="' + size + '" height="' + size + '" ' +
        'href="data:image/png;base64,' + base64 + '" xlink:href="data:image/png;base64,' + base64 + '"/>\n' +
        '</svg>\n';

      const blob = new Blob([svg], { type: 'image/svg+xml' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = currentFileName + '.svg';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });

    // Initial
    updateSizeFromInput();
    resetPreview();
    updateInvertButtonLabel();
    updatePipetteButtonLabel();
    updatePipettePreview();
    updatePipetteUIState();
  })();
</script>
