const CONFIG = {
  websocketUrl: `${window.location.protocol === 'https:' ? 'wss:' : 'ws:'}//${window.location.host}/ws`,
  dataFetchUrl: 'php/data.php',
  fetchInterval: 30000,
  dashboardFetchInterval: 30000
};
