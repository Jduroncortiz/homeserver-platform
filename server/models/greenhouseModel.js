const mysql = require('mysql2');

const greenhouseDb = mysql.createConnection({
  host: process.env.GH_DB_HOST || process.env.DB_HOST || 'mariadb',
  user: process.env.GH_DB_USER || 'espuser',
  password: process.env.GH_DB_PASSWORD || 'changeme',
  database: process.env.GH_DB_NAME || 'greenhouse',
  port: Number(process.env.GH_DB_PORT || process.env.DB_PORT || 3306),
  dateStrings: true,
});

greenhouseDb.connect((err) => {
  if (err) {
    console.error('Error connecting to Greenhouse MariaDB:', err);
    return;
  }
  console.log('Connected to Greenhouse MariaDB');
});

function getScheduleSnapshot(callback) {
  greenhouseDb.query(
    `SELECT
       c.led1_mode,
       c.led2_mode,
       s.led,
       s.L_on, s.L_off,
       s.M_on, s.M_off,
       s.X_on, s.X_off,
       s.J_on, s.J_off,
       s.V_on, s.V_off,
       s.S_on, s.S_off,
       s.D_on, s.D_off
     FROM current_status c
     CROSS JOIN led_schedule s
     WHERE c.id = 1
     ORDER BY s.led ASC`,
    callback
  );
}

function getLatestLedStates(callback) {
  greenhouseDb.query(
    `SELECT l.led, l.state, l.value
     FROM led_states l
     INNER JOIN (
       SELECT led, MAX(id) AS max_id
       FROM led_states
       GROUP BY led
     ) latest ON latest.max_id = l.id
     ORDER BY l.led ASC`,
    callback
  );
}

function recordLedState(led, state, value, callback = () => {}) {
  greenhouseDb.query(
    `INSERT INTO led_states (led, state, value, timestamp)
     VALUES (?, ?, ?, NOW())`,
    [led, state, value],
    callback
  );
}

function getSensorHealthAlarmConfig(callback) {
  greenhouseDb.query(
    `SELECT enabled, timeout_seconds
     FROM sensor_health_alarm_config
     WHERE id = 1
     LIMIT 1`,
    callback
  );
}

function getSensorHealthAlarmState(callback) {
  greenhouseDb.query(
    `SELECT active, missing_signature
     FROM sensor_health_alarm_state
     WHERE id = 1
     LIMIT 1`,
    callback
  );
}

function getSensorHealthSnapshot(callback) {
  greenhouseDb.query(
    `SELECT
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN dht1_temp IS NOT NULL THEN timestamp END), NOW()) AS dht1_temp_age,
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN dht1_humidity IS NOT NULL THEN timestamp END), NOW()) AS dht1_humidity_age,
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN analog1 IS NOT NULL THEN timestamp END), NOW()) AS analog1_age,
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN dht2_temp IS NOT NULL THEN timestamp END), NOW()) AS dht2_temp_age,
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN dht2_humidity IS NOT NULL THEN timestamp END), NOW()) AS dht2_humidity_age,
       TIMESTAMPDIFF(SECOND, MAX(CASE WHEN analog2 IS NOT NULL THEN timestamp END), NOW()) AS analog2_age
     FROM sensor_readings`,
    callback
  );
}

function getCropNames(callback) {
  greenhouseDb.query(
    `SELECT name1, name2
     FROM current_status
     WHERE id = 1
     LIMIT 1`,
    callback
  );
}

function updateSensorHealthAlarmState(active, missingSignature, missingSensorsJson, markTriggered, callback = () => {}) {
  greenhouseDb.query(
    `INSERT INTO sensor_health_alarm_state
       (id, active, missing_signature, missing_sensors_json, last_triggered_at)
     VALUES
       (1, ?, ?, ?, IF(?, NOW(), NULL))
     ON DUPLICATE KEY UPDATE
       active = VALUES(active),
       missing_signature = VALUES(missing_signature),
       missing_sensors_json = VALUES(missing_sensors_json),
       last_triggered_at = IF(?, NOW(), last_triggered_at)`,
    [
      active ? 1 : 0,
      missingSignature || null,
      missingSensorsJson || null,
      markTriggered ? 1 : 0,
      markTriggered ? 1 : 0,
    ],
    callback
  );
}

module.exports = {
  getScheduleSnapshot,
  getLatestLedStates,
  recordLedState,
  getSensorHealthAlarmConfig,
  getSensorHealthAlarmState,
  getSensorHealthSnapshot,
  getCropNames,
  updateSensorHealthAlarmState,
};
