<?php
// glastaster.php
?>
<div id="mode-glastaster" class="mode-section active">
  <h2>Glastaster II Smart Icon Converter</h2>
  <p>
    PNG/JPG laden → auf <b>64×64</b> skalieren (Seitenverhältnis bleibt erhalten, Rand bleibt weiß) →
    in <b>Schwarz/Weiß</b> umwandeln → als <b>BMP</b> speichern (für MDT Glastaster DCA).
  </p>

  <input id="gt-fileInput" type="file" accept="image/*">

  <div class="controls-row">
    <label>
      Dateiname (ohne Endung):
      <input id="gt-fileNameInput" type="text" value="icon_64x64">
    </label>
  </div>

  <div class="preview-wrapper">
    <div class="preview-block">
      <div>Original (eingepasst)</div>
      <canvas id="gt-previewCanvas" width="128" height="128"></canvas>
    </div>
    <div class="preview-block">
      <div>64×64 SW (Export)</div>
      <canvas id="gt-outputCanvas" width="64" height="64"></canvas><br>
      <button id="gt-downloadBmp" disabled>Als BMP speichern</button>
    </div>
  </div>

  <div class="footer">
    Hinweis: Das BMP ist 24-bit SW (Schwarz/Weiß). Falls der DCA extrem pingelig ist, kann man bei Bedarf
    später noch auf echte 1-Bit-BMPs gehen.
  </div>
</div>

<script>
  (function initGlastaster() {
    const TARGET_SIZE = 64;
    const THRESHOLD = 128;

    const fileInput = document.getElementById('gt-fileInput');
    const fileNameInput = document.getElementById('gt-fileNameInput');
    const previewCanvas = document.getElementById('gt-previewCanvas');
    const outputCanvas = document.getElementById('gt-outputCanvas');
    const downloadBmpBtn = document.getElementById('gt-downloadBmp');

    const previewCtx = previewCanvas.getContext('2d');
    const outputCtx = outputCanvas.getContext('2d');

    let bwImageData = null;
    let currentFileName = 'icon_64x64';

    function sanitizeFileName(name, fallback) {
      let v = (name || '').trim();
      if (!v) v = fallback;
      v = v.replace(/[\\/:*?"<>|]/g, '_');
      return v;
    }

    function resetCanvases() {
      previewCtx.fillStyle = '#ffffff';
      previewCtx.fillRect(0, 0, previewCanvas.width, previewCanvas.height);

      outputCtx.fillStyle = '#ffffff';
      outputCtx.fillRect(0, 0, outputCanvas.width, outputCanvas.height);
    }

    resetCanvases();

    fileNameInput.addEventListener('input', () => {
      currentFileName = sanitizeFileName(fileNameInput.value, 'icon_64x64');
    });

    fileInput.addEventListener('change', (e) => {
      const file = e.target.files[0];
      if (!file) return;

      const reader = new FileReader();
      reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => processImage(img);
        img.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });

    function processImage(img) {
      resetCanvases();
      bwImageData = null;
      downloadBmpBtn.disabled = true;

      const w = img.naturalWidth;
      const h = img.naturalHeight;
      const scale = Math.min(TARGET_SIZE / w, TARGET_SIZE / h);
      const newW = Math.max(1, Math.round(w * scale));
      const newH = Math.max(1, Math.round(h * scale));

      // Vorschau (2x)
      const previewScale = 2;
      const previewW = newW * previewScale;
      const previewH = newH * previewScale;
      const previewOffsetX = Math.floor((previewCanvas.width - previewW) / 2);
      const previewOffsetY = Math.floor((previewCanvas.height - previewH) / 2);

      previewCtx.fillStyle = '#ffffff';
      previewCtx.fillRect(0, 0, previewCanvas.width, previewCanvas.height);
      previewCtx.drawImage(img, 0, 0, w, h, previewOffsetX, previewOffsetY, previewW, previewH);

      // 64×64 Output
      const offsetX = Math.floor((TARGET_SIZE - newW) / 2);
      const offsetY = Math.floor((TARGET_SIZE - newH) / 2);

      outputCtx.fillStyle = '#ffffff';
      outputCtx.fillRect(0, 0, TARGET_SIZE, TARGET_SIZE);
      outputCtx.drawImage(img, 0, 0, w, h, offsetX, offsetY, newW, newH);

      const imgData = outputCtx.getImageData(0, 0, TARGET_SIZE, TARGET_SIZE);
      const data = imgData.data;

      for (let i = 0; i < data.length; i += 4) {
        const r = data[i];
        const g = data[i + 1];
        const b = data[i + 2];
        const gray = 0.299 * r + 0.587 * g + 0.114 * b;
        const v = gray >= THRESHOLD ? 255 : 0;
        data[i] = data[i + 1] = data[i + 2] = v;
        data[i + 3] = 255;
      }

      bwImageData = imgData;
      outputCtx.putImageData(bwImageData, 0, 0);
      downloadBmpBtn.disabled = false;
    }

    downloadBmpBtn.addEventListener('click', () => {
      if (!bwImageData) return;
      const bmpBlob = imageDataToBmpBlob(bwImageData, TARGET_SIZE, TARGET_SIZE);
      const url = URL.createObjectURL(bmpBlob);

      const a = document.createElement('a');
      a.href = url;
      a.download = currentFileName + '.bmp';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    });

    function imageDataToBmpBlob(imageData, width, height) {
      const rowSize = ((24 * width + 31) >> 5) << 2;
      const pixelArraySize = rowSize * height;
      const fileSize = 54 + pixelArraySize;

      const buffer = new ArrayBuffer(fileSize);
      const dv = new DataView(buffer);

      let offset = 0;

      // BMP Header
      dv.setUint8(offset++, 0x42); // 'B'
      dv.setUint8(offset++, 0x4D); // 'M'
      dv.setUint32(offset, fileSize, true); offset += 4;
      dv.setUint32(offset, 0, true); offset += 4;
      dv.setUint32(offset, 54, true); offset += 4;

      // DIB Header (BITMAPINFOHEADER)
      dv.setUint32(offset, 40, true); offset += 4;
      dv.setInt32(offset, width, true); offset += 4;
      dv.setInt32(offset, -height, true); offset += 4; // top-down
      dv.setUint16(offset, 1, true); offset += 2; // planes
      dv.setUint16(offset, 24, true); offset += 2; // bpp
      dv.setUint32(offset, 0, true); offset += 4; // no compression
      dv.setUint32(offset, pixelArraySize, true); offset += 4;
      dv.setInt32(offset, 2835, true); offset += 4;
      dv.setInt32(offset, 2835, true); offset += 4;
      dv.setUint32(offset, 0, true); offset += 4;
      dv.setUint32(offset, 0, true); offset += 4;

      // Pixel-Daten (BGR)
      const data = imageData.data;
      let dataOffset = 54;

      for (let y = 0; y < height; y++) {
        const rowStart = dataOffset;
        for (let x = 0; x < width; x++) {
          const i = (y * width + x) * 4;
          const r = data[i];
          const g = data[i + 1];
          const b = data[i + 2];

          dv.setUint8(dataOffset++, b);
          dv.setUint8(dataOffset++, g);
          dv.setUint8(dataOffset++, r);
        }
        while ((dataOffset - rowStart) < rowSize) {
          dv.setUint8(dataOffset++, 0);
        }
      }

      return new Blob([buffer], { type: 'image/bmp' });
    }
  })();
</script>
