# Homeserver recovery and Raspberry Pi bootstrap

This repository is Docker Compose based, but a real recovery requires more than
Git. The application code is in Git; the live state is split between Docker
volumes, local data files, host CUPS, and physical devices.

## What the recovery scripts cover

`scripts/backup.sh` creates a local archive containing:

- MariaDB dump for `home`, `greenhouse`, and `logexp`
- `.env`, if present
- Tado token/config files from `data/tado/`, if present
- optional host CUPS config when `BACKUP_CUPS=1`
- a manifest with timestamp and Git commit

`scripts/restore.sh` restores:

- MariaDB dump
- Tado token/config files
- `.env` only if it is missing, or if `RESTORE_ENV=1` is set
- optional CUPS config only when `RESTORE_CUPS=1`

`scripts/bootstrap-rpi.sh` prepares a fresh Raspberry Pi checkout:

- checks Docker Compose and curl
- optionally installs Docker/CUPS packages
- creates required `data/` directories
- creates `.env` from `.env.example` if missing
- checks host CUPS socket and printer queues

`scripts/health-check.sh` checks the deployed system:

- `.env`
- required data directories
- Docker Compose status
- MariaDB
- web UI
- dashboard data endpoint
- WebSocket TCP port
- host CUPS socket
- Tado token file
- database-backed Wake-on-LAN device configuration endpoint
- optional WOL environment fallbacks

`scripts/recovery-validate.sh` checks the repository bootstrap contract:

- required Compose, Docker, recovery, and data placeholder files
- contiguous numbered SQL migrations
- `.env.example` keys needed for production and isolated recovery tests
- base and Raspberry Pi Compose configuration validity
- stale references in legacy all-in-one Docker assets

## What is still outside Git/Docker

You still need to manage these explicitly:

- Raspberry Pi OS itself
- Docker and Compose installation
- USB printer physically connected to the Pi
- host CUPS printer queue, driver, and defaults
- network/DNS/static IP setup
- WOL-capable target devices and correct subnet broadcast
- ESP32 firmware already flashed and configured for the network
- external HomeStatus display service on the other Raspberry Pi

## Create a backup on the working Raspberry Pi

From the repository root:

```bash
./scripts/backup.sh
```

The archive is written to:

```text
data/backups/homeserver-backup-YYYYmmdd-HHMMSS.tar.gz
```

Copy that archive somewhere outside the Raspberry Pi.

If you also want to include host CUPS configuration:

```bash
BACKUP_CUPS=1 ./scripts/backup.sh
```

This may ask for `sudo` because `/etc/cups` is owned by the host OS.

## Bootstrap a fresh Raspberry Pi

Clone the repository, then:

```bash
cd homeserver
INSTALL_PACKAGES=1 ./scripts/bootstrap-rpi.sh
```

Then edit:

```bash
nano .env
```

At minimum, verify service ports and non-UI secrets/integrations:

- `WEB_PORT`
- `TADO_*`
- `HOME_NETWORK_CIDR`

Wake-on-LAN devices, MAC addresses, default broadcast, WiFi metadata, rooms, and
room device assignments are stored in MariaDB and can be edited from the UI after the stack starts. The
`WOL_*` values in `.env` are only bootstrap fallbacks for the seeded NAS and
Ubuntu server rows.

Configure the USB printer in host CUPS before expecting printing to work.

## Restore a backup

Copy a backup archive into the new Pi, then:

```bash
CONFIRM_RESTORE=RESTORE ./scripts/restore.sh /path/to/homeserver-backup.tar.gz
```

By default, an existing `.env` is preserved. To overwrite `.env` from the backup:

```bash
CONFIRM_RESTORE=RESTORE RESTORE_ENV=1 ./scripts/restore.sh /path/to/homeserver-backup.tar.gz
```

To restore CUPS configuration from a backup that contains it:

```bash
CONFIRM_RESTORE=RESTORE RESTORE_CUPS=1 ./scripts/restore.sh /path/to/homeserver-backup.tar.gz
```

Only restore CUPS config onto a comparable Raspberry Pi OS installation.

## Start after bootstrap or restore

On the Raspberry Pi:

```bash
docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build
```

Then run:

```bash
./scripts/health-check.sh
```

On a fresh device, open the first-run wizard before handing the system over:

```text
http://<raspberry-pi-ip>:8080/setup/
```

The wizard stores the site name, WiFi metadata, rooms, and default WOL network
settings in MariaDB. Ongoing WOL device, room, and room assignment changes are
available at `/system/`.

The wizard also creates the first admin profile. After an admin profile exists,
configuration changes such as editing rooms, WOL devices, printer settings,
greenhouse options, schedules, notification settings, data clearing, and backup
import/export require an admin login. Additional admin profiles are managed from
`/system/`.

The System page can also import a configuration JSON backup created by the
backup panel. This restores DB-backed settings such as room names, room device
assignments, WOL devices, printer settings, greenhouse crop names, controller
settings, schedules, alarm thresholds, and admin profiles without editing files.

## Validate this branch before relying on it

From any checkout:

```bash
bash ./scripts/recovery-validate.sh
```

For an isolated same-machine smoke test without disturbing an existing stack,
use a separate Compose project, container prefix, and host ports:

```bash
docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap up -d --build
```

On Windows, prefer `.\start-recovery-test.ps1` or `start-recovery-test.bat`.
Those helpers intentionally set the recovery project and ports so the default
HomeServer stack is not touched.

Then check:

```bash
WEB_PORT=18180 WS_PORT=18181 USE_RPI_OVERRIDE=0 ./scripts/health-check.sh
```

Stop the isolated test stack when finished:

```bash
docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap down
```

Do not use `down -v` against production unless you intentionally want to delete
the named MariaDB volume. For merge/deployment rehearsals, export a backup first
from `/system/` and keep the existing production volume mounted unchanged.

## Normal update flow on the Raspberry Pi

For ordinary code updates:

```bash
git pull
docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build
./scripts/health-check.sh
```

If only PHP/HTML/CSS/JS files changed, a rebuild is often not strictly needed
because `./html` is bind-mounted. Running `up -d --build` is still the safer
habit when dependencies, Dockerfiles, Python helpers, or Node code may have
changed.
