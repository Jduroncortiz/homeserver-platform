const db = require('../config/database');

function recordAlarm(device, payload, callback = () => {}) {
  const message = payload.message || null;
  const payloadJson = JSON.stringify(payload || {});
  const query = `
    INSERT INTO event_log (event_type, device, message, payload_json, active)
    VALUES ('ALARM', ?, ?, ?, 1)
  `;
  db.query(query, [device, message, payloadJson], callback);
}

function recordAlarmWithNotifications(device, payload, callback = () => {}) {
  recordAlarm(device, payload, (err, result) => {
    if (err) {
      callback(err);
      return;
    }
    queueAlarmNotifications(result.insertId, payload.message || 'HomeServer alarm', callback);
  });
}

function queueAlarmNotifications(eventLogId, message, callback = () => {}) {
  const settingsQuery = `
    SELECT setting_key, setting_value
    FROM system_settings
    WHERE setting_key IN (
      'telegram_enabled', 'telegram_chat_id',
      'email_enabled', 'email_to'
    )
  `;

  db.query(settingsQuery, (settingsErr, rows) => {
    if (settingsErr) {
      callback(settingsErr);
      return;
    }

    const settings = (rows || []).reduce((acc, row) => {
      acc[row.setting_key] = row.setting_value;
      return acc;
    }, {});

    const jobs = [];
    if (settings.telegram_enabled === '1' && settings.telegram_chat_id) {
      jobs.push(['TELEGRAM', settings.telegram_chat_id, null, message]);
    }
    if (settings.email_enabled === '1' && settings.email_to) {
      jobs.push(['EMAIL', settings.email_to, 'HomeServer greenhouse alarm', message]);
    }

    if (!jobs.length) {
      callback(null);
      return;
    }

    const values = jobs.map(([channel, recipient, subject, jobMessage]) => [
      eventLogId,
      channel,
      recipient,
      subject,
      jobMessage,
    ]);

    db.query(
      `INSERT IGNORE INTO notification_outbox
        (event_log_id, channel, recipient, subject, message)
       VALUES ?`,
      [values],
      callback
    );
  });
}

function clearActiveAlarmByKey(device, alarmKey, callback = () => {}) {
  const query = `
    UPDATE event_log
    SET active = 0
    WHERE event_type = 'ALARM'
      AND active = 1
      AND device = ?
      AND JSON_UNQUOTE(JSON_EXTRACT(payload_json, '$.alarmKey')) = ?
  `;
  db.query(query, [device, alarmKey], callback);
}

function activeSnapshot(callback) {
  const query = `
    SELECT device, COUNT(*) AS count, MAX(created_at) AS last_time
    FROM event_log
    WHERE event_type = 'ALARM' AND active = 1
    GROUP BY device
    ORDER BY last_time DESC
  `;
  db.query(query, callback);
}

module.exports = {
  recordAlarm,
  recordAlarmWithNotifications,
  clearActiveAlarmByKey,
  activeSnapshot,
};
