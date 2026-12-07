#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

if [ $# -ne 1 ]; then
  echo "Usage: $0 /path/to/homeserver-backup-YYYYmmdd-HHMMSS.tar.gz" >&2
  exit 1
fi

ARCHIVE="$1"
COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml}"
DB_ROOT_PASSWORD="${MARIADB_ROOT_PASSWORD:-root}"
TMP_DIR="$(mktemp -d)"

compose() {
  docker compose -f "$COMPOSE_FILE" "$@"
}

cleanup() {
  rm -rf "$TMP_DIR"
}
trap cleanup EXIT

if [ ! -f "$ARCHIVE" ]; then
  echo "Backup archive not found: $ARCHIVE" >&2
  exit 1
fi

echo "This will restore homeserver data from:"
echo "  $ARCHIVE"
echo
echo "It may overwrite MariaDB data and local configuration."

if [ "${CONFIRM_RESTORE:-}" != "RESTORE" ]; then
  if [ -t 0 ]; then
    printf "Type RESTORE to continue: "
    read -r answer
    if [ "$answer" != "RESTORE" ]; then
      echo "Restore cancelled."
      exit 1
    fi
  else
    echo "Non-interactive restore requires CONFIRM_RESTORE=RESTORE." >&2
    exit 1
  fi
fi

tar -xzf "$ARCHIVE" -C "$TMP_DIR"
STAGING_DIR="$(find "$TMP_DIR" -maxdepth 1 -type d -name '.staging-*' | head -n 1)"

if [ -z "$STAGING_DIR" ]; then
  echo "Invalid backup archive: staging directory not found." >&2
  exit 1
fi

if [ -f "$STAGING_DIR/manifest.txt" ]; then
  echo "--- Backup manifest ---"
  cat "$STAGING_DIR/manifest.txt"
  echo "-----------------------"
fi

mkdir -p data/tado data/print-jobs data/backups

if [ -f "$STAGING_DIR/config/.env" ]; then
  if [ -f .env ] && [ "${RESTORE_ENV:-0}" != "1" ]; then
    echo "Existing .env preserved. Set RESTORE_ENV=1 to overwrite it from the backup."
  else
    if [ -f .env ]; then
      cp .env ".env.pre-restore-$(date +%Y%m%d-%H%M%S)"
    fi
    cp "$STAGING_DIR/config/.env" .env
    echo "Restored .env"
  fi
fi

if [ -d "$STAGING_DIR/data/tado" ]; then
  cp -a "$STAGING_DIR/data/tado/." data/tado/
  echo "Restored Tado data"
fi

if [ -f "$STAGING_DIR/db/homeserver.sql" ]; then
  echo "Starting MariaDB if needed..."
  compose up -d mariadb

  echo "Waiting for MariaDB health..."
  for _ in $(seq 1 60); do
    if compose exec -T mariadb mariadb -uroot -p"$DB_ROOT_PASSWORD" -e "SELECT 1" >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done

  echo "Restoring MariaDB dump..."
  compose exec -T mariadb mariadb -uroot -p"$DB_ROOT_PASSWORD" < "$STAGING_DIR/db/homeserver.sql"
  echo "Database restore complete"
fi

if [ -f "$STAGING_DIR/host/etc-cups.tar.gz" ]; then
  if [ "${RESTORE_CUPS:-0}" = "1" ]; then
    echo "Restoring CUPS configuration because RESTORE_CUPS=1"
    if [ "$(id -u)" -eq 0 ]; then
      tar -xzf "$STAGING_DIR/host/etc-cups.tar.gz" -C /etc
      systemctl restart cups || true
    elif command -v sudo >/dev/null 2>&1; then
      sudo tar -xzf "$STAGING_DIR/host/etc-cups.tar.gz" -C /etc
      sudo systemctl restart cups || true
    else
      echo "WARNING: sudo unavailable; could not restore CUPS configuration."
    fi
  else
    echo "CUPS backup exists, but was not restored. Set RESTORE_CUPS=1 if you really want to restore /etc/cups."
  fi
fi

echo
echo "Restore finished."
echo "Recommended next step:"
echo "  docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build"
echo "  ./scripts/health-check.sh"
