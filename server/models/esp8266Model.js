const db = require('../config/database');

function upsertDevice(deviceId, state = 'OFF', ipAddress = null, metadata = {}) {
  const query = `
    INSERT INTO remote_devices (
      device_id,
      device_name,
      state,
      type,
      device_type,
      firmware_version,
      ip_address,
      wifi_rssi_dbm,
      uptime_seconds,
      free_heap_bytes,
      reset_reason
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
      last_seen = NOW(),
      state = VALUES(state),
      device_name = COALESCE(remote_devices.device_name, VALUES(device_name)),
      type = COALESCE(VALUES(type), type),
      device_type = COALESCE(VALUES(device_type), device_type),
      firmware_version = COALESCE(VALUES(firmware_version), firmware_version),
      ip_address = COALESCE(VALUES(ip_address), ip_address),
      wifi_rssi_dbm = COALESCE(VALUES(wifi_rssi_dbm), wifi_rssi_dbm),
      uptime_seconds = COALESCE(VALUES(uptime_seconds), uptime_seconds),
      free_heap_bytes = COALESCE(VALUES(free_heap_bytes), free_heap_bytes),
      reset_reason = COALESCE(VALUES(reset_reason), reset_reason)
  `;
  const values = [
    deviceId,
    metadata.deviceName || null,
    state,
    metadata.type || normalizeDeviceType(metadata.deviceType) || 'Switch',
    metadata.deviceType || null,
    metadata.firmwareVersion || null,
    ipAddress,
    metadata.wifiRssiDbm ?? null,
    metadata.uptimeSeconds ?? null,
    metadata.freeHeapBytes ?? null,
    metadata.resetReason || null,
  ];
  db.query(query, values, (err) => {
    if (err) console.error('[ESP8266] DB upsert error:', err);
    else console.log(`[ESP8266] Registered/updated device ${deviceId} with state ${state}`);
  });
}

function upsertPeripheral(payload, ipAddress = null, callback = () => {}) {
  const deviceId = payload.deviceId || payload.device_id;
  if (!deviceId) {
    callback(new Error('missing deviceId'));
    return;
  }

  const state = payload.state || payload.relayState || 'ONLINE';
  const query = `
    INSERT INTO remote_devices (
      device_id,
      device_name,
      state,
      type,
      device_type,
      firmware_version,
      ip_address,
      wifi_rssi_dbm,
      uptime_seconds,
      free_heap_bytes,
      reset_reason
    )
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
      last_seen = NOW(),
      state = VALUES(state),
      device_name = COALESCE(remote_devices.device_name, VALUES(device_name)),
      type = COALESCE(VALUES(type), type),
      device_type = COALESCE(VALUES(device_type), device_type),
      firmware_version = COALESCE(VALUES(firmware_version), firmware_version),
      ip_address = COALESCE(VALUES(ip_address), ip_address),
      wifi_rssi_dbm = COALESCE(VALUES(wifi_rssi_dbm), wifi_rssi_dbm),
      uptime_seconds = COALESCE(VALUES(uptime_seconds), uptime_seconds),
      free_heap_bytes = COALESCE(VALUES(free_heap_bytes), free_heap_bytes),
      reset_reason = COALESCE(VALUES(reset_reason), reset_reason)
  `;
  db.query(query, [
    deviceId,
    payload.deviceName || null,
    state,
    payload.type || normalizeDeviceType(payload.deviceType) || 'Controller',
    payload.deviceType || null,
    payload.firmwareVersion || null,
    ipAddress || payload.localIp || null,
    payload.wifiRssiDbm ?? null,
    payload.uptimeSeconds ?? null,
    payload.freeHeapBytes ?? null,
    payload.resetReason || null,
  ], callback);
}

function normalizeDeviceType(deviceType) {
  if (!deviceType) return null;
  if (String(deviceType).toUpperCase().includes('SWITCH')) return 'Switch';
  if (String(deviceType).toUpperCase().includes('AIRCO')) return 'Controller';
  if (String(deviceType).toUpperCase().includes('GREENHOUSE')) return 'Controller';
  return 'Controller';
}

function checkDeviceExists(deviceId, callback) {
  const query = 'SELECT id FROM remote_devices WHERE device_id = ? LIMIT 1';
  db.query(query, [deviceId], (err, results) => {
    if (err) {
      console.error('[ESP8266] DB check error:', err);
      return callback(err, null);
    }
    const exists = results.length > 0;
    callback(null, exists);
  });
}

function updateIp(deviceId, ipAddress, callback = () => {}) {
  if (!ipAddress) {
    callback(null);
    return;
  }

  const query = 'UPDATE remote_devices SET ip_address = ?, last_seen = NOW() WHERE device_id = ?';
  db.query(query, [ipAddress, deviceId], callback);
}

module.exports = {
  upsertDevice,
  upsertPeripheral,
  checkDeviceExists,
  updateIp
};
