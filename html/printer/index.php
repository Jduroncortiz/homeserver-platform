<?php
session_start();
$statusMessage = $_SESSION['print_status'] ?? '';
unset($_SESSION['print_status']);
$pageTitle = 'Printer';
$activeSection = 'printer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Printer</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/printer/style.css">
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>

  <main>
    <section class="dashboard">
      <div class="printer-layout">
        <div class="printer-grid">
          <section class="printer-panel">
            <h2>Print a PDF</h2>
            <?php if ($statusMessage): ?>
              <div id="status-message"><?= $statusMessage ?></div>
            <?php endif; ?>
            <form method="post" action="/printer/print.php" enctype="multipart/form-data" onsubmit="return validatePrintForm()">
              <div class="printer-grid">
                <div class="printer-field">
                  <label for="pdf_file">PDF file</label>
                  <div id="dropzone" class="dropzone">
                    <p>Drag & drop a PDF here, or click to browse.</p>
                    <input id="pdf_file" name="pdf_file" type="file" accept="application/pdf" hidden>
                  </div>
                </div>

                <div class="printer-field">
                  <label for="tray">Tray</label>
                  <select id="tray" name="tray">
                    <option value="main">Tray 1 (normal)</option>
                    <option value="mp">MP tray (manual)</option>
                  </select>
                </div>

                <div class="printer-field">
                  <label for="duplex">Print mode</label>
                  <select id="duplex" name="duplex">
                    <option value="single">Single-sided</option>
                    <option value="double">Double-sided</option>
                  </select>
                </div>

                <div class="printer-field">
                  <label for="resolution">Resolution</label>
                  <select id="resolution" name="resolution">
                    <option value="600dpi">600 dpi</option>
                    <option value="1200dpi">1200 dpi</option>
                  </select>
                </div>

                <div class="printer-field">
                  <label for="density">Density (1-10)</label>
                  <input id="density" type="number" name="density" min="1" max="10">
                </div>

                <div class="printer-field">
                  <label for="pages">Pages to print</label>
                  <input id="pages" type="text" name="pages" placeholder="Leave blank to print all, or use 1-3,5">
                </div>

                <div class="printer-actions">
                  <button id="printButton" type="submit" disabled>Print</button>
                </div>
              </div>
            </form>
          </section>

          <section class="printer-panel">
            <h2>Printer status</h2>
            <div class="printer-status">
              <span id="printerStatusPill" class="status-pill">Checking...</span>
              <strong id="printerQueueLabel">Queue: not configured</strong>
              <span id="printerStatusMessage" class="printer-help">Loading printer status.</span>
            </div>
            <button id="refreshPrinterStatus" type="button" class="secondary-button">Refresh status</button>
          </section>
        </div>

        <div class="printer-grid">
          <details class="printer-panel printer-config-panel">
            <summary>Printer configuration</summary>
            <p class="printer-help">This Raspberry Pi should own the USB printer through CUPS. The web app submits jobs to that local CUPS service; it does not talk to a second Raspberry Pi anymore.</p>
            <form id="printerConfigForm" class="printer-grid">
              <div class="printer-field">
                <label for="connectionMode">CUPS connection</label>
                <select id="connectionMode">
                  <option value="local_socket">Local CUPS on this Raspberry Pi</option>
                  <option value="network">Remote CUPS server</option>
                </select>
              </div>

              <div class="printer-field" id="cupsServerField">
                <label for="cupsServer">Remote CUPS server</label>
                <input id="cupsServer" type="text" placeholder="cups-host:631">
              </div>

              <div class="printer-field">
                <label for="queue">Printer queue</label>
                <input id="queue" type="text" placeholder="USB_Printer_Queue">
                <span id="detectedPrinters" class="printer-help"></span>
              </div>

              <div class="printer-field">
                <label for="defaultTray">Default tray</label>
                <select id="defaultTray">
                  <option value="main">Tray 1 (normal)</option>
                  <option value="mp">MP tray (manual)</option>
                </select>
              </div>

              <div class="printer-field">
                <label for="defaultDuplex">Default print mode</label>
                <select id="defaultDuplex">
                  <option value="single">Single-sided</option>
                  <option value="double">Double-sided</option>
                </select>
              </div>

              <div class="printer-field">
                <label for="defaultResolution">Default resolution</label>
                <select id="defaultResolution">
                  <option value="600dpi">600 dpi</option>
                  <option value="1200dpi">1200 dpi</option>
                </select>
              </div>

              <div class="printer-field">
                <label for="defaultDensity">Default density</label>
                <input id="defaultDensity" type="number" min="1" max="10">
              </div>

              <div class="printer-actions">
                <button type="submit">Save configuration</button>
              </div>
            </form>
          </details>

          <section class="preview">
            <iframe id="preview" title="PDF preview" style="display:none;"></iframe>
          </section>
        </div>
      </div>
    </section>
  </main>

  <script>
    const fileInput = document.getElementById('pdf_file');
    const dropzone = document.getElementById('dropzone');
    const preview = document.getElementById('preview');
    const printButton = document.getElementById('printButton');

    function setSelectedFile(pdfFile) {
      const transfer = new DataTransfer();
      transfer.items.add(pdfFile);
      fileInput.files = transfer.files;
      preview.src = URL.createObjectURL(pdfFile);
      preview.style.display = 'block';
      printButton.disabled = false;
    }

    function validatePrintForm() {
      const file = fileInput.files[0];
      if (!file || !(file.type === 'application/pdf' || /\.pdf$/i.test(file.name))) {
        alert('Please choose a PDF file.');
        return false;
      }
      return true;
    }

    fileInput.addEventListener('change', () => {
      const file = fileInput.files[0];
      if (!file) return;
      if (!(file.type === 'application/pdf' || /\.pdf$/i.test(file.name))) {
        alert('Please choose a PDF file.');
        fileInput.value = '';
        return;
      }
      preview.src = URL.createObjectURL(file);
      preview.style.display = 'block';
      printButton.disabled = false;
    });

    dropzone.addEventListener('click', () => fileInput.click());
    ['dragenter', 'dragover'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.add('dragover');
      });
    });
    ['dragleave', 'drop'].forEach((eventName) => {
      dropzone.addEventListener(eventName, (event) => {
        event.preventDefault();
        dropzone.classList.remove('dragover');
      });
    });
    dropzone.addEventListener('drop', (event) => {
      const file = event.dataTransfer.files[0];
      if (!file) return;
      if (!(file.type === 'application/pdf' || /\.pdf$/i.test(file.name))) {
        alert('Please drop a PDF file.');
        return;
      }
      setSelectedFile(file);
    });

    const configForm = document.getElementById('printerConfigForm');
    const connectionMode = document.getElementById('connectionMode');
    const cupsServerField = document.getElementById('cupsServerField');

    function syncConnectionFields() {
      cupsServerField.style.display = connectionMode.value === 'network' ? 'grid' : 'none';
    }

    function applyPrintDefaults(settings) {
      document.getElementById('tray').value = settings.printer_default_tray;
      document.getElementById('duplex').value = settings.printer_default_duplex;
      document.getElementById('resolution').value = settings.printer_default_resolution;
      document.getElementById('density').value = settings.printer_default_density;
    }

    async function loadPrinterConfig() {
      const response = await fetch('/php/printer/get-config.php');
      const data = await response.json();
      const settings = data.settings;
      connectionMode.value = settings.printer_connection_mode;
      document.getElementById('cupsServer').value = settings.printer_cups_server;
      document.getElementById('queue').value = settings.printer_queue;
      document.getElementById('defaultTray').value = settings.printer_default_tray;
      document.getElementById('defaultDuplex').value = settings.printer_default_duplex;
      document.getElementById('defaultResolution').value = settings.printer_default_resolution;
      document.getElementById('defaultDensity').value = settings.printer_default_density;
      applyPrintDefaults(settings);
      syncConnectionFields();
    }

    async function loadPrinterStatus() {
      const response = await fetch('/php/printer/status.php');
      const data = await response.json();
      const status = data.status;
      const pill = document.getElementById('printerStatusPill');
      const queue = document.getElementById('printerQueueLabel');
      const message = document.getElementById('printerStatusMessage');
      const detected = document.getElementById('detectedPrinters');

      pill.className = 'status-pill';
      if (!status.serverReachable) {
        pill.classList.add('error');
        pill.textContent = 'CUPS unavailable';
      } else if (!status.configured) {
        pill.textContent = 'Queue not configured';
      } else if (!status.queueReachable) {
        pill.classList.add('error');
        pill.textContent = 'Queue unavailable';
      } else {
        pill.classList.add('ok');
        pill.textContent = 'Ready';
      }

      queue.textContent = `Queue: ${status.queue || 'not configured'}`;
      message.textContent = status.message || '';
      detected.textContent = status.availablePrinters?.length
        ? `Detected queues: ${status.availablePrinters.join(', ')}`
        : 'No queues detected yet.';
    }

    configForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const payload = {
        connectionMode: connectionMode.value,
        cupsServer: document.getElementById('cupsServer').value.trim(),
        queue: document.getElementById('queue').value.trim(),
        defaultTray: document.getElementById('defaultTray').value,
        defaultDuplex: document.getElementById('defaultDuplex').value,
        defaultResolution: document.getElementById('defaultResolution').value,
        defaultDensity: document.getElementById('defaultDensity').value,
      };

      const response = await fetch('/php/printer/update-config.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        alert(data.error || 'Failed to save printer configuration.');
        return;
      }

      applyPrintDefaults(data.settings);
      await loadPrinterStatus();
      alert('Printer configuration saved.');
    });

    connectionMode.addEventListener('change', syncConnectionFields);
    document.getElementById('refreshPrinterStatus').addEventListener('click', loadPrinterStatus);

    document.addEventListener('DOMContentLoaded', async () => {
      await loadPrinterConfig();
      await loadPrinterStatus();
    });
  </script>
</body>
</html>

