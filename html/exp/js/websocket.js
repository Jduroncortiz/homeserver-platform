let ws;

function connectWebSocket() {
  ws = new WebSocket(CONFIG.websocketUrl);

  ws.onopen = () => {
    console.log('Connected to WebSocket');
    ws.send('WEB');
  };

  ws.onclose = () => {
    console.log('WebSocket disconnected. Reconnecting...');
    setTimeout(connectWebSocket, 3000);
  };

  ws.onerror = (err) => {
    console.error('WebSocket error:', err);
  };
}

function sendCommand(command) {
  if (ws && ws.readyState === WebSocket.OPEN) {
    ws.send(JSON.stringify(command));
    console.log('Sent:', command);
  } else {
    console.warn('WebSocket not connected');
  }
}
