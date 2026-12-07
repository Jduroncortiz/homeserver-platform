// Load config
//import CONFIG from './config.js';

const ws = new WebSocket(CONFIG.websocketUrl);

ws.onopen = () => {
  console.log('WebSocket connected');
};

ws.onerror = (error) => {
  console.error('WebSocket error:', error);
};

// Load current interval from PHP on page load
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

document.getElementById("setIntervalBtn").addEventListener("click", () => {
  const intervalValue = parseInt(document.getElementById("samplingInterval").value, 10);

  if (isNaN(intervalValue) || intervalValue < 0 || intervalValue > 14400) {
    alert("Please enter a value between 1000 and 7200000 milliseconds.");
    return;
  }

  // Send command to ESP32 via WebSocket
  const command = { sampling: intervalValue };
  ws.send(JSON.stringify(command));
  console.log("Sent sampling interval command:", command);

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
    alert(`Sampling interval updated to ${intervalValue} ms.`);
  })
  .catch(error => {
    console.error("Error updating sampling interval:", error);
    alert("Failed to update sampling interval.");
  });
});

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
    alert(`${fieldName} updated to "${cropName}".`);
  })
  .catch(error => {
    console.error(`Error updating ${fieldName}:`, error);
    alert(`Failed to update ${fieldName}.`);
  });
}

// Event listeners for crop names
document.getElementById("setCropName1").addEventListener("click", () => {
  updateCropName("crop1", "name1");
});

document.getElementById("setCropName2").addEventListener("click", () => {
  updateCropName("crop2", "name2");
});

// Fetch crop names from the database when the page loads
document.addEventListener("DOMContentLoaded", () => {
fetch("php/get-crop-names.php")
  .then(response => response.text()) // get as plain text first
  .then(text => {
    console.log("Raw response:", text);
    return JSON.parse(text); // manually parse to JSON
  })
  .then(data => {
    if (data.name1 !== undefined && data.name2 !== undefined) {
      document.getElementById("crop1").value = data.name1;
      document.getElementById("crop2").value = data.name2;
    } else {
      console.error('Error fetching crop names:', data.error || 'No data available');
    }
  })
  .catch(error => {
    console.error("Error fetching crop names:", error);
  });
});
