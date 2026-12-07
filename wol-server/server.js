const dgram = require('node:dgram');
const http = require('node:http');

const port = Number(process.env.WOL_SERVICE_PORT || 8090);
const defaultBroadcast = process.env.WOL_BROADCAST || '192.168.0.255';
const defaultWolPort = Number(process.env.WOL_PORT || 9);

const targets = {
  nas: process.env.WOL_NAS_MAC || '',
  server: process.env.WOL_SERVER_MAC || ''
};

function normalizeMac(mac) {
  const hex = String(mac || '').replace(/[^0-9a-fA-F]/g, '').toLowerCase();
  if (!/^[0-9a-f]{12}$/.test(hex)) {
    return null;
  }
  return hex;
}

function ipToLong(ip) {
  const parts = String(ip || '').split('.').map((part) => Number(part));
  if (parts.length !== 4 || parts.some((part) => !Number.isInteger(part) || part < 0 || part > 255)) {
    return null;
  }
  return parts.reduce((acc, part) => ((acc << 8) + part) >>> 0, 0);
}

function isPrivateIpv4(ip) {
  const value = ipToLong(ip);
  if (value === null) return false;
  const ranges = [
    ['10.0.0.0', '10.255.255.255'],
    ['172.16.0.0', '172.31.255.255'],
    ['192.168.0.0', '192.168.255.255'],
  ];
  return ranges.some(([start, end]) => value >= ipToLong(start) && value <= ipToLong(end));
}

function normalizeBroadcast(value) {
  const candidate = String(value || '').trim();
  return isPrivateIpv4(candidate) ? candidate : defaultBroadcast;
}

function normalizePort(value) {
  const candidate = Number(value || defaultWolPort);
  return Number.isInteger(candidate) && candidate >= 1 && candidate <= 65535 ? candidate : defaultWolPort;
}

function buildMagicPacket(hexMac) {
  const macBytes = Buffer.from(hexMac, 'hex');
  const packet = Buffer.alloc(6 + 16 * macBytes.length, 0xff);
  for (let i = 0; i < 16; i += 1) {
    macBytes.copy(packet, 6 + i * macBytes.length);
  }
  return packet;
}

function sendWake(mac, options = {}) {
  return new Promise((resolve, reject) => {
    const hexMac = normalizeMac(mac);
    if (!hexMac) {
      reject(new Error('missing or invalid mac'));
      return;
    }

    const broadcast = normalizeBroadcast(options.broadcast);
    const wolPort = normalizePort(options.port);
    const socket = dgram.createSocket('udp4');
    socket.once('error', (err) => {
      socket.close();
      reject(err);
    });

    socket.bind(() => {
      socket.setBroadcast(true);
      socket.send(buildMagicPacket(hexMac), wolPort, broadcast, (err) => {
        socket.close();
        if (err) {
          reject(err);
          return;
        }
        resolve();
      });
    });
  });
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, `http://${req.headers.host || 'localhost'}`);
  const match = url.pathname.match(/^\/wake\/([^/]+)$/);
  if (!match) {
    res.writeHead(404, { 'Content-Type': 'text/plain' });
    res.end('not found');
    return;
  }

  const target = decodeURIComponent(match[1]);
  const mac = url.searchParams.get('mac') || targets[target];
  if (mac === undefined || mac === null) {
    res.writeHead(400, { 'Content-Type': 'text/plain' });
    res.end('unknown target');
    return;
  }

  try {
    await sendWake(mac, { broadcast: url.searchParams.get('broadcast'), port: url.searchParams.get('port') });
    res.writeHead(200, { 'Content-Type': 'text/plain' });
    res.end('sent');
  } catch (err) {
    res.writeHead(500, { 'Content-Type': 'text/plain' });
    res.end(err.message);
  }
});

server.listen(port, '0.0.0.0', () => {
  console.log(`WOL service listening on ${port}, default broadcast ${defaultBroadcast}:${defaultWolPort}`);
});
