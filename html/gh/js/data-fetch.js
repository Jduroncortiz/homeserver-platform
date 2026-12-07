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
      const assign = (id, value) => {
        const element = document.getElementById(id);
        if (element) {
          element.textContent = value ?? '-';
        }
      };

      assign("led1Mode", data.led1Mode);
      assign("led2Mode", data.led2Mode);
      assign("logMode", data.logMode);
      assign("sampleRate", data.sampleRate === '-' || data.sampleRate === undefined ? '-' : `${data.sampleRate} s sample`);

      assign("led1State", data.led1State);
      assign("led1Brightness", data.led1Brightness);
      assign("led2State", data.led2State);
      assign("led2Brightness", data.led2Brightness);
      assign("ghLightState", `${data.led1State ?? '-'} / ${data.led2State ?? '-'}`);
      assign("ghLightDetail", `LED 1 ${data.led1Brightness ?? '-'}% · LED 2 ${data.led2Brightness ?? '-'}%`);

      assign("temp1", data.temp1 === '-' ? '-' : `${data.temp1} °C`);
      assign("hum1", data.hum1 === '-' ? '-' : `${data.hum1} % humidity`);
      assign("analog1", data.analog1 === '-' ? `- ${data.soilUnit1 || 'soil'}` : `${data.analog1} ${data.soilUnit1 || 'soil'}`);
      assign("temp2", data.temp2 === '-' ? '-' : `${data.temp2} °C`);
      assign("hum2", data.hum2 === '-' ? '-' : `${data.hum2} % humidity`);
      assign("analog2", data.analog2 === '-' ? `- ${data.soilUnit2 || 'soil'}` : `${data.analog2} ${data.soilUnit2 || 'soil'}`);
    })
    .catch(error => console.error('Error fetching dashboard status:', error));
}
