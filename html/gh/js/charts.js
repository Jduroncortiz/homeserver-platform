
const chart1 = new Chart(document.getElementById('chart1'), {
  type: 'line',
  data: {
    labels: [],
    datasets: [
      { label: 'Temperature', data: [], borderColor: 'red', fill: false },
      { label: 'Humidity', data: [], borderColor: 'blue', fill: false },
      { label: 'Soil moisture', data: [], borderColor: 'green', fill: false }
    ]
  },
  options: { responsive: true, animation: false }
});

const chart2 = new Chart(document.getElementById('chart2'), {
  type: 'line',
  data: {
    labels: [],
    datasets: [
      { label: 'Temperature', data: [], borderColor: 'orange', fill: false },
      { label: 'Humidity', data: [], borderColor: 'purple', fill: false },
      { label: 'Soil moisture', data: [], borderColor: 'darkgreen', fill: false }
    ]
  },
  options: { responsive: true, animation: false }
});

function updateCharts(data) {
  const labels = data.map(item => new Date(item.timestamp).toLocaleTimeString());
  chart1.data.labels = labels;
  chart2.data.labels = labels;

  chart1.data.datasets[0].data = data.map(item => item.temp1);
  chart1.data.datasets[1].data = data.map(item => item.hum1);
  chart1.data.datasets[2].data = data.map(item => item.analog1);
  chart1.update();

  chart2.data.datasets[0].data = data.map(item => item.temp2);
  chart2.data.datasets[1].data = data.map(item => item.hum2);
  chart2.data.datasets[2].data = data.map(item => item.analog2);
  chart2.update();
}
