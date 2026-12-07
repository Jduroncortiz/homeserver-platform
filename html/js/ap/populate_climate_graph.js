let climateChart = null;

function toLocalInputValue(date) {
  const offsetMs = date.getTimezoneOffset() * 60 * 1000;
  return new Date(date.getTime() - offsetMs).toISOString().slice(0, 16);
}

function populateClimateRangeInputs(hours = 12) {
  const end = new Date();
  const start = new Date(end.getTime() - Number(hours) * 60 * 60 * 1000);
  const startInput = document.getElementById('climateRangeStart');
  const endInput = document.getElementById('climateRangeEnd');
  if (startInput) startInput.value = toLocalInputValue(start);
  if (endInput) endInput.value = toLocalInputValue(end);
}

function drawClimateChart(params = new URLSearchParams({ hours: '12' })) {
  fetch(`/php/ap/get_airco_temphum_data.php?${params.toString()}`)
    .then(res => res.json())
    .then(data => {
      const labels = data.map(entry => entry.time_label || entry.time_stamp_local?.slice(11, 16) || entry.time_stamp.slice(11, 16));
      const tempLiving = data.map(entry => entry.tempLiving);
      const humLiving = data.map(entry => entry.humLiving);
      const tempRoom = data.map(entry => entry.tempRoom);
      const humRoom = data.map(entry => entry.humRoom);
      const tempOutside = data.map(entry => entry.tempOutside);
      const solarIntensity = data.map(entry => entry.solarIntensity);

      const ctx = document.getElementById('climateChart').getContext('2d');
      const lastEntry = data[data.length - 1];

      if (lastEntry) {
        document.getElementById('tempLiving').textContent = lastEntry.tempLiving ?? '--';
        document.getElementById('humLiving').textContent = lastEntry.humLiving ?? '--';
        document.getElementById('tempRoom').textContent = lastEntry.tempRoom ?? '--';
        document.getElementById('humRoom').textContent = lastEntry.humRoom ?? '--';
        const tempOutsideEl = document.getElementById('tempOutside');
        const weatherOutsideEl = document.getElementById('weatherOutside');
        const solarOutsideEl = document.getElementById('solarOutside');
        const outsideReadingTimeEl = document.getElementById('outsideReadingTime');
        if (tempOutsideEl) tempOutsideEl.textContent = lastEntry.tempOutside ?? '--';
        if (weatherOutsideEl) weatherOutsideEl.textContent = lastEntry.weather ?? '--';
        if (solarOutsideEl) solarOutsideEl.textContent = lastEntry.solarIntensity ?? '--';
        if (outsideReadingTimeEl) outsideReadingTimeEl.textContent = lastEntry.tadoWeatherTimestamp || lastEntry.time_stamp_local || '--';
      }

      if (climateChart) {
        climateChart.destroy();
      }

      climateChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels,
          datasets: [
            {
              label: 'Temp Living',
              data: tempLiving,
              borderColor: '#ff8c00',
              fill: false,
              yAxisID: 'yTemp'
            },
            {
              label: 'Temp Room',
              data: tempRoom,
              borderColor: '#1e90ff',
              fill: false,
              yAxisID: 'yTemp'
            },
            {
              label: 'Temp Outside',
              data: tempOutside,
              borderColor: '#8a5cf6',
              fill: false,
              yAxisID: 'yTemp'
            },
            {
              label: 'Humidity Living',
              data: humLiving,
              borderColor: '#66c2a5',
              borderDash: [5, 5],
              fill: false,
              yAxisID: 'yHum'
            },
            {
              label: 'Humidity Room',
              data: humRoom,
              borderColor: '#6a5acd',
              borderDash: [5, 5],
              fill: false,
              yAxisID: 'yHum'
            },
            {
              label: 'Solar intensity',
              data: solarIntensity,
              borderColor: '#f2b705',
              borderDash: [2, 4],
              fill: false,
              yAxisID: 'yHum'
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'bottom'
            }
          },
          scales: {
            yTemp: {
              type: 'linear',
              position: 'left',
              beginAtZero: false,
              title: {
                display: true,
                text: 'Temperature (°C)'
              }
            },
            yHum: {
              type: 'linear',
              position: 'right',
              beginAtZero: true,
              grid: {
                drawOnChartArea: false // ⛔ prevents double grid lines
              },
              title: {
                display: true,
                text: 'Humidity (%)'
              }
            },
            x: {
              title: {
                display: true,
                text: 'Time'
              }
            }
          }

        }
      });
    })
    .catch(err => console.error('Failed to load climate chart data:', err));
}

function setActiveClimatePreset(hours) {
  document.querySelectorAll('[data-hours]').forEach(button => {
    button.classList.toggle('is-active', button.dataset.hours === String(hours));
  });
}

document.addEventListener('DOMContentLoaded', () => {
  populateClimateRangeInputs();
  drawClimateChart();

  document.querySelector('.chart-range-control')?.addEventListener('toggle', (event) => {
    if (event.currentTarget.open) {
      const startInput = document.getElementById('climateRangeStart');
      const endInput = document.getElementById('climateRangeEnd');
      if (!startInput?.value || !endInput?.value) {
        populateClimateRangeInputs();
      }
    }
  });

  document.querySelectorAll('[data-hours]').forEach(button => {
    button.addEventListener('click', () => {
      const hours = button.dataset.hours;
      setActiveClimatePreset(hours);
      populateClimateRangeInputs(hours);
      drawClimateChart(new URLSearchParams({ hours }));
    });
  });

  document.getElementById('climateRangeForm')?.addEventListener('submit', (event) => {
    event.preventDefault();
    const start = document.getElementById('climateRangeStart').value;
    const end = document.getElementById('climateRangeEnd').value;
    if (!start || !end) return;

    setActiveClimatePreset(null);
    drawClimateChart(new URLSearchParams({ start, end }));
  });
});
