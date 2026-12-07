# Switch firmware

Firmware identity: `websocket_firm_2_0_switch_schedule_ack`.

This ESP8266 controls one relay and registers itself automatically with the
homeserver.

## Configuration

Copy:

```bash
cp secrets.example.h secrets.h
```

Then edit:

```cpp
#define SWITCH_WIFI_SSID "..."
#define SWITCH_WIFI_PASSWORD "..."
#define HOME_SERVER_HOST "server.home"
#define HOME_SERVER_WS_PORT 8081
```

`secrets.h` is ignored by Git.

## Device identity

The device ID is generated from the ESP8266 chip ID and stored in EEPROM. This is
more stable than a random ID and avoids duplicate IDs after repeated reflashing.

## Protocol

The firmware now sends structured registration and heartbeat messages:

- `target=SOCKET`, `action=REGISTER`
- `target=SOCKET`, `action=HEARTBEAT`

It also keeps the legacy `ESP8266` `CHECK_ID` flow so the current homeserver can
auto-register the device without breaking older behavior.

## Sonoff Basic pinout

- Relay: GPIO12
- Onboard LED: GPIO13, active LOW
- Button: GPIO0, active LOW with internal pull-up

The firmware keeps the onboard LED steady ON when the relay is ON and steady OFF when the relay is OFF. It temporarily overrides that steady state for connection diagnostics:

- Wi-Fi connected: LED ON for 2 seconds.
- WebSocket connected/reconnected: two fast blinks.
- WebSocket still connected: two fast blinks every minute.
- WebSocket disconnected: no periodic blink, so the device does not look healthy when it is offline.


## Manual button control

GPIO0 is handled as the local Sonoff Basic button. It uses the internal pull-up
and is active LOW.

- Short press: toggles the relay when the button is released and sends the new
  state to the homeserver using `target=SOCKET`, `action=CHECK`, with
  `source=button` in the payload.
- Long press for 5 seconds or more: reboots the device. The relay is not toggled
  by that long press.

If the WebSocket is temporarily offline after a short press, the firmware keeps
a pending state sync and sends it as soon as the connection is available again.
Do not hold the GPIO0 button while powering the Sonoff, because GPIO0 LOW during
boot enters ESP8266 flashing mode.


## Scheduled switch control

This firmware is the required build for server-side switch schedules. Scheduled
commands include a `scheduleId`; the firmware echoes that value in its ACK so the
server can mark the schedule as executed only after the relay has actually
received and applied the command.

Use this version, or newer, for reliable Auto mode schedules.
