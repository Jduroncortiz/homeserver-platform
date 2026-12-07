<?php
$pageTitle = 'Firmware';
$activeSection = 'firmware';
require_once __DIR__ . '/../partials/icons.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Firmware</title>
  <link rel="stylesheet" href="/style.css?v=20260530fix11">
  <link rel="stylesheet" href="/system/style.css?v=20260530fix11">
  <script src="/js/app-shell.js?v=20260530fix11"></script>
</head>
<body class="app-shell firmware-page">
  <?php include __DIR__ . '/../partials/app-header.php'; ?>

  <main>
    <section class="page-intro firmware-intro">
      <div>
        <h1>Firmware</h1>
        <p>Generate secrets, compile sketches, and upload firmware to connected devices.</p>
      </div>
      <div class="firmware-state-pill" id="firmwareToolStatus">
        <?= app_icon('firmware') ?>
        <span>Checking toolchain</span>
      </div>
    </section>

    <section class="firmware-grid">
      <article class="home-card firmware-config-card">
        <div class="card-heading">
          <h2><?= app_icon('firmware') ?> Firmware target</h2>
        </div>
        <form id="firmwareForm" class="system-config-form firmware-form">
          <div class="firmware-toolchain-panel">
            <div>
              <strong>Arduino toolchain</strong>
              <span id="firmwareToolchainDetail">Loading...</span>
            </div>
            <button type="button" id="firmwareInstallToolchain" class="secondary-button">Install / update toolchain</button>
          </div>

          <div class="notification-grid">
            <label>
              <span>Firmware type</span>
              <select id="firmwareKey"></select>
            </label>
            <label>
              <span>Board FQBN</span>
              <input id="firmwareFqbn" type="text" autocomplete="off">
            </label>
            <label>
              <span>USB serial port</span>
              <select id="firmwarePort"></select>
            </label>
            <label>
              <span>Manual port</span>
              <input id="firmwareManualPort" type="text" autocomplete="off" placeholder="COM5 or /dev/ttyUSB0">
            </label>
          </div>

          <div id="firmwareSecretFields" class="firmware-secret-grid"></div>

          <div class="system-form-actions firmware-actions">
            <button type="button" id="firmwarePrepare">Prepare secrets</button>
            <button type="button" id="firmwareBuild" class="secondary-button">Compile</button>
            <button type="button" id="firmwareUpload" class="secondary-button">Upload</button>
            <span id="firmwareActionStatus" role="status"></span>
          </div>
        </form>
      </article>

      <article class="home-card firmware-summary-card">
        <div class="card-heading">
          <h2>Detected configuration</h2>
        </div>
        <div id="firmwareSummary" class="firmware-summary-grid">
          <div>
            <span>Site</span>
            <strong>Loading...</strong>
          </div>
          <div>
            <span>WiFi</span>
            <strong>Loading...</strong>
          </div>
          <div>
            <span>Host</span>
            <strong>Loading...</strong>
          </div>
          <div>
            <span>WebSocket port</span>
            <strong>Loading...</strong>
          </div>
          <div>
            <span>Firmwares</span>
            <strong>Loading...</strong>
          </div>
          <div>
            <span>Ports</span>
            <strong>Loading...</strong>
          </div>
        </div>
      </article>

      <article class="home-card firmware-output-card">
        <div class="card-heading">
          <h2>Build output</h2>
        </div>
        <pre id="firmwareOutput" class="firmware-output">No firmware action has run yet.</pre>
      </article>

      <article class="home-card firmware-next-card">
        <div class="card-heading">
          <h2>Current limits</h2>
        </div>
        <div class="firmware-workflow-list">
          <div>
            <span>1</span>
            <strong>USB access is host-dependent</strong>
            <small>On a Raspberry Pi, mount `/dev/ttyUSB*` or `/dev/ttyACM*` into the container. On Windows Docker Desktop, COM ports are not normally visible inside Linux containers.</small>
          </div>
          <div>
            <span>2</span>
            <strong>Arduino CLI is required</strong>
            <small>The page calls `arduino-cli`. If it is missing, secrets can still be prepared and the UI will show the exact toolchain error.</small>
          </div>
          <div>
            <span>3</span>
            <strong>Source stays clean</strong>
            <small>Generated `secrets.h` files are written to `data/firmware-build`, so WiFi passwords and tokens are not committed.</small>
          </div>
        </div>
      </article>
    </section>
  </main>

  <script>
    let firmwareCatalog = [];
    let firmwareRuntime = null;

    function setFirmwareSummary(values) {
      const items = document.querySelectorAll('#firmwareSummary > div strong');
      values.forEach((value, index) => {
        if (items[index]) items[index].textContent = value;
      });
    }

    function setOutput(text) {
      document.getElementById('firmwareOutput').textContent = text || 'No output.';
    }

    function selectedFirmware() {
      const key = document.getElementById('firmwareKey').value;
      return firmwareCatalog.find((item) => item.key === key) || firmwareCatalog[0] || null;
    }

    function defineDefault(field) {
      const network = firmwareRuntime?.network || {};
      if (field.name.endsWith('_WIFI_SSID')) return network.wifiSsid || field.defaultValue || '';
      if (field.name.endsWith('_WIFI_PASSWORD')) return '';
      if (field.name === 'HOME_SERVER_HOST') return network.firmwareHost || window.location.hostname;
      if (field.name === 'HOME_SERVER_HTTP_PORT') return String(network.firmwareHttpPort || window.location.port || 8080);
      if (field.name === 'HOME_SERVER_WS_PORT') return String(network.firmwareWebsocketPort || 8081);
      if (field.name === 'GREENHOUSE_INGEST_TOKEN') return '';
      return field.defaultValue || '';
    }

    function renderSecretFields(firmware) {
      const container = document.getElementById('firmwareSecretFields');
      if (!firmware) {
        container.innerHTML = '<p class="empty-config-message">No firmware folders found.</p>';
        return;
      }
      container.innerHTML = firmware.fields.map((field) => `
        <label>
          <span>${field.label}</span>
          <input data-define="${field.name}" type="${field.type === 'password' ? 'password' : field.type}" autocomplete="off" value="${escapeHtml(defineDefault(field))}">
        </label>
      `).join('');
    }

    function renderFirmwareOptions() {
      const select = document.getElementById('firmwareKey');
      select.innerHTML = firmwareCatalog.map((firmware) => `<option value="${escapeHtml(firmware.key)}">${escapeHtml(firmware.title)}</option>`).join('');
      renderSelectedFirmware();
    }

    function renderPorts(ports) {
      const select = document.getElementById('firmwarePort');
      if (!ports.length) {
        select.innerHTML = '<option value="">No serial ports detected</option>';
        return;
      }
      select.innerHTML = '<option value="">Choose detected port</option>' + ports.map((port) => `<option value="${escapeHtml(port.address)}">${escapeHtml(port.label || port.address)}</option>`).join('');
    }

    function renderSelectedFirmware() {
      const firmware = selectedFirmware();
      document.getElementById('firmwareFqbn').value = firmware?.defaultFqbn || '';
      renderSecretFields(firmware);
    }

    function collectDefines() {
      const defines = {};
      document.querySelectorAll('[data-define]').forEach((input) => {
        defines[input.dataset.define] = input.value;
      });
      return defines;
    }

    function selectedPort() {
      return document.getElementById('firmwareManualPort').value.trim() || document.getElementById('firmwarePort').value;
    }

    async function firmwareAction(action) {
      const status = document.getElementById('firmwareActionStatus');
      const firmware = selectedFirmware();
      if (!firmware) {
        status.textContent = 'No firmware selected';
        return;
      }
      status.textContent = action === 'upload' ? 'Uploading...' : action === 'build' ? 'Compiling...' : 'Preparing...';
      setOutput('Running...');
      try {
        const response = await fetch('/php/system/firmware-tools.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({
            action,
            firmwareKey: firmware.key,
            fqbn: document.getElementById('firmwareFqbn').value,
            port: selectedPort(),
            defines: collectDefines()
          })
        });
        const data = await response.json();
        const output = [
          data.message || data.error || (data.success ? 'Done' : 'Failed'),
          data.workspace ? `Workspace: ${data.workspace}` : '',
          data.stdout || '',
          data.stderr || ''
        ].filter(Boolean).join('\n\n');
        setOutput(output);
        status.textContent = data.success ? 'Done' : (data.error || 'Failed');
      } catch (error) {
        status.textContent = error.message || 'Firmware action failed';
        setOutput(status.textContent);
      }
    }

    async function installToolchain() {
      const status = document.getElementById('firmwareActionStatus');
      status.textContent = 'Installing toolchain...';
      setOutput('Downloading Arduino CLI, ESP32 core, ESP8266 core, and required libraries. This can take several minutes on the first run.');
      try {
        const response = await fetch('/php/system/firmware-tools.php', {
          method: 'POST',
          headers: {'Content-Type': 'application/json'},
          body: JSON.stringify({action: 'install-toolchain'})
        });
        const data = await response.json();
        const lines = (data.steps || []).map((step) => [
          `# ${step.step}`,
          step.stdout || '',
          step.stderr || '',
          `exit ${step.exitCode}`
        ].filter(Boolean).join('\n'));
        setOutput(lines.join('\n\n') || (data.success ? 'Toolchain installed.' : data.error || 'Toolchain install failed.'));
        setToolStatus(data.tool);
        status.textContent = data.success ? 'Toolchain ready' : 'Toolchain install failed';
        await loadFirmwareWorkspace();
      } catch (error) {
        status.textContent = error.message || 'Toolchain install failed';
        setOutput(status.textContent);
      }
    }

    function setToolStatus(tool) {
      const status = document.getElementById('firmwareToolStatus');
      status.classList.toggle('is-warning', !tool?.available);
      status.querySelector('span').textContent = tool?.available ? 'Arduino CLI ready' : 'Arduino CLI missing';
      if (tool?.versionOutput) status.title = tool.versionOutput;
      const detail = document.getElementById('firmwareToolchainDetail');
      if (detail) {
        detail.textContent = tool?.available
          ? `${tool.versionOutput || 'Arduino CLI available'} · ${tool.arduinoHome || ''}`
          : 'Install Arduino CLI, ESP32 core, ESP8266 core, and sketch libraries into the container.';
      }
    }

    function escapeHtml(value) {
      return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      }[char]));
    }

    async function loadFirmwareWorkspace() {
      try {
        const [configResponse, toolsResponse] = await Promise.all([
          fetch('/php/system/firmware-config.php', {cache: 'no-store'}),
          fetch('/php/system/firmware-tools.php', {cache: 'no-store'})
        ]);
        firmwareRuntime = await configResponse.json();
        const tools = await toolsResponse.json();
        firmwareCatalog = tools.firmwares || [];
        renderFirmwareOptions();
        renderPorts(tools.ports || []);
        setToolStatus(tools.tool);
        setFirmwareSummary([
          firmwareRuntime.site?.name || 'HomeServer',
          firmwareRuntime.network?.wifiSsid || 'Not set',
          firmwareRuntime.network?.firmwareHost || window.location.hostname,
          String(firmwareRuntime.network?.firmwareWebsocketPort || 8081),
          String(firmwareCatalog.length),
          String((tools.ports || []).length)
        ]);
      } catch (error) {
        setFirmwareSummary(['Unavailable', 'Unavailable', 'Unavailable', '-', '-', '-']);
        setOutput(error.message || 'Unable to load firmware workspace.');
      }
    }

    document.addEventListener('DOMContentLoaded', async () => {
      document.getElementById('firmwareKey').addEventListener('change', renderSelectedFirmware);
      document.getElementById('firmwarePrepare').addEventListener('click', () => firmwareAction('prepare'));
      document.getElementById('firmwareBuild').addEventListener('click', () => firmwareAction('build'));
      document.getElementById('firmwareUpload').addEventListener('click', () => firmwareAction('upload'));
      document.getElementById('firmwareInstallToolchain').addEventListener('click', installToolchain);
      await loadFirmwareWorkspace();
    });
  </script>
</body>
</html>
