# ESP32 greenhouse controller

This sketch is the firmware counterpart for the `/gh` Greenhouse section.

Current firmware version: `greenhouse-1.2.3`.

## Pin map

| Function                          | ESP32 pin     |
| ---                               | ---           |
| LED auxiliary power rail / relay  | GPIO12 / D12  |
| Crop 1 LED PWM                    | GPIO26 / D26  |
| Crop 2 LED PWM                    | GPIO25 / D25  |
| DHT22 sensor set 1                | GPIO4 / D4    |
| DHT22 sensor set 2                | GPIO5 / D5    |
| Capacitive soil sensor set 1      | GPIO34 / D34  |
| Capacitive soil sensor set 2      | GPIO35 / D35  |

## Behavior

- The Raspberry Pi hosts the WebSocket server on port `8081`.
- The ESP32 connects outward to that server and registers itself as the **Greenhouse controller**. The web UI never needs to know the ESP32 IP address.
- The Raspberry Pi routes Greenhouse commands by device identity:
  - `{"target":"GREENHOUSE","action":"SET","payload":{"state":"on","pwm":255,"led":1}}`
  - `{"target":"GREENHOUSE","action":"SET","payload":{"state":"off","pwm":0,"led":2}}`
- Sampling updates use `{"target":"GREENHOUSE","action":"SET_SAMPLING","payload":{"sampling":30}}` where the value is in **seconds**.
- D12 is automatic:
  - it turns on one second before either LED starts ramping up
  - LEDs fade smoothly toward their target PWM instead of switching abruptly
  - it turns off automatically only after both LEDs have faded fully to `0`
- DHT22 values and the two raw capacitive soil-moisture readings are uploaded as JSON to `/gh/php/ingest-reading.php`, and the controller also sends a periodic heartbeat so the dashboard can tell whether it is connected even before a fresh sensor sample arrives.
- When an LED is in **Schedule** mode, the Raspberry Pi evaluates the stored schedule in `Europe/Brussels` time and sends `SET` commands when a transition is due.
- The controller does not execute schedules locally; it only applies manual or server-scheduled commands and keeps the LED fade behavior local.
- When a mode is changed from the website, the controller is asked to refresh its mode configuration so it can still reject manual LED commands while that channel is in Schedule mode.
- Scheduled light-on periods currently use full brightness (`255`), because the existing schedule UI stores only on/off times, not per-period brightness.
- v1.2.3 adds network hardening: Wi-Fi sleep is disabled, HTTP requests have a timeout, stale Wi-Fi/WebSocket sessions are refreshed, repeated communication failures trigger an ESP32 restart, and heartbeat payloads include diagnostics such as RSSI, free heap, uptime, failure counters, reset reason, and local IP.

## Arduino libraries

Install these libraries from the Arduino Library Manager:

- `ArduinoJson`
- `ArduinoWebsockets`
- `DHT sensor library` by Adafruit
- `Adafruit Unified Sensor`

## Before flashing

Copy the example secrets file first:

```bash
cp secrets.example.h secrets.h
```

Then edit `secrets.h`:

```cpp
#define GREENHOUSE_WIFI_SSID "CHANGE_ME"
#define GREENHOUSE_WIFI_PASSWORD "CHANGE_ME"
#define HOME_SERVER_HOST "192.0.2.10"
#define HOME_SERVER_HTTP_PORT 8080
#define HOME_SERVER_WS_PORT 8081
#define GREENHOUSE_INGEST_TOKEN ""
```

Also check:

- `LED_POWER_ACTIVE_HIGH`
  - keep `true` if your relay/power rail turns on with `HIGH`
  - set `false` if your module is active-low
- the Raspberry Pi LAN IP in `HOME_SERVER_HOST`
- `secrets.h` is ignored by Git so local Wi-Fi credentials are not committed
- each DHT22 data pin should have the usual pull-up resistor required by your wiring/module
- GPIO12 is an ESP32 boot-strapping pin; because this design uses D12, make sure the attached relay/power circuit does not force it into the wrong level during boot

## Optional ingest protection

If you set the environment variable `GH_INGEST_TOKEN` for the web container, put the same value in `GREENHOUSE_INGEST_TOKEN` in `secrets.h`. When unset, the endpoint remains open on the local LAN like the rest of the current project endpoints.
