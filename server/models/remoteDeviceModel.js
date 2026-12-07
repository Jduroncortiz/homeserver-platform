// models/remoteDeviceModel.js
const db = require('../config/database');

function deviceExists(deviceId, callback) {
  const query = 'SELECT 1 FROM remote_devices WHERE device_id = ? LIMIT 1';
  db.query(query, [deviceId], (err, results) => {
    if (err) return callback(err, false);
    callback(null, results.length > 0);
  });
}

function updateState(deviceId, state, callback) {
  const query = 'UPDATE remote_devices SET state = ?, last_seen = NOW() WHERE device_id = ?';
  db.query(query, [state, deviceId], (err, results) => {
    if (err) return callback(err, false);
    callback(null, results.affectedRows > 0);
  });
}

function updateScheduledState(deviceId, state, callback) {
  const query = `
    UPDATE remote_devices
    SET state = ?, mode = 'auto', last_seen = NOW()
    WHERE device_id = ?
  `;
  db.query(query, [state, deviceId], (err, results) => {
    if (err) return callback(err, false);
    callback(null, results.affectedRows > 0);
  });
}

function updateMode(deviceId, mode, callback = () => {}) {
  const normalizedMode = String(mode || '').toLowerCase() === 'auto' ? 'auto' : 'manual';
  const query = 'UPDATE remote_devices SET mode = ? WHERE device_id = ?';
  db.query(query, [normalizedMode, deviceId], (err, results) => {
    if (err) return callback(err, false);
    callback(null, results.affectedRows > 0);
  });
}

function getPendingSwitchSchedules(callback) {
  const query = `
    SELECT
      s.id,
      s.device_id,
      s.action,
      s.starting_time,
      s.enabled,
      rd.state,
      COALESCE(rd.mode, 'manual') AS mode,
      rd.device_name,
      rd.device_type,
      rd.type,
      rd.last_seen,
      rd.ip_address
    FROM switch_schedule s
    LEFT JOIN remote_devices rd ON LOWER(rd.device_id) = LOWER(s.device_id)
    WHERE s.enabled = 1
    ORDER BY s.starting_time ASC, s.id ASC
    LIMIT 100
  `;
  db.query(query, callback);
}

function getPendingSwitchSchedulesForDevice(deviceId, callback) {
  const query = `
    SELECT
      s.id,
      s.device_id,
      s.action,
      s.starting_time,
      s.enabled,
      rd.state,
      COALESCE(rd.mode, 'manual') AS mode,
      rd.device_name,
      rd.device_type,
      rd.type,
      rd.last_seen,
      rd.ip_address
    FROM switch_schedule s
    LEFT JOIN remote_devices rd ON LOWER(rd.device_id) = LOWER(s.device_id)
    WHERE s.enabled = 1 AND LOWER(s.device_id) = LOWER(?)
    ORDER BY s.starting_time ASC, s.id ASC
    LIMIT 30
  `;
  db.query(query, [deviceId], callback);
}

function getDueSwitchSchedules(currentTime, callback) {
  // Kept for backward compatibility with older callers. The scheduler now uses
  // getPendingSwitchSchedules() and performs the due/mode decisions in JS so
  // mismatched time zones or hidden SQL filters cannot silently hide schedules.
  getPendingSwitchSchedules((err, rows) => {
    if (err) return callback(err);
    const due = (rows || []).filter((row) => String(row.starting_time || '') <= currentTime);
    callback(null, due);
  });
}

function markSwitchScheduleExecuted(scheduleId, callback = () => {}) {
  db.query('UPDATE switch_schedule SET enabled = 0 WHERE id = ?', [scheduleId], callback);
}

function markSwitchScheduleExecutedForDevice(scheduleId, deviceId, callback = () => {}) {
  db.query(
    'UPDATE switch_schedule SET enabled = 0 WHERE id = ? AND device_id = ?',
    [scheduleId, deviceId],
    callback
  );
}

module.exports = {
  deviceExists,
  updateState,
  updateScheduledState,
  updateMode,
  getPendingSwitchSchedules,
  getPendingSwitchSchedulesForDevice,
  getDueSwitchSchedules,
  markSwitchScheduleExecuted,
  markSwitchScheduleExecutedForDevice,
};
