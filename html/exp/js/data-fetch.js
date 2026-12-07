function fetchSensorData() {
  fetch(CONFIG.dataFetchUrl)
    .then(response => response.json())
    .then(data => updateCharts(data))
    .catch(error => console.error('Error fetching data:', error));
}

function fetchDashboardStatus() {
  fetch("php/get-dashboard-status.php")
    .then(response => response.json())
    .then(data => {
      document.getElementById("led1Mode").textContent = data.led1Mode;
      document.getElementById("led2Mode").textContent = data.led2Mode;
      document.getElementById("logMode").textContent = data.logMode;
      document.getElementById("sampleRate").textContent = data.sampleRate;

      document.getElementById("led1State").textContent = data.led1State;
      document.getElementById("led1Brightness").textContent = data.led1Brightness;
      document.getElementById("led2State").textContent = data.led2State;
      document.getElementById("led2Brightness").textContent = data.led2Brightness;

      document.getElementById("temp1").textContent = data.temp1;
      document.getElementById("hum1").textContent = data.hum1;
      document.getElementById("analog1").textContent = data.analog1;
      document.getElementById("temp2").textContent = data.temp2;
      document.getElementById("hum2").textContent = data.hum2;
      document.getElementById("analog2").textContent = data.analog2;
    });
}

