# HomeServer Platform — Self-Hosted Home Automation, SCADA & IoT Suite

[![CI](https://github.com/Jduroncortiz/homeserver-platform/actions/workflows/ci.yml/badge.svg)](https://github.com/Jduroncortiz/homeserver-platform/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![Docker Compose](https://img.shields.io/badge/Deployment-Docker%20Compose-2496ED.svg)](docker-compose.yml)
[![Database: MariaDB 11](https://img.shields.io/badge/Database-MariaDB%2011%20(32%20Migrations)-003545.svg)](docker/mariadb/migrations/)
[![Embedded: ESP32 & ESP8266](https://img.shields.io/badge/Firmware-ESP32%20%2F%20ESP8266%20WebSockets-E7352C.svg)](firmware/)

**HomeServer** is a local-first, cloud-independent home automation, room-level SCADA, and greenhouse telemetry/control platform built to run on a **Raspberry Pi** (or any Linux Docker host).

It unifies **5 containerized services**, **32 idempotent SQL migrations**, an **in-browser Arduino CLI firmware builder**, and **4 production ESP32/ESP8266 WebSocket peripheral firmwares**—operating entirely on your local LAN without external cloud dependencies (with optional OAuth2 Device Flow climate sync via [`simpleLibTado`](https://github.com/Jduroncortiz/simpleLibTado) and offline Android voice control via `HomeVoice`).

---

## System Architecture

```mermaid
flowchart TB
    subgraph Clients["Supervision & Voice Interfaces"]
        UI["SCADA Web UI & Mobile PWA (:8080)<br/>Room Controls · Greenhouse Charts · Setup Wizard"]
        Voice["HomeVoice Android Companion<br/>Offline Vosk Wake-Word -> /api/v1/voice/intent"]
    end

    subgraph DockerHost["Raspberry Pi / Linux Host (Docker Compose)"]
        Web["web (PHP 8 + Apache + Python3 + Arduino CLI)<br/>REST APIs · Firmware Builder · CUPS Print Client"]
        WS["server (Node.js 20 WebSocket & Scheduler :8081)<br/>Device Registry · Cron Schedules · Alarm Engine"]
        DB[("mariadb:11 + db-migrate<br/>32 Idempotent Migrations<br/>home · greenhouse · logexp")]
        WOL["wol (Node.js Host-Network :8090)<br/>Magic Packet Wake-on-LAN Daemon"]
    end

    subgraph Peripherals["ESP32 / ESP8266 Outbound WebSocket Nodes"]
        N1["ESP8266 Airco IR Transceiver<br/>38 kHz Raw NEC HVAC Control"]
        N2["ESP32 Greenhouse Controller<br/>PWM Grow Lights · Climate & Soil Alarms"]
        N3["ESP32 IR LED Strip + DHT22<br/>Room Ambient Telemetry & Lighting"]
        N4["ESP8266 Smart Relay Switch<br/>Sonoff Basic · Autonomous Schedule & ACK"]
    end

    UI <-->|"HTTP / JSON"| Web
    UI <-->|"Live WebSocket"| WS
    Voice -->|"Bearer REST"| Web
    Web <--> DB
    WS <--> DB
    Web -->|"HTTP :8090"| WOL
    N1 & N2 & N3 & N4 <-->|"WS :8081 (REGISTER / HEARTBEAT / SET / ACK)"| WS
```

---

## Key Capabilities

- **Live Apartment SCADA & Hierarchical Room Views (`html/`, `html/room/`, `html/ap/`)**:
  - Real-time device status cards, mutual-exclusion heating/cooling interlocks, activity audit timelines (`html/activity/`), and ambient night-mode display scheduling (`/homestatus-config.json`).
- **Automated Greenhouse Telemetry & Lighting (`html/gh/`, `server/models/greenhouseModel.js`)**:
  - Multi-channel PWM lighting schedules, temperature/humidity time-series charts (Chart.js), threshold alarm evaluation, and Telegram/SMTP notifications (`server/services/notificationService.js`).
- **Structured Bidirectional WebSocket Protocol ([`firmware/PROTOCOL.md`](firmware/PROTOCOL.md))**:
  - Peripherals dial outward to `:8081` (zero static IP bookkeeping required on the server), emitting `REGISTER`, 15-second `HEARTBEAT` frames (RSSI, uptime, free heap, reset reason), and `ACK` confirmations on `SET` commands.
- **Browser-Managed Firmware Workspace (`html/firmware/`)**:
  - Integrates reproducible `arduino-cli` cores (`esp32@2.0.17`, `esp8266@3.1.2`) to generate untracked `secrets.h` headers, compile `.bin` images, and flash USB-attached ESP boards directly from the UI.
- **Turnkey Disaster Recovery & Raspberry Pi Bootstrap ([`RECOVERY.md`](RECOVERY.md))**:
  - Includes [`scripts/bootstrap-rpi.sh`](scripts/bootstrap-rpi.sh), [`scripts/backup.sh`](scripts/backup.sh), [`scripts/restore.sh`](scripts/restore.sh), [`scripts/health-check.sh`](scripts/health-check.sh), and [`scripts/recovery-validate.sh`](scripts/recovery-validate.sh) to validate migrations, Compose topology, and full state snapshots.

---

## Peripheral Firmware Matrix (`firmware/`)

| Firmware Target | MCU | Sensors & Actuators | Config Template |
| :--- | :--- | :--- | :--- |
| [`websocket_firm_1_4_6_airco`](firmware/websocket_firm_1_4_6_airco/) | ESP8266 (`ESP-12F`) | 38 kHz NPN IR transmitter (`GPIO4`) & receiver (`GPIO14`), EEPROM state | [`secrets.example.h`](firmware/websocket_firm_1_4_6_airco/secrets.example.h) |
| [`websocket_firm_1_2_3_greenhouse`](firmware/websocket_firm_1_2_3_greenhouse/) | ESP32 | PWM LED channels, environmental sensors, HTTP + WebSocket telemetry | [`secrets.example.h`](firmware/websocket_firm_1_2_3_greenhouse/secrets.example.h) |
| [`websocket_firm_1_0_0_ir_led_strip`](firmware/websocket_firm_1_0_0_ir_led_strip/) | ESP32 | IR LED strip transmitter (`GPIO5`) + `DHT22` room climate sensor (`GPIO13`) | [`secrets.example.h`](firmware/websocket_firm_1_0_0_ir_led_strip/secrets.example.h) |
| [`websocket_firm_2_0_switch`](firmware/websocket_firm_2_0_switch/) | ESP8266 (Sonoff Basic) | Relay (`GPIO12`), debounced button (`GPIO0`), persistent schedules & watchdog | [`secrets.example.h`](firmware/websocket_firm_2_0_switch/secrets.example.h) |

---

## Quick Start

```bash
# 1. Clone and configure local environment variables
git clone https://github.com/Jduroncortiz/homeserver-platform.git
cd homeserver-platform
cp .env.example .env
# Edit .env to set strong MARIADB_ROOT_PASSWORD, AP_DB_PASSWORD, and GH_DB_PASSWORD

# 2. Validate repository bootstrap & Compose contracts
bash scripts/recovery-validate.sh

# 3. Launch all services
docker compose up -d --build
```

- **First-Run Setup Wizard:** `http://localhost:8080/setup/`
- **Main SCADA & Room Dashboard:** `http://localhost:8080/`
- **Greenhouse Dashboard:** `http://localhost:8080/gh/`
- **System, Devices & Firmware Workspace:** `http://localhost:8080/system/` · `http://localhost:8080/devices/` · `http://localhost:8080/firmware/`

For Raspberry Pi host-CUPS integration and full backup/restore procedures, see [`DOCKER_RUN.md`](DOCKER_RUN.md) and [`RECOVERY.md`](RECOVERY.md).

---

## Repository Structure

```text
homeserver-platform/
├── docker/
│   ├── web/                  # PHP/Apache + Python + Arduino CLI image
│   ├── mariadb/
│   │   ├── initdb/           # First-boot schema & database user bootstrap
│   │   └── migrations/       # 32 sequential idempotent SQL migrations (01..32)
│   └── all-in-one/           # Optional single-container supervisord build
├── firmware/                 # 4 ESP32/ESP8266 WebSocket firmware families + PROTOCOL.md
├── html/                     # SCADA, Room, Greenhouse, Printer, Setup & System web apps
├── scripts/                  # RPi bootstrap, backup/restore, health-check & validation scripts
├── server/                   # Node.js WebSocket hub, scheduler, models & notification services
├── tado/                     # Tado Cloud OAuth2 Device Flow helper scripts
├── wol-server/               # Host-network Wake-on-LAN microservice
├── .env.example              # Sanitized environment configuration template
└── docker-compose.yml        # Multi-service production orchestration
```

---

## License

Released under the [MIT License](LICENSE).
