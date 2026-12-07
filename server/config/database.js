const mysql = require('mysql2');

const db = mysql.createConnection({
  host: process.env.DB_HOST || 'mariadb',
  user: process.env.DB_USER || 'esp32airco',
  password: process.env.DB_PASSWORD || 'changeme',
  database: process.env.DB_NAME || 'home',
  port: Number(process.env.DB_PORT || 3306),
  // Keep DATETIME values as wall-clock strings. JavaScript Date coercion silently
  // reinterprets them through the container timezone and shifts local schedules.
  dateStrings: true,
});

db.connect(err => {
  if (err) {
    console.error('Error connecting to MariaDB:', err);
    return;
  }
  console.log('Connected to MariaDB');
});

module.exports = db;
