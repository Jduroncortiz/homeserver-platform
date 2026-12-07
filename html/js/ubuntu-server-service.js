// js/ubuntu-server-service.js

const US = {
  statusElement: document.getElementById('ubserverStatus'),
  linkElement: document.getElementById('ubserverLink'),
  regularTimer: null,
  fastTimer: null,
  wakingUntil: 0,
  consecutiveOfflineChecks: 0,

  setStatus(label) {
    if (US.statusElement) {
      US.statusElement.textContent = label;
    }
  },

  async loadLink() {
    try {
      const config = window.getSystemConfig
        ? await window.getSystemConfig()
        : await fetch('/php/system/get-config.php').then((response) => response.json());
      const wolData = await fetch('/php/system/wol-devices.php').then((response) => response.json());
      const device = wolData.devices?.find((item) => item.deviceKey === 'server');
      const host = config.settings?.server_public_url || device?.host || config.settings?.server_host;
      if (US.linkElement && host) {
        US.linkElement.href = /^https?:\/\//i.test(host) ? host : `http://${host}`;
      }
    } catch (error) {
      console.error('Server link config error:', error);
    }
  },

  async wake() {
    US.wakingUntil = Date.now() + 45000;
    US.consecutiveOfflineChecks = 0;
    US.setStatus('Sending wake signal…');
    US.startFastPolling();

    try {
      const response = await fetch('/php/system/wake.php?target=server');
      if (response.ok) {
        US.setStatus('Waking…');
        US.checkStatus();
      } else {
        US.wakingUntil = 0;
        US.setStatus(await response.text() || 'WOL failed');
      }
    } catch (e) {
      US.wakingUntil = 0;
      US.setStatus('Error');
      console.error('Wake server error:', e);
    }
  },

  async checkStatus() {
    try {
      const res = await fetch('/php/system/ping.php?target=server');
      const status = await res.text();
      const online = status.includes('online');

      if (online) {
        US.consecutiveOfflineChecks = 0;
        US.wakingUntil = 0;
        US.stopFastPolling();
        US.setStatus('Online');
        return;
      }

      if (Date.now() < US.wakingUntil) {
        US.setStatus('Waking…');
        return;
      }

      US.consecutiveOfflineChecks += 1;
      if (US.consecutiveOfflineChecks >= 2) {
        US.setStatus('Offline');
      }
    } catch (e) {
      US.setStatus('Error');
      console.error('Server status check error:', e);
    }
  },

  startFastPolling() {
    US.stopFastPolling();
    US.fastTimer = setInterval(US.checkStatus, 2000);
  },

  stopFastPolling() {
    if (US.fastTimer) {
      clearInterval(US.fastTimer);
      US.fastTimer = null;
    }
  },

  setupAutoStatus(interval = 5000) {
    US.loadLink();
    US.checkStatus();
    US.regularTimer = setInterval(US.checkStatus, interval);
  }
};

document.addEventListener('DOMContentLoaded', () => {
  US.setupAutoStatus();
  const wakeBtn = document.querySelector("button[onclick='wakeUS()']");
  if (wakeBtn) {
    wakeBtn.onclick = US.wake;
  }
});

window.wakeUS = US.wake;
