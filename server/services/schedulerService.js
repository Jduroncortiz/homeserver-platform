// services/schedulerService.js
const websocketController = require('../controllers/websocketController');
const commandDispatcher = require('../controllers/commandDispatcher');
const sensorModel = require('../models/sensorModel');
const heaterModel = require('../models/heaterModel');
const greenhouseModel = require('../models/greenhouseModel');
const alarmModel = require('../models/alarmModel');
const activityModel = require('../models/activityModel');
const remoteDeviceModel = require('../models/remoteDeviceModel');
const fetch = require('node-fetch');

const scheduleCheckInterval = 30 * 1000;
const externalUpdateInterval = 15 * 60 * 1000;
const externalDataUrl = process.env.EXTERNAL_DATA_URL || 'http://web/php/system/dashboard-data.php';
const greenhouseSensorHealthAlarmKey = 'greenhouse-sensor-health';
let greenhouseSensorHealthCheckRunning = false;

function localTimestamp(offsetMs = 0) {
  return new Date(Date.now() + offsetMs).toLocaleString('sv-SE', {
    timeZone: 'Europe/Brussels'
  }).replace('T', ' ');
}

function start() {
  websocketController.setGreenhouseRegistrationHandler(() => applyGreenhouseLightSchedule({ force: true }));
  applyGreenhouseLightSchedule();
  evaluateGreenhouseSensorHealthAlarm();

  const runSchedulerTick = () => {
    const currentTime = localTimestamp();
    const nextWindowEnd = localTimestamp(scheduleCheckInterval);

    if (process.env.SCHEDULER_VERBOSE === '1') {
      console.log(`\n== Scheduler Tick at ${currentTime} ==`);
    }
    applyUpcomingHeaterSchedule(currentTime, nextWindowEnd);
    applyUpcomingSwitchSchedules(currentTime);
    applyGreenhouseLightSchedule();
    evaluateGreenhouseSensorHealthAlarm();

    sensorModel.getLatestStatus((err, status) => {
      if (err || !status) {
        console.error('Error fetching airco_status:', err);
        return;
      }

      sendUpdateCommand(status);

      if (status.mode !== 'auto') {
        return;
      }

      sensorModel.getLatestSchedule(currentTime, (scheduleErr, schedule) => {
        if (scheduleErr) {
          console.error('Error fetching airco_schedule:', scheduleErr);
          return;
        }
        if (!schedule) {
          return;
        }

        if (schedule.starting_time > nextWindowEnd) {
          return;
        }

        applyScheduledCommand(schedule, status);
      });
    });
  };

  setTimeout(runSchedulerTick, 5000);
  setInterval(runSchedulerTick, scheduleCheckInterval);

  fetchAndUpdateExternalTemp();
  setInterval(fetchAndUpdateExternalTemp, externalUpdateInterval);
}

function queryGreenhouse(method, ...args) {
  return new Promise((resolve, reject) => {
    method(...args, (err, rows) => {
      if (err) reject(err);
      else resolve(rows);
    });
  });
}

function sensorLabelMap(cropNames = {}) {
  const crop1 = cropNames.name1 || 'Crop 1';
  const crop2 = cropNames.name2 || 'Crop 2';
  return [
    { key: 'dht1_temp_age', crop: 1, metric: 'temperature', label: `${crop1} temperature` },
    { key: 'dht1_humidity_age', crop: 1, metric: 'humidity', label: `${crop1} humidity` },
    { key: 'analog1_age', crop: 1, metric: 'soil', label: `${crop1} soil moisture` },
    { key: 'dht2_temp_age', crop: 2, metric: 'temperature', label: `${crop2} temperature` },
    { key: 'dht2_humidity_age', crop: 2, metric: 'humidity', label: `${crop2} humidity` },
    { key: 'analog2_age', crop: 2, metric: 'soil', label: `${crop2} soil moisture` },
  ];
}

function missingSensorSnapshot(snapshot, timeoutSeconds, cropNames) {
  const row = snapshot || {};
  return sensorLabelMap(cropNames).reduce((missing, sensor) => {
    const rawAge = row[sensor.key];
    const ageSeconds = rawAge === null || rawAge === undefined ? null : Number(rawAge);
    if (ageSeconds === null || !Number.isFinite(ageSeconds) || ageSeconds > timeoutSeconds) {
      missing.push({
        crop: sensor.crop,
        metric: sensor.metric,
        label: sensor.label,
        ageSeconds,
      });
    }
    return missing;
  }, []);
}

function sensorMissingSignature(missingSensors) {
  return missingSensors
    .map((sensor) => `${sensor.crop}:${sensor.metric}`)
    .sort()
    .join('|');
}

function clearGreenhouseSensorHealthAlarm() {
  alarmModel.clearActiveAlarmByKey('greenhouse-controller', greenhouseSensorHealthAlarmKey, (clearErr) => {
    if (clearErr) {
      console.error('[GREENHOUSE] Failed to clear sensor health alarm:', clearErr);
    }
  });
}

async function evaluateGreenhouseSensorHealthAlarm() {
  if (greenhouseSensorHealthCheckRunning) {
    return;
  }
  greenhouseSensorHealthCheckRunning = true;

  try {
    const [configRows, stateRows, snapshotRows, cropNameRows] = await Promise.all([
      queryGreenhouse(greenhouseModel.getSensorHealthAlarmConfig),
      queryGreenhouse(greenhouseModel.getSensorHealthAlarmState),
      queryGreenhouse(greenhouseModel.getSensorHealthSnapshot),
      queryGreenhouse(greenhouseModel.getCropNames),
    ]);

    const config = configRows?.[0] || { enabled: 0, timeout_seconds: 300 };
    const state = stateRows?.[0] || { active: 0, missing_signature: null };
    const enabled = Number(config.enabled) === 1;
    const timeoutSeconds = Math.max(30, Number(config.timeout_seconds || 300));
    const missingSensors = enabled
      ? missingSensorSnapshot(snapshotRows?.[0], timeoutSeconds, cropNameRows?.[0])
      : [];
    const missingSignature = sensorMissingSignature(missingSensors);
    const currentlyActive = Number(state.active) === 1;
    const previousSignature = state.missing_signature || '';
    const shouldBeActive = enabled && missingSensors.length > 0;

    if (!shouldBeActive) {
      if (currentlyActive) {
        greenhouseModel.updateSensorHealthAlarmState(false, null, null, false, (err) => {
          if (err) {
            console.error('[GREENHOUSE] Failed to update sensor health alarm state:', err);
          }
        });
        clearGreenhouseSensorHealthAlarm();
      }
      return;
    }

    const missingSensorsJson = JSON.stringify(missingSensors);
    const newlyTriggered = !currentlyActive || previousSignature !== missingSignature;
    greenhouseModel.updateSensorHealthAlarmState(
      true,
      missingSignature,
      missingSensorsJson,
      newlyTriggered,
      (err) => {
        if (err) {
          console.error('[GREENHOUSE] Failed to persist sensor health alarm state:', err);
        }
      }
    );

    if (!newlyTriggered) {
      return;
    }

    const message = `Greenhouse sensor values missing for more than ${Math.round(timeoutSeconds / 60)} min: ${missingSensors.map((sensor) => sensor.label).join(', ')}`;
    const payload = {
      alarmKey: greenhouseSensorHealthAlarmKey,
      metric: 'sensor-health',
      timeoutSeconds,
      missingSensors,
      message,
    };

    const recordAlarm = () => alarmModel.recordAlarmWithNotifications('greenhouse-controller', payload, (alarmErr) => {
      if (alarmErr) {
        console.error('[GREENHOUSE] Failed to record sensor health alarm:', alarmErr);
        return;
      }
      activityModel.recordEvent({
        eventType: 'ALARM',
        device: 'greenhouse-controller',
        message,
        payload,
      });
    });

    if (currentlyActive) {
      alarmModel.clearActiveAlarmByKey('greenhouse-controller', greenhouseSensorHealthAlarmKey, (clearErr) => {
        if (clearErr) {
          console.error('[GREENHOUSE] Failed to replace sensor health alarm:', clearErr);
          return;
        }
        recordAlarm();
      });
    } else {
      recordAlarm();
    }
  } catch (error) {
    console.error('[GREENHOUSE] Sensor health alarm check failed:', error);
  } finally {
    greenhouseSensorHealthCheckRunning = false;
  }
}

function localWallClockParts(date = new Date()) {
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Europe/Brussels',
    weekday: 'short',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(date);
  const byType = Object.fromEntries(parts.map((part) => [part.type, part.value]));
  const dayCodeByWeekday = {
    Mon: 'L',
    Tue: 'M',
    Wed: 'X',
    Thu: 'J',
    Fri: 'V',
    Sat: 'S',
    Sun: 'D',
  };

  return {
    dayCode: dayCodeByWeekday[byType.weekday],
    minuteOfDay: (Number(byType.hour) * 60) + Number(byType.minute),
  };
}

function previousDayCode(dayCode) {
  const ordered = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
  const index = ordered.indexOf(dayCode);
  return index <= 0 ? 'D' : ordered[index - 1];
}

function parseMinutesSinceMidnight(value) {
  if (!value || typeof value !== 'string') {
    return null;
  }
  const match = value.match(/^(\d{2}):(\d{2})(?::\d{2})?$/);
  if (!match) {
    return null;
  }

  const hour = Number(match[1]);
  const minute = Number(match[2]);
  if (hour > 23 || minute > 59) {
    return null;
  }
  return (hour * 60) + minute;
}

function isGreenhouseLedScheduledOn(schedule, dayCode, minuteOfDay) {
  const onMinute = parseMinutesSinceMidnight(schedule[`${dayCode}_on`]);
  const offMinute = parseMinutesSinceMidnight(schedule[`${dayCode}_off`]);

  if (onMinute !== null && offMinute !== null && onMinute !== offMinute) {
    if (onMinute < offMinute && minuteOfDay >= onMinute && minuteOfDay < offMinute) {
      return true;
    }
    if (onMinute > offMinute && minuteOfDay >= onMinute) {
      return true;
    }
  }

  const previousCode = previousDayCode(dayCode);
  const previousOn = parseMinutesSinceMidnight(schedule[`${previousCode}_on`]);
  const previousOff = parseMinutesSinceMidnight(schedule[`${previousCode}_off`]);
  return previousOn !== null
    && previousOff !== null
    && previousOn > previousOff
    && minuteOfDay < previousOff;
}

function applyGreenhouseLightSchedule({ force = false } = {}) {
  greenhouseModel.getScheduleSnapshot((scheduleErr, scheduleRows) => {
    if (scheduleErr) {
      console.error('[GREENHOUSE] Failed to load LED schedules:', scheduleErr);
      return;
    }
    if (!scheduleRows || scheduleRows.length === 0) {
      return;
    }

    greenhouseModel.getLatestLedStates((stateErr, stateRows) => {
      if (stateErr) {
        console.error('[GREENHOUSE] Failed to load LED states:', stateErr);
        return;
      }

      const statesByLed = new Map((stateRows || []).map((row) => [Number(row.led), row]));
      const { dayCode, minuteOfDay } = localWallClockParts();

      scheduleRows.forEach((schedule) => {
        const led = Number(schedule.led);
        const mode = led === 1 ? schedule.led1_mode : schedule.led2_mode;
        if (mode !== 'Schedule') {
          return;
        }

        const shouldBeOn = isGreenhouseLedScheduledOn(schedule, dayCode, minuteOfDay);
        const desiredState = shouldBeOn ? 'on' : 'off';
        const desiredValue = shouldBeOn ? 255 : 0;
        const currentState = statesByLed.get(led);
        const stateAlreadyMatches = currentState
          && String(currentState.state).toLowerCase() === desiredState
          && Number(currentState.value) === desiredValue;

        if (!force && stateAlreadyMatches) {
          return;
        }

        const command = {
          target: 'GREENHOUSE',
          action: 'SET',
          payload: {
            led,
            state: desiredState,
            pwm: desiredValue,
            source: 'schedule',
          },
        };

        const delivered = websocketController.sendToGreenhouseController(command);
        if (!delivered) {
          console.warn('[GREENHOUSE] Scheduled command skipped because no controller is connected:', command);
          return;
        }

        if (!stateAlreadyMatches) {
          greenhouseModel.recordLedState(led, desiredState, desiredValue, (recordErr) => {
            if (recordErr) {
              console.error('[GREENHOUSE] Failed to persist scheduled LED state:', recordErr);
              return;
            }

            activityModel.recordEvent({
              eventType: 'GREENHOUSE',
              device: 'greenhouse-controller',
              message: `Scheduled LED ${led} turned ${desiredState}`,
              payload: {
                led,
                state: desiredState,
                pwm: desiredValue,
                source: 'schedule',
              },
            }, (activityErr) => {
              if (activityErr) {
                console.error('[Activity] Failed to log greenhouse schedule event:', activityErr);
              }
            });
          });
        }
      });
    });
  });
}

function applyUpcomingHeaterSchedule(currentTime, nextWindowEnd) {
  heaterModel.getCurrentStatus((statusErr, status) => {
    if (statusErr || !status || status.mode !== 'AUTO') {
      if (statusErr) {
        console.error('Error fetching heater_status:', statusErr);
      }
      return;
    }

    heaterModel.getLatestSchedule(currentTime, (scheduleErr, schedule) => {
      if (scheduleErr) {
        console.error('Error fetching heater_schedule:', scheduleErr);
        return;
      }
      if (!schedule || schedule.starting_time > nextWindowEnd) {
        return;
      }

      const payload = {
        enabled: schedule.action === 'TURN_ON',
        mode: status.mode,
        setpoint: schedule.setpoint !== null && schedule.setpoint !== undefined
          ? Number(schedule.setpoint)
          : Number(status.setpoint),
      };

      heaterModel.updateDesiredConfig(payload, (updateErr) => {
        if (updateErr) {
          console.error('[AUTO] Failed to update heater_status after scheduled SET:', updateErr);
          return;
        }

        commandDispatcher.enqueueCommand({
          target: 'HEATER',
          action: 'SET',
          payload,
        });
      });
    });

  });
}


function normalizeScheduleTimestamp(value) {
  if (!value) return '';
  if (value instanceof Date) {
    return value.toLocaleString('sv-SE', { timeZone: 'Europe/Brussels' }).replace('T', ' ');
  }

  // MariaDB DATETIME normally arrives as "YYYY-MM-DD HH:mm:ss" because
  // dateStrings=true is enabled. Accept datetime-local style too.
  const raw = String(value).trim().replace('T', ' ');
  const match = raw.match(/^(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})(?::(\d{2}))?/);
  if (!match) return raw;
  return `${match[1]} ${match[2]}:${match[3] || '00'}`;
}

function switchScheduleMode(schedule) {
  return String(schedule.mode || 'manual').trim().toLowerCase() === 'auto' ? 'auto' : 'manual';
}

function applyUpcomingSwitchSchedules(currentTime) {
  remoteDeviceModel.getPendingSwitchSchedules((scheduleErr, rows) => {
    if (scheduleErr) {
      console.error('[SWITCH] Error fetching switch_schedule:', scheduleErr);
      return;
    }

    const pending = rows || [];
    const dueRows = pending.filter((schedule) => normalizeScheduleTimestamp(schedule.starting_time) <= currentTime);

    if (pending.length > 0) {
      const next = pending[0];
      console.log(
        `[SWITCH] Scheduler tick ${currentTime}: ${pending.length} pending, ${dueRows.length} due. ` +
        `Next #${next.id} ${next.device_id} ${next.action} at ${normalizeScheduleTimestamp(next.starting_time)} ` +
        `(mode=${switchScheduleMode(next)}, state=${next.state || 'unknown'})`
      );
    }

    dueRows.forEach((schedule) => {
      const scheduledAt = normalizeScheduleTimestamp(schedule.starting_time);
      const nextState = String(schedule.action || '').toUpperCase() === 'ON' ? 'ON' : 'OFF';
      const currentState = String(schedule.state || 'OFF').toUpperCase() === 'ON' ? 'ON' : 'OFF';
      const mode = switchScheduleMode(schedule);

      if (!schedule.device_name && !schedule.device_type && !schedule.type) {
        console.warn(`[SWITCH] Schedule ${schedule.id} references unknown device ${schedule.device_id}; leaving pending.`);
        return;
      }

      if (mode !== 'auto') {
        // Do not let old due entries accumulate forever. If the user changed the
        // switch back to Manual before the due time, the schedule is considered
        // intentionally skipped.
        remoteDeviceModel.markSwitchScheduleExecutedForDevice(schedule.id, schedule.device_id, (markErr) => {
          if (markErr) {
            console.error(`[SWITCH] Failed to skip manual-mode schedule ${schedule.id}:`, markErr);
            return;
          }
          console.log(`[SWITCH] Schedule ${schedule.id} skipped at ${currentTime}: ${schedule.device_id} is in Manual mode.`);
        });
        return;
      }

      // If the DB already shows the desired state, consume the schedule. This
      // covers ACK-less firmware and also prevents repeats after a successful
      // command whose ACK was missed by the server.
      if (nextState === currentState) {
        remoteDeviceModel.markSwitchScheduleExecutedForDevice(schedule.id, schedule.device_id, (markErr) => {
          if (markErr) {
            console.error(`[SWITCH] Failed to mark already-satisfied schedule ${schedule.id} executed:`, markErr);
            return;
          }
          console.log(`[SWITCH] Schedule ${schedule.id} already satisfied for ${schedule.device_id}; marked executed.`);
        });
        return;
      }

      const command = {
        target: schedule.device_id,
        action: 'SET',
        payload: {
          state: nextState,
          deviceId: schedule.device_id,
          device_id: schedule.device_id,
          source: 'schedule',
          scheduleId: schedule.id,
          scheduledAt,
        },
      };

      console.log(`[SWITCH] Sending due schedule ${schedule.id} to ${schedule.device_id}: ${nextState} (scheduled ${scheduledAt})`);
      const delivered = websocketController.sendToRemoteDevice(schedule.device_id, command);
      if (!delivered) {
        console.warn(`[SWITCH] Due schedule ${schedule.id} for ${schedule.device_id} is waiting because the device is not connected.`);
        return;
      }

      console.log(`[SWITCH] Schedule ${schedule.id} delivered to ${schedule.device_id}; waiting for ACK/state report before consuming it.`);
    });
  });
}

function pickFirstDefined(a, b) {
  return a !== undefined && a !== null ? a : b;
}

function parseDashboardValue(value) {
  const numeric = Number(value);
  return Number.isFinite(numeric) ? numeric : null;
}

function fetchAndUpdateExternalTemp() {
  fetch(externalDataUrl)
    .then((res) => {
      if (!res.ok) {
        console.warn(`[Airco DB] External endpoint returned HTTP ${res.status} (${externalDataUrl}).`);
        return null;
      }
      return res.json();
    })
    .then((data) => {
      if (!data) {
        return;
      }

      const tempInt = parseDashboardValue(pickFirstDefined(data.tempInt, data.temp1));
      const humInt = parseDashboardValue(pickFirstDefined(data.humInt, data.hum1));

      if (tempInt === null || humInt === null) {
        console.warn('[Airco DB] External endpoint did not return numeric temp/hum:', data);
        return;
      }

      if (['logged', 'recent'].includes(data.climateHistory)) {
        console.log(`[Airco DB] Climate history ${data.climateHistory} by dashboard endpoint:`, tempInt, humInt);
        return;
      }

      const tempExt = parseDashboardValue(data.tempExt);
      const solarIntensity = parseDashboardValue(data.solarIntensity ?? data.intExt);
      const weather = typeof data.weather === 'string' ? data.weather : null;
      sensorModel.updateTemperatureLiving(tempInt, humInt, tempExt, weather, solarIntensity, (err) => {
        if (err) {
          console.error('[Airco DB] Failed to update external values:', err);
        } else {
          console.log('[Airco DB] External temp/hum updated by server fallback:', tempInt, humInt);
        }
      });
    })
    .catch((err) => {
      console.error(`[Airco DB] Error calling external endpoint (${externalDataUrl}):`, err);
    });
}

function sendUpdateCommand(status) {
  const update = {
    target: 'AIRCO',
    action: 'UPDATE',
    payload: {
      state: status.working === 1 ? 'ON' : 'OFF',
      setpoint: status.setpoint,
      fan: status.fan_status,
      sleep: status.sleep_status === 1
    }
  };

  websocketController.sendToClients(update);
}

function applyScheduledCommand(schedule, currentStatus) {
  const desiredState = {
    state: schedule.action === 'TURN_ON' ? 'ON' : 'OFF',
    setpoint: schedule.setpoint !== undefined ? schedule.setpoint : currentStatus.setpoint,
    fan: schedule.fan_speed !== undefined ? schedule.fan_speed : currentStatus.fan_status,
    sleep: schedule.sleep === 1 || schedule.sleep === true
  };

  const current = {
    state: currentStatus.working === 1 ? 'ON' : 'OFF',
    setpoint: currentStatus.setpoint,
    fan: currentStatus.fan_status,
    sleep: currentStatus.sleep_status === 1
  };

  const diffsUnsorted = [];

  if (desiredState.setpoint !== undefined && desiredState.setpoint !== current.setpoint) {
    diffsUnsorted.push({ target: 'AIRCO', action: 'SET', payload: { setpoint: desiredState.setpoint } });
  }

  if (desiredState.fan !== undefined && desiredState.fan !== current.fan) {
    diffsUnsorted.push({ target: 'AIRCO', action: 'SET', payload: { fan: desiredState.fan } });
  }

  if (desiredState.state !== undefined && desiredState.state !== current.state) {
    diffsUnsorted.push({ target: 'AIRCO', action: 'SET', payload: { state: desiredState.state } });
  }

  if (diffsUnsorted.length === 0) {
    return;
  }

  const diffs = [];
  const turnOnIndex = diffsUnsorted.findIndex((d) => d.payload && d.payload.state === 'ON');
  if (turnOnIndex !== -1) {
    diffs.push(diffsUnsorted.splice(turnOnIndex, 1)[0]);
  }

  diffs.push(...diffsUnsorted.filter((d) => !d.payload || !d.payload.state));

  const turnOffIndex = diffsUnsorted.findIndex((d) => d.payload && d.payload.state === 'OFF');
  if (turnOffIndex !== -1) {
    diffs.push(diffsUnsorted[turnOffIndex]);
  }

  diffs.forEach((command) => commandDispatcher.enqueueCommand(command));

  sensorModel.insertAircoStatus({
    setpoint: desiredState.setpoint,
    working: desiredState.state === 'ON' ? 1 : 0,
    mode: currentStatus.mode,
    fan_status: desiredState.fan,
    sleep_status: desiredState.sleep ? 1 : 0
  }, (err) => {
    if (err) {
      console.error('[AUTO] Failed to update airco_status after scheduled SET:', err);
    }
  });
}

module.exports = {
  start,
  applyGreenhouseLightSchedule,
  isGreenhouseLedScheduledOn,
  localWallClockParts,
};
