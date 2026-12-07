# IR LED strip controller firmware

Firmware identity: `websocket_firm_1_0_0_ir_led_strip`.

This ESP32 is intended to control an IR LED strip and report the room DHT22
temperature/humidity to the Raspberry Pi WebSocket server.

The actual LED strip IR codes are intentionally not included yet. Record them
later into `ir_led_strip_codes.h`; the firmware structure is already prepared
for that.

## Configuration

Copy:

```bash
cp secrets.example.h secrets.h
```

Then edit:

```cpp
#define LED_STRIP_WIFI_SSID "..."
#define LED_STRIP_WIFI_PASSWORD "..."
#define HOME_SERVER_HOST "server.home"
#define HOME_SERVER_WS_PORT 8081
#define LED_STRIP_IR_SEND_PIN 5
#define LED_STRIP_DHT_PIN 13
```

`secrets.h` is ignored by Git.

## DHT room readings

This firmware now owns the room DHT22 previously handled by the airco firmware.
It sends readings in the existing compatible format:

```json
{
  "target": "SOCKET",
  "location": "room",
  "temp": 24.1,
  "hum": 55.3,
  "deviceId": "ir-led-strip-controller"
}
```

## IR codes

When you record the LED strip remote, create `ir_led_strip_codes.h` with arrays
like:

```cpp
#pragma once

const uint16_t rawData_power[] = { /* recorded raw timings */ };
const uint16_t rawData_brightnessUp[] = { /* recorded raw timings */ };
const uint16_t rawData_brightnessDown[] = { /* recorded raw timings */ };
```

Then extend `sendConfiguredIrCode()` in the `.ino` if you add more command
names.

