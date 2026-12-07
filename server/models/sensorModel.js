// ======= models/sensorModel.js for Airco ESP32 =======
const db = require('../config/database');

const updateTemperatureRoom = (data, callback) => {
  const query = `UPDATE airco_temphum SET tempRoom = ?, humRoom = ?
      WHERE id = (SELECT MAX(id) FROM airco_temphum)`;
  const values = [
    data.temp ?? null,
    data.hum ?? null
  ];
  db.query(query, values, callback);
};

const updateTemperatureLiving = (tempInt, humInt, tempOutside = null, weather = null, solarIntensity = null, callback = () => {}) => {
  const query = `
  INSERT INTO airco_temphum (time_stamp, tempLiving, humLiving, tempOutside, weather, solarIntensity)
VALUES (UTC_TIMESTAMP(), ?, ?, ?, ?, ?)
  `;
  db.query(query, [tempInt, humInt, tempOutside, weather, solarIntensity], callback);
};

const getLatestStatus = (callback) => {
  db.query('SELECT * FROM airco_status', (err, results) => {
    if (err || results.length === 0) return callback(err || new Error('No status found'));
    callback(null, results[0]);
  });
};

const getLatestSensorData = (callback) => {
  db.query('SELECT * FROM airco_temphum ORDER BY id DESC LIMIT 1', (err, results) => {
    if (err || results.length === 0) return callback(err || new Error('No sensor data found'));
    callback(null, results[0]);
  });
};

const getLatestSchedule = (currentTime, callback) => {
  db.query(
    'SELECT * FROM airco_schedule WHERE starting_time >= ? ORDER BY starting_time ASC LIMIT 1',
    [currentTime],
    (err, results) => {
      if (err || results.length === 0) return callback(err || null, null);
      callback(null, results[0]);
    }
  );
};

const insertAircoStatus = (data, callback) => {
  const { setpoint, working, mode, fan_status, sleep_status } = data;

  const query = `
    UPDATE airco_status
    SET setpoint = ?, working = ?, mode = ?, fan_status = ?, sleep_status = ?
    LIMIT 1
  `;

  const values = [
    setpoint ?? null,
    working ?? 0,
    mode ?? '',
    fan_status ?? '',
    sleep_status ?? 0
  ];

  db.query(query, values, callback);
};

const getUpcomingSchedule = (from, to, callback) => {
  const query = `
    SELECT * FROM airco_schedule
    WHERE starting_time BETWEEN ? AND ?
    ORDER BY starting_time ASC LIMIT 1
  `;
  db.query(query, [from, to], (err, results) => {
    if (err || results.length === 0) return callback(err || null, null);
    callback(null, results[0]);
  });
};


module.exports = {
  updateTemperatureRoom,
  getLatestStatus,
  getLatestSensorData,
  getLatestSchedule,
  insertAircoStatus, // ✅ Make sure it's exported here!
  updateTemperatureLiving,
    getUpcomingSchedule
};



