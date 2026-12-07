// js/weather-dashboard.js

function updateWeatherDisplay(data) {
  const weather = data.weather || '-';
  const weatherIcon = document.getElementById('weatherIcon');
  if (!weatherIcon) return;
  weatherIcon.textContent = window.getWeatherIcon
    ? window.getWeatherIcon(weather)
    : '❔';
}

function formatDashboardValue(value, suffix) {
  if (value === undefined || value === null || value === '') {
    return '-';
  }
  return `${value} ${suffix}`;
}

function setDashboardText(id, value) {
  const element = document.getElementById(id);
  if (element) {
    element.textContent = value;
  }
}

async function updateDashboard() {
  try {
    const res = await fetch('/php/system/dashboard-data.php');
    const data = await res.json();

    if (data.tempInt !== undefined) setDashboardText('tempInt', formatDashboardValue(data.tempInt, '°C'));
    if (data.humInt !== undefined) setDashboardText('humInt', formatDashboardValue(data.humInt, '%'));
    if (data.tempExt !== undefined) setDashboardText('tempExt', formatDashboardValue(data.tempExt, '°C'));
    if (data.intExt !== undefined) setDashboardText('intExt', formatDashboardValue(data.intExt, '%'));

    updateWeatherDisplay(data);
  } catch (e) {
    console.error('Failed to fetch dashboard data:', e);
  }
}

document.addEventListener('DOMContentLoaded', () => {
  updateDashboard();
  setInterval(updateDashboard, 30000);
});
