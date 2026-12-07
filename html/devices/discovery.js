function escapeDiscoveryHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

const discoveryUi = {
  cidr: document.getElementById('deviceDiscoveryCidr'),
  run: document.getElementById('deviceDiscoveryRun'),
  status: document.getElementById('deviceDiscoveryStatus'),
  results: document.getElementById('deviceDiscoveryResults'),
};

function discoverySetStatus(message, isError = false) {
  if (!discoveryUi.status) return;
  discoveryUi.status.textContent = message || '';
  discoveryUi.status.classList.toggle('is-error', Boolean(isError));
}

function inferCidrFromIp(ip) {
  const match = String(ip || '').match(/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.\d{1,3}$/);
  return match ? `${match[1]}.${match[2]}.${match[3]}.0/24` : '';
}

async function loadDiscoveryDefaultNetwork() {
  if (!discoveryUi.cidr) return;
  try {
    const response = await fetch('/php/system/get-config.php', { cache: 'no-store' });
    const data = await response.json();
    if (!data.success) return;
    const deviceHosts = (data.wolDevices || []).map((device) => device.host).filter(Boolean);
    const inferred = deviceHosts.map(inferCidrFromIp).find(Boolean)
      || inferCidrFromIp(data.settings?.nas_host)
      || inferCidrFromIp(data.settings?.server_host);
    if (inferred && !discoveryUi.cidr.value) {
      discoveryUi.cidr.value = inferred;
    }
  } catch (_) {}
}

function renderDiscoveryResults(data) {
  if (!discoveryUi.results) return;
  const devices = data.devices || [];
  if (!devices.length) {
    discoveryUi.results.innerHTML = '<p class="empty-state">No reachable devices found in this scan.</p>';
    return;
  }

  discoveryUi.results.innerHTML = `
    <div class="discovery-table-wrap">
      <table class="discovery-table">
        <thead>
          <tr>
            <th>IP address</th>
            <th>Name</th>
            <th>Status</th>
            <th>MAC</th>
          </tr>
        </thead>
        <tbody>
          ${devices.map((device) => `
            <tr>
              <td data-label="IP address"><a href="http://${escapeDiscoveryHtml(device.ip)}" target="_blank" rel="noreferrer">${escapeDiscoveryHtml(device.ip)}</a></td>
              <td data-label="Name">${escapeDiscoveryHtml(device.name || 'Unknown')}</td>
              <td data-label="Status"><span class="device-connection-pill is-online">Online</span></td>
              <td data-label="MAC">${escapeDiscoveryHtml(device.mac || '-')}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;
}

async function runDeviceDiscovery() {
  if (!discoveryUi.run) return;
  const cidr = discoveryUi.cidr?.value?.trim() || '';
  discoveryUi.run.disabled = true;
  discoverySetStatus('Scanning local network. This can take a few seconds...');
  if (discoveryUi.results) discoveryUi.results.innerHTML = '';

  try {
    const query = cidr ? `?cidr=${encodeURIComponent(cidr)}` : '';
    const response = await fetch(`/php/system/discover-devices.php${query}`, { cache: 'no-store' });
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || `HTTP ${response.status}`);
    }
    if (discoveryUi.cidr && data.cidr) discoveryUi.cidr.value = data.cidr;
    discoverySetStatus(`Scanned ${data.scanned} addresses in ${data.cidr}. Found ${data.found} online device${data.found === 1 ? '' : 's'}.`);
    renderDiscoveryResults(data);
  } catch (error) {
    discoverySetStatus(error.message || 'Network discovery failed', true);
  } finally {
    discoveryUi.run.disabled = false;
  }
}

document.addEventListener('DOMContentLoaded', () => {
  loadDiscoveryDefaultNetwork();
  discoveryUi.run?.addEventListener('click', runDeviceDiscovery);
});
