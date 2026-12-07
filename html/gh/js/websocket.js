let ws;
let wsReconnectTimer = null;
let activeWebSocketUrl = null;

function greenhouseWebSocketStatus(message, state = 'info') {
  window.dispatchEvent(new CustomEvent('greenhouse-websocket-status', {
    detail: { message, state, url: activeWebSocketUrl }
  }));
}

function connectWebSocket() {
  if (wsReconnectTimer) {
    clearTimeout(wsReconnectTimer);
    wsReconnectTimer = null;
  }

  activeWebSocketUrl = CONFIG.websocketUrl;
  greenhouseWebSocketStatus(`Connecting to ${activeWebSocketUrl}`, 'connecting');
  ws = new WebSocket(activeWebSocketUrl);

  ws.onopen = () => {
    console.log('Connected to WebSocket:', activeWebSocketUrl);
    greenhouseWebSocketStatus('Live WebSocket connected', 'connected');
    ws.send(JSON.stringify({
      target: 'SOCKET',
      action: 'REGISTER',
      payload: {
        clientType: 'WEB',
        section: 'GREENHOUSE'
      }
    }));
  };

  ws.onclose = () => {
    console.log('WebSocket disconnected. Reconnecting...');
    greenhouseWebSocketStatus(`WebSocket disconnected. Retrying ${activeWebSocketUrl}`, 'disconnected');
    wsReconnectTimer = setTimeout(connectWebSocket, 3000);
  };

  ws.onerror = (err) => {
    console.error('WebSocket error:', err);
    greenhouseWebSocketStatus(`Cannot reach ${activeWebSocketUrl}. Check port 8081.`, 'error');
  };
}

function sendSocketCommand(command) {
  if (ws && ws.readyState === WebSocket.OPEN) {
    ws.send(JSON.stringify(command));
    console.log('Sent:', command);
    return true;
  }

  console.warn('WebSocket not connected; command not sent', command);
  greenhouseWebSocketStatus('Command not sent: WebSocket is not connected', 'error');
  return false;
}

function sendGreenhouseCommand(action, payload) {
  return sendSocketCommand({
    target: 'GREENHOUSE',
    action,
    payload
  });
}
