const sensorModel = require('../models/sensorModel');
const esp8266Model = require('../models/esp8266Model');
const remoteDeviceModel = require('../models/remoteDeviceModel');
const heaterModel = require('../models/heaterModel');
const alarmModel = require('../models/alarmModel');
const commandDispatcher = require('./commandDispatcher');

let clients = [];
const switchScheduleDispatchMemory = new Map();
let greenhouseRegistrationHandler = null;

function handleConnection(ws, req) {
  console.log('New WebSocket connection from:', req.socket.remoteAddress);
  ws.remoteIp = normalizeRemoteIp(req.socket.remoteAddress);
  ws.clientType = null;
  ws.deviceType = null;
  ws.deviceId = null;
  clients.push(ws);

  ws.on('message', message => handleMessage(ws, message.toString().trim()));
  ws.on('close', () => {
    console.log('Client disconnected');
    const wasAircoController = ws.deviceType === 'AIRCO_CONTROLLER';
    const disconnectedDeviceId = ws.deviceId;
    const disconnectedDeviceType = ws.deviceType;
    clients = clients.filter(client => client !== ws);
    if (wasAircoController) {
      broadcastAircoControllerStatus();
    }
    if (disconnectedDeviceId && ws.clientType !== 'WEB') {
      sendToWebClients({
        target: 'WEB',
        action: 'REMOTE_DEVICE_STATE',
        payload: {
          deviceId: disconnectedDeviceId,
          device_id: disconnectedDeviceId,
          deviceType: disconnectedDeviceType || null,
          online: false,
          source: 'disconnect',
        },
      });
    }
  });
}

function handleMessage(ws, messageStr) {
  console.log('Received:', messageStr);

  if (messageStr.startsWith('{') || messageStr.startsWith('[')) {
    try {
      const json = JSON.parse(messageStr);

      if (json.target === 'SOCKET' && json.action === 'REGISTER') {
        registerSocketClient(ws, json.payload || {});
      } else if (json.target === 'SOCKET' && json.action === 'HEARTBEAT') {
        handlePeripheralHeartbeat(ws, json.payload || {});
      } else if (json.target === 'SOCKET' && json.action === 'CHECK') {
        handlePeripheralStateReport(ws, json.payload || {});
      } else if (json.target === 'WEB' && json.action === 'SET_REMOTE_MODE') {
        handleRemoteModeCommand(json.payload || {});
      } else if (json.target === 'WEB' && json.action === 'ALARM') {
        handleAlarmReport(json.payload || {});
      } else if (json.target === 'AIRCO') {
        handleAircoCommand(json);
      } else if (json.target === 'GREENHOUSE') {
        handleGreenhouseCommand(ws, json);
      } else if (json.target === 'HEATER') {
        handleHeaterCommand(json);
      } else if (json.target ==='SOCKET') {
        console.log('Data from SOCKET:', json);
        if (json.temp !== null && json.temp !== undefined && json.hum !== null && json.hum !== undefined) {
          sensorModel.updateTemperatureRoom(json, (err, result) => {
            if (err) console.error('Failed to insert temp/humidity:', err);
            else console.log('Inserted temp/humidity ID:', result.insertId);
          });
        }
      } else if (json.target === 'ESP8266' && json.action === 'CHECK_ID') {
        const { device_id } = json.payload || {};
        if (!device_id) return;
        ws.deviceId = device_id;
        if (!ws.deviceType && json.payload?.deviceType) {
          ws.deviceType = json.payload.deviceType;
        }
        esp8266Model.checkDeviceExists(device_id, (err, exists) => {
          if (err) {
            console.error('[ESP8266] DB error during CHECK_ID:', err);
            return;
          }

          if (!exists) {
            // First time this device is seen → register it now
            console.log(`[ESP8266] New device detected — auto-registering: ${device_id}`);
            esp8266Model.upsertDevice(device_id, 'OFF', ws.remoteIp); // Default state
          } else {
            esp8266Model.updateIp(device_id, ws.remoteIp, (updateErr) => {
              if (updateErr) console.error('[ESP8266] Failed to update device IP:', updateErr);
            });
          }

          const reply = {
            target: 'ESP8266',
            action: 'CHECK_ID',
            status: exists ? 'OK' : 'OK' // ← Always return OK after insertion
          };
          ws.send(JSON.stringify(reply));
        });
      } else if (json.target === 'ESP8266') {
        const { device_id, deviceId, state } = json.payload || {};
        const reportedDeviceId = device_id || deviceId;
        if (reportedDeviceId) {
          ws.deviceId = reportedDeviceId;
        }
        if (reportedDeviceId && state) {
          esp8266Model.upsertDevice(reportedDeviceId, state, ws.remoteIp);
          const scheduleId = json.payload?.scheduleId || null;
          if (scheduleId) {
            switchScheduleDispatchMemory.delete(String(scheduleId));
            remoteDeviceModel.markSwitchScheduleExecutedForDevice(scheduleId, reportedDeviceId, (scheduleErr) => {
              if (scheduleErr) {
                console.error(`[SWITCH] Failed to mark schedule ${scheduleId} executed from ESP8266 report:`, scheduleErr);
              } else {
                console.log(`[SWITCH] Schedule ${scheduleId} confirmed by ${reportedDeviceId}; marked executed.`);
              }
            });
          }
          sendToWebClients({
            target: 'WEB',
            action: 'REMOTE_DEVICE_STATE',
            payload: {
              deviceId: reportedDeviceId,
              device_id: reportedDeviceId,
              state,
              online: true,
              source: json.payload?.source || 'esp8266',
            },
          });
        } else {
          console.warn('[ESP8266] Missing device_id/deviceId or state in payload.');
        }
      } else if (json.target === 'ESP32'){
          markAircoController(ws);
      } else if (json.target === 'WEB'){
          ws.clientType = 'WEB';
          console.log('Web client identified. Nothing to do...');
      } else {
        // 🔍 Check if the target matches any dynamic remote device
        remoteDeviceModel.deviceExists(json.target, (err, exists) => {
          if (err) {
            console.error('Error checking remote_devices:', err);
          } else if (exists && json.action === 'SET') {
            console.log(`Dispatching to dynamic remote device: ${json.target}`);
            commandDispatcher.enqueueCommand(json); // Forward as-is
          } else if (exists && json.action === 'ACK') {
            const nextState = json.state || json.payload?.state || null;
            if (!nextState) {
              console.warn(`[REMOTE] ACK from ${json.target} did not include a state.`);
              return;
            }
            remoteDeviceModel.updateState(json.target, nextState, (err, updated) => {
              if (err) {
                console.error(`[REMOTE] Failed to update ${json.target} from ACK:`, err);
                return;
              }
              if (updated) {
                const scheduleId = json.scheduleId || json.payload?.scheduleId || null;
                if (scheduleId) {
                  switchScheduleDispatchMemory.delete(String(scheduleId));
                  remoteDeviceModel.markSwitchScheduleExecutedForDevice(scheduleId, json.target, (scheduleErr) => {
                    if (scheduleErr) {
                      console.error(`[SWITCH] Failed to mark schedule ${scheduleId} executed from ACK:`, scheduleErr);
                    } else {
                      console.log(`[SWITCH] Schedule ${scheduleId} acknowledged by ${json.target}; marked executed.`);
                    }
                  });
                }
                console.log(`${json.target} state updated to ${nextState} successfully`);
                sendToWebClients({
                  target: 'WEB',
                  action: 'REMOTE_DEVICE_STATE',
                  payload: {
                    deviceId: json.target,
                    device_id: json.target,
                    deviceType: json.deviceType || json.payload?.deviceType || null,
                    state: nextState,
                    online: true,
                    mode: json.mode || json.payload?.mode || null,
                    source: json.payload?.source || 'ack',
                  },
                });
              }
            });
          } else {
            console.warn('Unknown JSON payload:', json);
          }
        });
      }
    } catch (err) {
      console.error('JSON parse error:', err);
    }
  } else {
    if (messageStr === 'ESP32') {
        markAircoController(ws);
    } else if (messageStr === 'WEB') {
        ws.clientType = 'WEB';
        console.log('Web client identified');
        sendAlarmSnapshot(ws);
        sendAircoControllerStatus(ws);
    } else {
      console.log('Unknown plain message:', messageStr);
    }
  }
}


function handleRemoteModeCommand(payload) {
  const deviceId = payload.deviceId || payload.device_id;
  const mode = String(payload.mode || '').toLowerCase() === 'auto' ? 'auto' : 'manual';
  if (!deviceId) {
    console.warn('[REMOTE] Ignoring mode command without deviceId:', payload);
    return;
  }

  remoteDeviceModel.updateMode(deviceId, mode, (err, updated) => {
    if (err) {
      console.error(`[REMOTE] Failed to update mode for ${deviceId}:`, err);
      return;
    }
    if (!updated) {
      console.warn(`[REMOTE] Mode update ignored for unknown device ${deviceId}`);
      return;
    }
    broadcastRemoteDeviceState({
      deviceId,
      device_id: deviceId,
      mode,
      online: true,
      source: 'mode',
    });
  });
}

function handleAlarmReport(payload) {
  const deviceId = payload.device_id || payload.device || 'unknown';
  alarmModel.recordAlarm(deviceId, payload, (err) => {
    if (err) {
      console.error('[ALARM] Failed to record alarm:', err);
      return;
    }

    alarmModel.activeSnapshot((snapshotErr, rows) => {
      if (snapshotErr) {
        console.error('[ALARM] Failed to load active snapshot:', snapshotErr);
        return;
      }

      const active = rows.find((row) => row.device === deviceId);
      sendToClients({
        target: 'WEB',
        action: 'ALARM_ON',
        payload: {
          device_id: deviceId,
          count: active ? Number(active.count) : 1,
          last_time: active ? active.last_time : null,
        },
      });
    });
  });
}

function registerSocketClient(ws, payload) {
  ws.clientType = payload.clientType || null;
  ws.deviceType = payload.deviceType || null;
  ws.deviceId = payload.deviceId || null;

  if (ws.clientType === 'WEB') {
    console.log(`Web client registered${payload.section ? ` for ${payload.section}` : ''}`);
    sendAlarmSnapshot(ws);
    sendAircoControllerStatus(ws);
    return;
  }

  if (ws.deviceType) {
    console.log(
      `Device registered: ${ws.deviceType}` +
      `${ws.deviceId ? ` (${ws.deviceId})` : ''}` +
      `${ws.remoteIp ? ` from ${ws.remoteIp}` : ''}`
    );
    persistRegisteredPeripheral(ws, payload);
    if (ws.deviceType === 'AIRCO_CONTROLLER') {
      broadcastAircoControllerStatus();
    }
    if (ws.deviceType === 'GREENHOUSE_CONTROLLER' && greenhouseRegistrationHandler) {
      greenhouseRegistrationHandler();
    }
    return;
  }

  console.log('Socket client registered without a known type:', payload);
}

function persistRegisteredPeripheral(ws, payload) {
  if (!payload.deviceId) {
    return;
  }

  if (payload.deviceType === 'GREENHOUSE_CONTROLLER') {
    // Greenhouse has its own controller_status table fed by the HTTP heartbeat.
    return;
  }

  esp8266Model.upsertPeripheral(payload, ws.remoteIp, (err) => {
    if (err) {
      console.error('[SOCKET] Failed to persist registered peripheral:', err);
      return;
    }
    sendToWebClients({
      target: 'WEB',
      action: 'REMOTE_DEVICE_STATE',
      payload: {
        deviceId: payload.deviceId,
        device_id: payload.deviceId,
        deviceType: payload.deviceType || null,
        state: payload.state || null,
        online: true,
        mode: payload.mode || 'manual',
        source: 'register',
      },
    });
  });
}


function handlePeripheralStateReport(ws, payload) {
  if (!payload.deviceId && payload.device_id) {
    payload.deviceId = payload.device_id;
  }
  if (!payload.deviceId && ws.deviceId) {
    payload.deviceId = ws.deviceId;
  }
  if (!payload.deviceType && ws.deviceType) {
    payload.deviceType = ws.deviceType;
  }

  if (!payload.deviceId) {
    console.warn('[SOCKET] Ignoring state report without deviceId:', payload);
    return;
  }

  ws.deviceId = payload.deviceId;
  if (payload.deviceType) {
    ws.deviceType = payload.deviceType;
  }

  esp8266Model.upsertPeripheral(payload, ws.remoteIp, (err) => {
    if (err) {
      console.error('[SOCKET] Failed to persist peripheral state report:', err);
      return;
    }

    sendToWebClients({
      target: 'WEB',
      action: 'REMOTE_DEVICE_STATE',
      payload: {
        deviceId: payload.deviceId,
        device_id: payload.deviceId,
        deviceType: payload.deviceType || null,
        state: payload.state || payload.relayState || null,
        relayOn: payload.relayOn ?? null,
        online: true,
        mode: payload.mode || null,
        source: payload.source || 'device',
      },
    });
  });
}


function localBrusselsTimestamp() {
  return new Date().toLocaleString('sv-SE', { timeZone: 'Europe/Brussels' }).replace('T', ' ');
}

function normalizeScheduleTimestamp(value) {
  if (!value) return '';
  if (value instanceof Date) {
    return value.toLocaleString('sv-SE', { timeZone: 'Europe/Brussels' }).replace('T', ' ');
  }
  const raw = String(value).trim().replace('T', ' ');
  const match = raw.match(/^(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})(?::(\d{2}))?/);
  if (!match) return raw;
  return `${match[1]} ${match[2]}:${match[3] || '00'}`;
}

function applyDueSwitchSchedulesFromHeartbeat(ws, deviceId) {
  if (!deviceId || ws.readyState !== ws.OPEN) {
    return;
  }

  remoteDeviceModel.getPendingSwitchSchedulesForDevice(deviceId, (err, rows) => {
    if (err) {
      console.error(`[SWITCH] Heartbeat scheduler failed for ${deviceId}:`, err);
      return;
    }

    const now = localBrusselsTimestamp();
    const pending = rows || [];
    const due = pending.filter((row) => normalizeScheduleTimestamp(row.starting_time) <= now);

    if (pending.length > 0) {
      const next = pending[0];
      console.log(
        `[SWITCH] Heartbeat scheduler ${now} for ${deviceId}: ${pending.length} pending, ${due.length} due. ` +
        `Next #${next.id} ${next.action} at ${normalizeScheduleTimestamp(next.starting_time)} ` +
        `(mode=${String(next.mode || 'manual')}, state=${String(next.state || 'unknown')})`
      );
    }

    due.forEach((schedule) => {
      const scheduledAt = normalizeScheduleTimestamp(schedule.starting_time);
      const desiredState = String(schedule.action || '').toUpperCase() === 'ON' ? 'ON' : 'OFF';
      const currentState = String(schedule.state || 'OFF').toUpperCase() === 'ON' ? 'ON' : 'OFF';
      const mode = String(schedule.mode || 'manual').toLowerCase() === 'auto' ? 'auto' : 'manual';

      if (mode !== 'auto') {
        remoteDeviceModel.markSwitchScheduleExecutedForDevice(schedule.id, schedule.device_id, (markErr) => {
          if (markErr) {
            console.error(`[SWITCH] Failed to skip manual-mode schedule ${schedule.id}:`, markErr);
          } else {
            console.log(`[SWITCH] Schedule ${schedule.id} skipped: ${schedule.device_id} is in Manual mode.`);
            switchScheduleDispatchMemory.delete(String(schedule.id));
          }
        });
        return;
      }

      if (desiredState === currentState) {
        remoteDeviceModel.markSwitchScheduleExecutedForDevice(schedule.id, schedule.device_id, (markErr) => {
          if (markErr) {
            console.error(`[SWITCH] Failed to mark already-satisfied schedule ${schedule.id}:`, markErr);
          } else {
            console.log(`[SWITCH] Schedule ${schedule.id} already satisfied; marked executed.`);
            switchScheduleDispatchMemory.delete(String(schedule.id));
          }
        });
        return;
      }

      const memoryKey = String(schedule.id);
      const lastSentAt = switchScheduleDispatchMemory.get(memoryKey) || 0;
      const nowMs = Date.now();
      if (nowMs - lastSentAt < 25000) {
        console.log(`[SWITCH] Schedule ${schedule.id} already dispatched recently; waiting for ACK.`);
        return;
      }

      const command = {
        target: schedule.device_id,
        action: 'SET',
        payload: {
          state: desiredState,
          deviceId: schedule.device_id,
          device_id: schedule.device_id,
          source: 'schedule',
          scheduleId: schedule.id,
          scheduledAt,
        },
      };

      try {
        console.log(`[SWITCH] Heartbeat scheduler sending schedule ${schedule.id} to ${schedule.device_id}: ${desiredState}`);
        ws.send(JSON.stringify(command));
        switchScheduleDispatchMemory.set(memoryKey, nowMs);
      } catch (sendErr) {
        console.error(`[SWITCH] Failed to send schedule ${schedule.id} to ${schedule.device_id}:`, sendErr);
      }
    });
  });
}

function handlePeripheralHeartbeat(ws, payload) {
  if (!payload.deviceId && ws.deviceId) {
    payload.deviceId = ws.deviceId;
  }
  if (!payload.deviceType && ws.deviceType) {
    payload.deviceType = ws.deviceType;
  }
  if (!payload.deviceId) {
    console.warn('[SOCKET] Ignoring heartbeat without deviceId:', payload);
    return;
  }

  if (payload.deviceType) {
    ws.deviceType = payload.deviceType;
  }
  ws.deviceId = payload.deviceId;

  if (payload.deviceType === 'AIRCO_CONTROLLER') {
    broadcastAircoControllerStatus();
  }

  if (payload.deviceType === 'GREENHOUSE_CONTROLLER') {
    return;
  }

  esp8266Model.upsertPeripheral(payload, ws.remoteIp, (err) => {
    if (err) {
      console.error('[SOCKET] Failed to persist peripheral heartbeat:', err);
      return;
    }
    sendToWebClients({
      target: 'WEB',
      action: 'REMOTE_DEVICE_STATE',
      payload: {
        deviceId: payload.deviceId,
        device_id: payload.deviceId,
        deviceType: payload.deviceType || null,
        state: payload.state || payload.relayState || null,
        relayOn: payload.relayOn ?? null,
        online: true,
        mode: payload.mode || null,
        source: 'heartbeat',
      },
    });

    if (String(payload.deviceType || '').toUpperCase().includes('SWITCH')) {
      applyDueSwitchSchedulesFromHeartbeat(ws, payload.deviceId);
    }
  });
}

function markAircoController(ws) {
  ws.deviceType = 'AIRCO_CONTROLLER';
  ws.deviceId = ws.deviceId || 'legacy-airco-controller';
  console.log(`Airco controller identified${ws.remoteIp ? ` from ${ws.remoteIp}` : ''}`);
  broadcastAircoControllerStatus();
}

function aircoControllerConnected() {
  return clients.some(ws => ws.readyState === ws.OPEN && ws.deviceType === 'AIRCO_CONTROLLER');
}

function aircoControllerStatusPayload() {
  return {
    connected: aircoControllerConnected(),
  };
}

function sendAircoControllerStatus(ws) {
  if (ws.readyState !== ws.OPEN) return;
  ws.send(JSON.stringify({
    target: 'WEB',
    action: 'AIRCO_CONTROLLER_STATUS',
    payload: aircoControllerStatusPayload(),
  }));
}

function broadcastAircoControllerStatus() {
  sendToWebClients({
    target: 'WEB',
    action: 'AIRCO_CONTROLLER_STATUS',
    payload: aircoControllerStatusPayload(),
  });
}

function handleGreenhouseCommand(ws, json) {
  if (ws.deviceType === 'GREENHOUSE_CONTROLLER') {
    if (json.action === 'ACK' || json.action === 'STATUS') {
      sendToWebClients(json);
    }
    return;
  }

  if (json.action === 'SET' || json.action === 'SET_SAMPLING' || json.action === 'REFRESH_CONFIG') {
    const delivered = sendToDeviceType('GREENHOUSE_CONTROLLER', json);
    if (!delivered) {
      console.warn('[GREENHOUSE] No registered controller is connected for command:', json);
    }
    return;
  }

  console.warn('[GREENHOUSE] Unknown command:', json);
}

function sendAlarmSnapshot(ws) {
  alarmModel.activeSnapshot((err, rows) => {
    if (err || ws.readyState !== ws.OPEN) {
      if (err) console.error('[ALARM] Failed to load snapshot:', err);
      return;
    }

    ws.send(JSON.stringify({
      target: 'WEB',
      action: 'ALARM_SNAPSHOT',
      payload: rows.map((row) => ({
        device: row.device,
        count: Number(row.count),
        last_time: row.last_time,
      })),
    }));
  });
}

function handleHeaterCommand(json) {
  if (json.action === 'STATUS' && json.payload) {
    heaterModel.updateStatus(json.payload, (err) => {
      if (err) {
        console.error('[HEATER] Failed to update status:', err);
        return;
      }

      sendToClients({
        target: 'WEB',
        action: 'HEATER_STATUS',
        payload: json.payload,
      });
    });
    return;
  }

  if (json.action === 'SET' && json.payload) {
    heaterModel.updateDesiredConfig(json.payload, (err) => {
      if (err) {
        console.error('[HEATER] Failed to persist desired config:', err);
      }
    });
    commandDispatcher.enqueueCommand(json);
    return;
  }

  console.warn('[HEATER] Unknown command:', json);
}

function normalizeRemoteIp(ip) {
  if (!ip) return null;
  return ip.replace(/^::ffff:/, '');
}

function handleAircoCommand(json) {
  if (json.action === 'OFF') {
    sensorModel.insertAircoStatus({
      setpoint: null,
      working: 0,
      mode: '',
      fan_status: '',
      sleep_status: 0
    }, (err, result) => {
      if (err) console.error('Error logging airco OFF:', err);
      else console.log('Airco turned OFF, ID:', result?.insertId);
    });

    commandDispatcher.enqueueCommand(json);
    return;
  }

  if (json.action !== 'SET' || !json.payload) {
    console.warn('[AIRCO] Unknown command:', json);
    return;
  }

  const patch = json.payload || {};
  const has = (key) => Object.prototype.hasOwnProperty.call(patch, key);

  sensorModel.getLatestStatus((err, current) => {
    if (err || !current) {
      console.error('Could not retrieve current airco status:', err);
      return;
    }

    const desired = {
      state: has('state') ? String(patch.state || 'OFF').toUpperCase() : (Number(current.working) === 1 ? 'ON' : 'OFF'),
      setpoint: has('setpoint') ? Number(patch.setpoint) : Number(current.setpoint),
      mode: has('mode') ? patch.mode : current.mode,
      fan: has('fan') ? patch.fan : current.fan_status,
      sleep: has('sleep') ? Boolean(patch.sleep) : Number(current.sleep_status) === 1,
    };

    const diffs = [];

    if (has('state') && (Number(current.working) === 1 ? 'ON' : 'OFF') !== desired.state) {
      diffs.push({target: 'AIRCO', action: 'SET', payload: {state: desired.state}});
    }

    if (has('setpoint') && Number(current.setpoint) !== desired.setpoint && Number.isFinite(desired.setpoint)) {
      diffs.push({target: 'AIRCO', action: 'SET', payload: {setpoint: desired.setpoint}});
    }

    if (has('mode') && current.mode !== desired.mode) {
      diffs.push({target: 'AIRCO', action: 'SET', payload: {mode: desired.mode}});
    }

    if (has('fan') && current.fan_status !== desired.fan) {
      diffs.push({target: 'AIRCO', action: 'SET', payload: {fan: desired.fan}});
    }

    if (has('sleep') && (Number(current.sleep_status) === 1) !== desired.sleep) {
      diffs.push({target: 'AIRCO', action: 'SET', payload: {sleep: desired.sleep}});
    }

    if (diffs.length === 0) {
      console.log('[AIRCO] No changes to apply.');
      return;
    }

    diffs.forEach(command => commandDispatcher.enqueueCommand(command));

    sensorModel.insertAircoStatus({
      setpoint: Number.isFinite(desired.setpoint) ? desired.setpoint : current.setpoint,
      working: desired.state === 'ON' ? 1 : 0,
      mode: desired.mode || '',
      fan_status: desired.fan || '',
      sleep_status: desired.sleep ? 1 : 0
    }, (updateErr) => {
      if (updateErr) {
        console.error('Error updating airco_status:', updateErr);
        return;
      }
      sendToWebClients({
        target: 'WEB',
        action: 'REMOTE_DEVICE_STATE',
        payload: {
          deviceId: 'airco-controller',
          device_id: 'airco-controller',
          deviceType: 'AIRCO_CONTROLLER',
          state: desired.state,
          setpoint: desired.setpoint,
          source: 'web'
        }
      });
      console.log('Updated airco_status after partial SET command');
    });
  });
}


function sendToClients(jsonCommand) {
  clients = clients.filter(ws => {
    if (ws.readyState === ws.OPEN) {
      ws.send(JSON.stringify(jsonCommand));
      return true;
    }
    return false;
  });
}


function sendToRemoteDevice(deviceId, jsonCommand) {
  const targetId = String(deviceId || '').trim().toLowerCase();
  if (!targetId) return false;
  let delivered = false;
  clients = clients.filter(ws => {
    if (ws.readyState !== ws.OPEN) {
      return false;
    }

    const candidateId = String(ws.deviceId || '').trim().toLowerCase();
    if (candidateId === targetId) {
      try {
        ws.send(JSON.stringify(jsonCommand));
        delivered = true;
      } catch (error) {
        console.error(`[REMOTE] Failed to send command to ${deviceId}:`, error);
      }
    }

    return true;
  });

  if (!delivered) {
    const connectedIds = clients
      .filter(ws => ws.readyState === ws.OPEN && ws.deviceId)
      .map(ws => `${ws.deviceId}${ws.deviceType ? `/${ws.deviceType}` : ''}`);
    console.warn(`[REMOTE] No live socket for ${deviceId}. Connected device sockets: ${connectedIds.join(', ') || 'none'}`);
  }

  return delivered;
}

function sendToDeviceType(deviceType, jsonCommand) {
  let delivered = false;
  clients = clients.filter(ws => {
    if (ws.readyState !== ws.OPEN) {
      return false;
    }

    if (ws.deviceType === deviceType) {
      ws.send(JSON.stringify(jsonCommand));
      delivered = true;
    }

    return true;
  });
  return delivered;
}

function sendToGreenhouseController(jsonCommand) {
  return sendToDeviceType('GREENHOUSE_CONTROLLER', jsonCommand);
}

function setGreenhouseRegistrationHandler(handler) {
  greenhouseRegistrationHandler = handler;
}

function sendToWebClients(jsonCommand) {
  clients = clients.filter(ws => {
    if (ws.readyState !== ws.OPEN) {
      return false;
    }

    if (ws.clientType === 'WEB') {
      ws.send(JSON.stringify(jsonCommand));
    }

    return true;
  });
}

commandDispatcher.setSendFunction(sendToClients);


function broadcastRemoteDeviceState(payload) {
  sendToWebClients({
    target: 'WEB',
    action: 'REMOTE_DEVICE_STATE',
    payload,
  });
}

module.exports = {
  handleConnection,
  sendToClients,
  sendToRemoteDevice,
  sendToGreenhouseController,
  setGreenhouseRegistrationHandler,
  broadcastRemoteDeviceState,
};
