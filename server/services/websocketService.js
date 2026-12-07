const http = require('node:http');
const WebSocket = require('ws');
const websocketController = require('../controllers/websocketController');

function start() {
  const port = Number(process.env.WS_PORT || 8081);
  const httpServer = http.createServer((req, res) => {
    if (req.url === '/health') {
      res.writeHead(200, { 'Content-Type': 'application/json; charset=utf-8' });
      res.end(JSON.stringify({ ok: true, service: 'homeserver-websocket', port }));
      return;
    }

    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('not found');
  });

  const wss = new WebSocket.Server({ server: httpServer });

  wss.on('connection', websocketController.handleConnection);

  httpServer.listen(port, '0.0.0.0', () => {
    console.log(`WebSocket server running on ws://0.0.0.0:${port}`);
  });
}

module.exports = {
  start,
};
