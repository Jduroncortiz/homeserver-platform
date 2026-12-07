// js/nas-service.js

const NAS = {
  statusElement: document.getElementById('nasStatus'),
  linkElement: document.getElementById('nasLink'),
  regularTimer: null,
  fastTimer: null,
  wakingUntil: 0,
  consecutiveOfflineChecks: 0,

  setStatus(label) {
    if (NAS.statusElement) {
      NAS.statusElement.textContent = label;
    }
  },

  async loadLink() {
    try {
      const data = await fetch('/php/system/wol-devices.php').then((response) => response.json());
      const device = data.devices?.find((item) => item.deviceKey === 'nas');
      const host = device?.host || data.settings?.nas_host;
      if (NAS.linkElement && host) {
        NAS.linkElement.href = `http://${host}`;
      }
    } catch (error) {
      console.error('NAS link config error:', error);
    }
  },

  async wake() {
    NAS.wakingUntil = Date.now() + 45000;
    NAS.consecutiveOfflineChecks = 0;
    NAS.setStatus('Sending wake signal…');
    NAS.startFastPolling();

    try {
      const response = await fetch('/php/system/wake.php?target=nas');
      if (response.ok) {
        NAS.setStatus('Waking…');
        NAS.checkStatus();
      } else {
        NAS.wakingUntil = 0;
        NAS.setStatus(await response.text() || 'WOL failed');
      }
    } catch (e) {
      NAS.wakingUntil = 0;
      NAS.setStatus('Error');
      console.error('Wake NAS error:', e);
    }
  },

  async checkStatus() {
    try {
      const res = await fetch('/php/system/ping.php?target=nas');
      const status = await res.text();
      const online = status.includes('online');

      if (online) {
        NAS.consecutiveOfflineChecks = 0;
        NAS.wakingUntil = 0;
        NAS.stopFastPolling();
        NAS.setStatus('Online');
        return;
      }

      if (Date.now() < NAS.wakingUntil) {
        NAS.setStatus('Waking…');
        return;
      }

      NAS.consecutiveOfflineChecks += 1;
      if (NAS.consecutiveOfflineChecks >= 2) {
        NAS.setStatus('Offline');
      }
    } catch (e) {
      NAS.setStatus('Error');
      console.error('NAS status check error:', e);
    }
  },

  startFastPolling() {
    NAS.stopFastPolling();
    NAS.fastTimer = setInterval(NAS.checkStatus, 2000);
  },

  stopFastPolling() {
    if (NAS.fastTimer) {
      clearInterval(NAS.fastTimer);
      NAS.fastTimer = null;
    }
  },

  setupAutoStatus(interval = 5000) {
    NAS.loadLink();
    NAS.checkStatus();
    NAS.regularTimer = setInterval(NAS.checkStatus, interval);
  }
};

document.addEventListener('DOMContentLoaded', () => {
  NAS.setupAutoStatus();
  const wakeBtn = document.querySelector("button[onclick='wakeNAS()']");
  if (wakeBtn) {
    wakeBtn.onclick = NAS.wake;
  }
});

window.wakeNAS = NAS.wake;
