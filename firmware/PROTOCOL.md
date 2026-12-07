# HomeServer peripheral WebSocket protocol

The Raspberry Pi runs the WebSocket server on port `8081`. Peripherals connect
outward to the Raspberry Pi; the web UI does not need to know the peripheral IP.

Legacy messages are still accepted, but new firmware should use the structured
messages below.

## Register a device

Send this immediately after opening the WebSocket:

```json
{
  "target": "SOCKET",
  "action": "REGISTER",
  "payload": {
    "deviceType": "GREENHOUSE_CONTROLLER",
    "deviceId": "greenhouse-controller",
    "deviceName": "Greenhouse controller",
    "firmwareVersion": "websocket_firm_1_2_3_greenhouse",
    "state": "ONLINE",
    "localIp": "192.0.2.102",
    "wifiRssiDbm": -55,
    "uptimeSeconds": 123,
    "freeHeapBytes": 180000,
    "resetReason": "poweron"
  }
}
```

Known `deviceType` values:

- `AIRCO_CONTROLLER`
- `GREENHOUSE_CONTROLLER`
- `IR_LED_STRIP_CONTROLLER`
- `SWITCH`
- `HEATER_CONTROLLER`
- `DISPLAY`

## Heartbeat

Send periodically, normally every 15 seconds:

```json
{
  "target": "SOCKET",
  "action": "HEARTBEAT",
  "payload": {
    "deviceType": "SWITCH",
    "deviceId": "0012ABCD",
    "firmwareVersion": "websocket_firm_1_9_switch",
    "state": "ON",
    "localIp": "192.0.2.120",
    "wifiRssiDbm": -61,
    "uptimeSeconds": 4567,
    "freeHeapBytes": 42000,
    "resetReason": "External System"
  }
}
```

The server stores this in `home.remote_devices` for normal peripherals. The
greenhouse controller also reports detailed status through its HTTP heartbeat
endpoint.

## Commands

Commands are sent from the server to the target-specific channel.

Airco:

```json
{
  "target": "AIRCO",
  "action": "SET",
  "payload": {
    "state": "ON",
    "setpoint": 22,
    "fan": "low",
    "sleep": false
  }
}
```

Greenhouse:

```json
{
  "target": "GREENHOUSE",
  "action": "SET",
  "payload": {
    "led": 1,
    "state": "on",
    "pwm": 255,
    "source": "schedule"
  }
}
```

Switch:

```json
{
  "target": "0012ABCD",
  "action": "SET",
  "payload": {
    "state": "ON"
  }
}
```

IR LED strip:

```json
{
  "target": "LED_STRIP",
  "action": "SET",
  "payload": {
    "command": "POWER",
    "state": "ON"
  }
}
```

The IR LED strip controller also owns the room DHT22 and sends readings in the
legacy-compatible room format:

```json
{
  "target": "SOCKET",
  "location": "room",
  "temp": 24.1,
  "hum": 55.3,
  "deviceId": "ir-led-strip-controller"
}
```

## ACK

Firmware should acknowledge accepted commands:

```json
{
  "target": "GREENHOUSE",
  "action": "ACK",
  "payload": {
    "command": "SET",
    "accepted": true
  }
}
```

ACK messages are diagnostic; the current system still keeps backward
compatibility with firmwares that do not send them.
