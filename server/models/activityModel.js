const db = require('../config/database');

function recordEvent({ eventType, device, message = '', payload = null, active = 0 }, callback = () => {}) {
  const normalizedType = String(eventType || '').trim().toUpperCase().slice(0, 32);
  const normalizedDevice = String(device || 'system').trim().toLowerCase().slice(0, 64);
  const normalizedMessage = String(message || '').trim().slice(0, 255);
  const payloadJson = payload ? JSON.stringify(payload) : null;

  if (!normalizedType || !normalizedDevice) {
    callback(new Error('eventType and device are required'));
    return;
  }

  db.query(
    `INSERT INTO event_log (event_type, device, message, payload_json, active, created_at)
     VALUES (?, ?, ?, ?, ?, NOW())`,
    [normalizedType, normalizedDevice, normalizedMessage, payloadJson, active ? 1 : 0],
    callback
  );
}

module.exports = {
  recordEvent,
};
