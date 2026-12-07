const db = require('../config/database');

function updateStatus(payload, callback = () => {}) {
  const query = `
    UPDATE heater_status
    SET enabled = ?,
        mode = ?,
        setpoint = ?,
        measured_temperature = ?,
        output_state = ?,
        kp = ?,
        ki = ?,
        kd = ?,
        sample_interval_seconds = ?,
        last_seen = NOW()
    WHERE id = 1
  `;

  db.query(query, [
    payload.enabled ? 1 : 0,
    payload.mode || 'AUTO',
    payload.setpoint ?? null,
    payload.measuredTemperature ?? null,
    payload.outputState || 'OFF',
    payload.kp ?? null,
    payload.ki ?? null,
    payload.kd ?? null,
    payload.sampleIntervalSeconds ?? 5,
  ], callback);
}

function updateDesiredConfig(payload, callback = () => {}) {
  const query = `
    UPDATE heater_status
    SET enabled = COALESCE(?, enabled),
        mode = COALESCE(?, mode),
        setpoint = COALESCE(?, setpoint),
        kp = COALESCE(?, kp),
        ki = COALESCE(?, ki),
        kd = COALESCE(?, kd),
        sample_interval_seconds = COALESCE(?, sample_interval_seconds)
    WHERE id = 1
  `;

  db.query(query, [
    payload.enabled === undefined ? null : (payload.enabled ? 1 : 0),
    payload.mode ?? null,
    payload.setpoint ?? null,
    payload.kp ?? null,
    payload.ki ?? null,
    payload.kd ?? null,
    payload.sampleIntervalSeconds ?? null,
  ], callback);
}

function getCurrentStatus(callback) {
  db.query('SELECT * FROM heater_status WHERE id = 1 LIMIT 1', (err, results) => {
    if (err || results.length === 0) {
      callback(err || new Error('No heater status found'));
      return;
    }
    callback(null, results[0]);
  });
}

function getLatestSchedule(currentTime, callback) {
  db.query(
    'SELECT * FROM heater_schedule WHERE starting_time >= ? ORDER BY starting_time ASC LIMIT 1',
    [currentTime],
    (err, results) => {
      if (err || results.length === 0) {
        callback(err || null, null);
        return;
      }
      callback(null, results[0]);
    }
  );
}

module.exports = {
  updateStatus,
  updateDesiredConfig,
  getCurrentStatus,
  getLatestSchedule,
};
