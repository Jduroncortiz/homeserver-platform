document.addEventListener("DOMContentLoaded", async () => {
  await loadGreenhouseConfig();
  connectWebSocket();

  loadSamplingInterval();
  loadCropNameFields();
  loadSoilCalibration();

  document.getElementById("setIntervalBtn").addEventListener("click", updateSamplingInterval);
  document.getElementById("setCropName1").addEventListener("click", () => updateCropName("crop1", "name1"));
  document.getElementById("setCropName2").addEventListener("click", () => updateCropName("crop2", "name2"));
  document.getElementById("soilCalibration1").addEventListener("submit", saveSoilCalibration);
  document.getElementById("soilCalibration2").addEventListener("submit", saveSoilCalibration);
});

function applyControllerAvailability(health) {
  const setIntervalBtn = document.getElementById('setIntervalBtn');
  if (!setIntervalBtn) return;

  const controllerReachable = !!health?.controllerReachable;
  setIntervalBtn.disabled = !controllerReachable;
  setIntervalBtn.title = controllerReachable
    ? ''
    : 'The controller must be online before sending a live sampling command';
}

window.addEventListener('greenhouse-health-changed', (event) => {
  applyControllerAvailability(event.detail);
});

function loadSamplingInterval() {
  fetch("php/get-sampling-interval.php")
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        document.getElementById("samplingInterval").value = data.interval;
      } else {
        console.error("Failed to load sampling interval:", data.error);
      }
    })
    .catch(error => {
      console.error("Error loading sampling interval:", error);
    });
}

function updateSamplingInterval() {
  const intervalValue = parseInt(document.getElementById("samplingInterval").value, 10);

  if (isNaN(intervalValue) || intervalValue < 0 || intervalValue > 14400) {
    alert("Please enter a value between 0 and 14400 seconds.");
    return;
  }

  // Send command to the registered greenhouse controller via the Raspberry Pi WebSocket.
  sendGreenhouseCommand('SET_SAMPLING', { sampling: intervalValue });

  // Update database via PHP endpoint
  fetch("php/update-interval.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json"
    },
    body: JSON.stringify({ value: intervalValue })
  })
  .then(response => response.text())
  .then(result => {
    console.log(result);
    alert(`Sampling interval updated to ${intervalValue} s.`);
  })
  .catch(error => {
    console.error("Error updating sampling interval:", error);
      alert("Failed to update sampling interval.");
  });
}

// Reusable function for crop names
function updateCropName(inputId, fieldName) {
  const cropName = document.getElementById(inputId).value.trim();
  if (!cropName) {
    alert(`Please enter a valid name for ${fieldName}.`);
    return;
  }

  fetch("php/update-crop-names.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ field: fieldName, value: cropName })
  })
  .then(response => response.text())
  .then(result => {
    console.log(result);
    applyCropNameLabels({
      name1: document.getElementById("crop1")?.value || 'Crop 1',
      name2: document.getElementById("crop2")?.value || 'Crop 2'
    });
    alert(`${fieldName} updated to "${cropName}".`);
  })
  .catch(error => {
    console.error(`Error updating ${fieldName}:`, error);
    alert(`Failed to update ${fieldName}.`);
  });
}

function setTextIfExists(id, value) {
  const element = document.getElementById(id);
  if (element) {
    element.textContent = value;
  }
}

function applyCropNameLabels(data) {
  const name1 = data.name1 || 'Crop 1';
  const name2 = data.name2 || 'Crop 2';
  setTextIfExists('soilCropName1', name1);
  setTextIfExists('soilCropName2', name2);
  setTextIfExists('soilCalibrationButton1', `Save ${name1} scaling`);
  setTextIfExists('soilCalibrationButton2', `Save ${name2} scaling`);
}

function loadCropNameFields() {
  fetch("php/get-crop-names.php")
    .then(response => response.json())
    .then(data => {
      if (data.name1 !== undefined && data.name2 !== undefined) {
        document.getElementById("crop1").value = data.name1;
        document.getElementById("crop2").value = data.name2;
        applyCropNameLabels(data);
      } else {
        console.error('Error fetching crop names:', data.error || 'No data available');
      }
    })
    .catch(error => {
      console.error("Error fetching crop names:", error);
    });
}

function calibrationFieldId(crop, field) {
  const suffix = field.charAt(0).toUpperCase() + field.slice(1);
  return `soil${crop}${suffix}`;
}

function populateSoilCalibration(crop, calibration) {
  if (!calibration) return;
  ['rawMin', 'rawMax', 'valueMin', 'valueMax', 'unit'].forEach((field) => {
    const input = document.getElementById(calibrationFieldId(crop, field));
    if (input) input.value = calibration[field];
  });
}

function loadSoilCalibration() {
  fetch('php/get-soil-calibration.php')
    .then(response => response.json())
    .then(data => {
      if (!data.success) throw new Error(data.error || 'Unable to load soil calibration');
      populateSoilCalibration(1, data.calibrations['1']);
      populateSoilCalibration(2, data.calibrations['2']);
    })
    .catch(error => {
      console.error('Error loading soil calibration:', error);
    });
}

async function saveSoilCalibration(event) {
  event.preventDefault();
  const crop = Number(event.currentTarget.dataset.crop);
  const status = document.getElementById(`soilCalibrationStatus${crop}`);
  const payload = {
    crop,
    rawMin: Number(document.getElementById(calibrationFieldId(crop, 'rawMin')).value),
    rawMax: Number(document.getElementById(calibrationFieldId(crop, 'rawMax')).value),
    valueMin: Number(document.getElementById(calibrationFieldId(crop, 'valueMin')).value),
    valueMax: Number(document.getElementById(calibrationFieldId(crop, 'valueMax')).value),
    unit: document.getElementById(calibrationFieldId(crop, 'unit')).value.trim(),
  };

  status.textContent = 'Saving...';
  try {
    const response = await fetch('php/update-soil-calibration.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Unable to save calibration');
    }
    status.textContent = 'Saved and history recalculated';
  } catch (error) {
    status.textContent = error.message || 'Unable to save';
  }
}
