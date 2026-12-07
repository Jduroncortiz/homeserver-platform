# Airco controller firmware

Firmware identity: `websocket_firm_1_4_5_airco`.

This ESP32 controls the air conditioner through IR.

## Configuration

Copy:

```bash
cp secrets.example.h secrets.h
```

Then edit:

```cpp
#define AIRCO_WIFI_SSID "..."
#define AIRCO_WIFI_PASSWORD "..."
#define HOME_SERVER_HOST "server.home"
#define HOME_SERVER_WS_PORT 8081
```

`secrets.h` is ignored by Git.

## Protocol

The firmware now sends structured registration and heartbeat messages:

- `target=SOCKET`, `action=REGISTER`
- `target=SOCKET`, `action=HEARTBEAT`

It still accepts the existing homeserver `AIRCO` commands:

- `SET`
- `UPDATE`
- `RESET`

Room DHT readings are no longer part of this firmware. They are owned by the IR
LED strip controller firmware so the airco controller only handles airco IR
commands.

## Notes

The `mode` field used by the current homeserver is treated as controller mode
(`manual` / `auto`). It is persisted and acknowledged, but it does not send the
IR `MODE` command yet. Real AC operating mode should be modelled separately if
needed later.
