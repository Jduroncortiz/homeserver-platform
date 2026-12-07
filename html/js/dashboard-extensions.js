// js/dashboard-extensions.js

async function wakeNAS() {
  try {
    const res = await fetch("/php/system/wake.php?target=nas");
    document.getElementById("nasStatus").textContent = res.ok ? "WOL sent" : await res.text();
  } catch (e) {
    document.getElementById("nasStatus").textContent = "Failed";
  }
}

async function checkNASStatus() {
  try {
    const res = await fetch("/php/system/ping.php?host=192.0.2.41");
    const status = await res.text();
    document.getElementById("nasStatus").textContent = status.includes("online") ? "Online" : "Offline";
  } catch {
    document.getElementById("nasStatus").textContent = "Error";
  }
}
function setupClimateMutualExclusion() {
  document.querySelectorAll('input[name="heatMode"]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.checked && input.value === "manual") {
        const other = document.querySelector('input[name="coolMode"][value="manual"]');
        if (other && other.checked) {
          other.checked = false;
          other.dispatchEvent(new Event('change')); // ✅ trigger proper update
        }
      }
    });
  });

  document.querySelectorAll('input[name="coolMode"]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.checked && input.value === "manual") {
        const other = document.querySelector('input[name="heatMode"][value="manual"]');
        if (other && other.checked) {
          other.checked = false;
          other.dispatchEvent(new Event('change')); // ✅ trigger proper update
        }
      }
    });
  });
}

/*function setupClimateMutualExclusion() {
  document.querySelectorAll('input[name="heatMode"]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.checked && input.value === "manual") {
        const other = document.querySelector('input[name="coolMode"][value="manual"]');
        if (other.checked) {
          other.checked = false;
          other.dispatchEvent(new Event('change')); // ✅ trigger logic update
        }

      }
    });
  });
  document.querySelectorAll('input[name="coolMode"]').forEach(input => {
    input.addEventListener('change', () => {
      if (input.checked && input.value === "manual") {
        document.querySelector('input[name="heatMode"][value="manual"]').checked = false;
      }
    });
  });
}*/



// Run setup on page load
document.addEventListener("DOMContentLoaded", () => {
  checkNASStatus();
  setInterval(checkNASStatus, 10000);
  setupClimateMutualExclusion();
});
