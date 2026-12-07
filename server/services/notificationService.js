const fetch = require('node-fetch');
const nodemailer = require('nodemailer');
const db = require('../config/database');
const activityModel = require('../models/activityModel');

const notificationPollIntervalMs = 15000;

function query(sql, params = []) {
  return new Promise((resolve, reject) => {
    db.query(sql, params, (err, rows) => {
      if (err) reject(err);
      else resolve(rows);
    });
  });
}

async function getSettings() {
  const rows = await query(
    `SELECT setting_key, setting_value
     FROM system_settings
     WHERE setting_key LIKE 'telegram_%' OR setting_key LIKE 'email_%'`
  );
  return rows.reduce((settings, row) => {
    settings[row.setting_key] = row.setting_value;
    return settings;
  }, {});
}

async function sendTelegram(settings, job) {
  if (!settings.telegram_bot_token || !settings.telegram_chat_id) {
    throw new Error('Telegram is not configured');
  }

  const response = await fetch(
    `https://api.telegram.org/bot${settings.telegram_bot_token}/sendMessage`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        chat_id: job.recipient || settings.telegram_chat_id,
        text: job.message,
      }),
    }
  );

  if (!response.ok) {
    throw new Error(`Telegram returned HTTP ${response.status}`);
  }
}

function createEmailTransport(settings) {
  if (!settings.email_host || !settings.email_port) {
    throw new Error('Email SMTP host and port are not configured');
  }

  const transportOptions = {
    host: settings.email_host,
    port: Number(settings.email_port),
    secure: settings.email_secure === '1',
  };

  if (settings.email_username) {
    transportOptions.auth = {
      user: settings.email_username,
      pass: settings.email_password || '',
    };
  }

  return nodemailer.createTransport(transportOptions);
}

async function sendEmail(settings, job) {
  if (!settings.email_from || !settings.email_to) {
    throw new Error('Email sender and recipient are not configured');
  }

  const transport = createEmailTransport(settings);
  await transport.sendMail({
    from: settings.email_from,
    to: job.recipient || settings.email_to,
    subject: job.subject || 'HomeServer alarm',
    text: job.message,
  });
}

async function markSent(id) {
  await query(
    `UPDATE notification_outbox
     SET status = 'SENT', attempts = attempts + 1, sent_at = NOW(), last_error = NULL
     WHERE id = ?`,
    [id]
  );
}

async function markFailed(id, error) {
  const message = String(error?.message || error || 'Unknown notification error').slice(0, 255);
  await query(
    `UPDATE notification_outbox
     SET attempts = attempts + 1,
         status = IF(attempts + 1 >= 3, 'FAILED', 'PENDING'),
         last_error = ?
     WHERE id = ?`,
    [message, id]
  );
}

async function processPendingNotifications() {
  const jobs = await query(
    `SELECT id, event_log_id, channel, recipient, subject, message
     FROM notification_outbox
     WHERE status = 'PENDING'
     ORDER BY created_at ASC
     LIMIT 10`
  );
  if (!jobs.length) {
    return;
  }

  const settings = await getSettings();
  for (const job of jobs) {
    try {
      if (job.channel === 'TELEGRAM') {
        await sendTelegram(settings, job);
      } else if (job.channel === 'EMAIL') {
        await sendEmail(settings, job);
      } else {
        throw new Error(`Unsupported notification channel ${job.channel}`);
      }
      await markSent(job.id);
      activityModel.recordEvent({
        eventType: 'NOTIFICATION',
        device: 'notifications',
        message: `${job.channel} notification sent`,
        payload: {
          channel: job.channel,
          outboxId: job.id,
          eventLogId: job.event_log_id,
        },
      });
    } catch (error) {
      console.error(`[Notifications] Failed ${job.channel} job ${job.id}:`, error.message || error);
      await markFailed(job.id, error);
      activityModel.recordEvent({
        eventType: 'NOTIFICATION',
        device: 'notifications',
        message: `${job.channel} notification failed: ${String(error.message || error).slice(0, 180)}`,
        payload: {
          channel: job.channel,
          outboxId: job.id,
          eventLogId: job.event_log_id,
        },
      });
    }
  }
}

function start() {
  setInterval(() => {
    processPendingNotifications().catch((error) => {
      console.error('[Notifications] Poll failed:', error);
    });
  }, notificationPollIntervalMs);
}

module.exports = { start, processPendingNotifications };
