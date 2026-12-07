## Run with Docker Compose

This repo uses five services in `docker-compose.yml`:

- `web`: PHP + Apache serving `./html` on host port `8080`
- `server`: Node.js WebSocket/scheduler service from `./server` on host port `8081`
- `mariadb`: MariaDB with first-run init SQL from `docker/mariadb/initdb/`
- `db-migrate`: one-shot migration job that always applies idempotent DB/user grants from `docker/mariadb/migrations/`
- `wol`: host-network Wake-on-LAN helper on Linux hosts

For disaster recovery, fresh Raspberry Pi bootstrap, and backup/restore, see
`RECOVERY.md`.

### Start

```bash
docker compose up --build
```

### Windows local testing when port 8080 is already occupied

Some Windows software may already use host port `8080`. The web service keeps
`8080` as its default, but the host-side port is configurable:

```powershell
$env:WEB_PORT=8088
docker compose up --build
```

Then open:

```text
http://localhost:8088
```

If you prefer not to set the variable every PowerShell session, create a local
`.env` file from `.env.example` and set:

```text
WEB_PORT=8088
```

This repo's tracked `.env.example` keeps `WEB_PORT=8080`, so Raspberry Pi
deployments preserve the original port by default. A developer-local `.env` can
override only the local machine that owns that file.

For work on `codex/homeserver-recovery-bootstrap`, do not use the `8088`
example against the default Compose project. Use the isolated recovery stack
below so it cannot collide with another HomeServer stack on the same machine.

For the Raspberry Pi deployment, you can simply omit `WEB_PORT` and the stack
will keep using the default:

```text
http://<raspberry-pi-ip>:8080
```

When testing a second stack on the same Docker host, also override the Compose
project, explicit container prefix, and exposed host ports:

```bash
docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap up -d --build
```

On Windows, run the same isolated branch stack with:

```powershell
.\start-recovery-test.ps1
```

Then open `http://localhost:18180/`.

### Endpoints

- Web UI: `http://localhost:8080` by default, or `http://localhost:${WEB_PORT}` when overridden
- First-run setup wizard: `http://localhost:8080/setup/` by default
- WebSocket server: `ws://localhost:8081` by default, or `ws://localhost:${WS_HOST_PORT}` when overridden
- WOL helper: `http://localhost:8090` by default, or `http://localhost:${WOL_SERVICE_PORT}` when overridden

### Database bootstrap and upgrades

On first start, MariaDB executes `docker/mariadb/initdb/01-init.sql` to create:

- Databases: `home`, `greenhouse`, `logexp`
- Users: `esp32airco`, `espuser`, `loggerexp`

On every `docker compose up`, the `db-migrate` service runs
`docker/mariadb/migrations/01-bootstrap.sql` against the live MariaDB instance.
Because this migration SQL is idempotent (`IF NOT EXISTS` + `GRANT`), existing named
volumes are upgraded safely and older deployments receive the required DB/users
without resetting `/var/lib/mysql`.

The PHP DB connection files now read credentials from container environment variables,
with the original localhost values kept as local defaults.

### UI-managed recovery configuration

Rooms, room device assignments, and Wake-on-LAN devices are stored in MariaDB and managed from the UI.
Open `/setup/` on a fresh deployment to set the site name, WiFi metadata, room
names, default WOL network settings, and the first admin profile. After that,
`/system/` can add, edit, delete, assign, and wake devices without editing `.env`.
Configuration mutations require an admin login; additional admin profiles are
managed from `/system/`.

The System page also exposes:

- `/php/system/firmware-config.php`: read-only JSON for the future firmware configuration tool.
- `/firmware/`: firmware workspace for selecting one of the tracked firmware families, installing Arduino CLI plus ESP32/ESP8266 cores, generating runtime `secrets.h`, compiling, and uploading to a selected USB serial port when USB access is available.
- config JSON import: restores UI-managed settings, rooms, WOL devices, printer settings, and greenhouse configuration tables from a HomeServer config backup.

The firmware workspace stores downloaded toolchain files in `data/arduino/` and
generated build workspaces in `data/firmware-build/`. These directories are
ignored by Git and can be recreated from the UI.
By default the installer pins `ARDUINO_ESP32_CORE=esp32:esp32@2.0.17` and
`ARDUINO_ESP8266_CORE=esp8266:esp8266@3.1.2` so recovery installs stay
reasonably small and reproducible. Override those environment variables only
when a firmware family needs a newer board package.

### Printer architecture

The printer is now treated as a USB printer attached to the same Raspberry Pi that
runs this stack:

- Raspberry Pi OS owns the USB printer through host CUPS.
- The `web` container contains only the CUPS client tools and submits jobs to that
  host CUPS service.
- Uploaded PDFs are stored temporarily in `data/print-jobs/`, not inside the
  read-only web root.
- The web container prepares that mounted job directory for Apache/PHP at startup.
- The printer queue and defaults are configured in the web UI at `/printer/`.

For Raspberry Pi deployment, start Compose with the Pi override so the `web`
container can use the host CUPS socket:

```bash
docker compose -f docker-compose.yml -f docker-compose.rpi.yml up --build
```
