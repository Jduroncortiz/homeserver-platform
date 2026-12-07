#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

COMPOSE_FILE="${COMPOSE_FILE:-docker-compose.yml}"
BACKUP_ROOT="${BACKUP_ROOT:-$ROOT_DIR/data/backups}"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
BACKUP_NAME="${BACKUP_NAME:-homeserver-backup-$TIMESTAMP}"
WORK_DIR="$BACKUP_ROOT/.staging-$BACKUP_NAME"
ARCHIVE="$BACKUP_ROOT/$BACKUP_NAME.tar.gz"
DB_ROOT_PASSWORD="${MARIADB_ROOT_PASSWORD:-root}"
DATABASES="${DATABASES:-home greenhouse logexp}"

compose() {
  docker compose -f "$COMPOSE_FILE" "$@"
}

need_cmd() {
  if ! command -v "$1" >/dev/null 2>&1; then
    echo "Missing required command: $1" >&2
    exit 1
  fi
}

cleanup() {
  rm -rf "$WORK_DIR"
}
trap cleanup EXIT

need_cmd docker
need_cmd tar

mkdir -p "$BACKUP_ROOT"
rm -rf "$WORK_DIR"
mkdir -p "$WORK_DIR/db" "$WORK_DIR/config" "$WORK_DIR/data" "$WORK_DIR/host"

echo "Creating homeserver backup: $ARCHIVE"

if ! compose ps mariadb >/dev/null 2>&1; then
  echo "Docker Compose stack is not reachable. Start it before backing up." >&2
  exit 1
fi

cat > "$WORK_DIR/manifest.txt" <<EOF
backup_name=$BACKUP_NAME
created_at=$(date --iso-8601=seconds)
hostname=$(hostname 2>/dev/null || true)
repo_root=$ROOT_DIR
git_branch=$(git branch --show-current 2>/dev/null || true)
git_commit=$(git rev-parse HEAD 2>/dev/null || true)
databases=$DATABASES
EOF

if [ -f .env ]; then
  cp .env "$WORK_DIR/config/.env"
else
  echo "NOTE: .env not found; skipping .env backup." | tee -a "$WORK_DIR/manifest.txt"
fi

if [ -f data/tado/tokens.json ]; then
  mkdir -p "$WORK_DIR/data/tado"
  cp data/tado/tokens.json "$WORK_DIR/data/tado/tokens.json"
else
  echo "NOTE: data/tado/tokens.json not found; Tado may need re-authentication after restore." | tee -a "$WORK_DIR/manifest.txt"
fi

if [ -f data/tado/tado_config.py ]; then
  mkdir -p "$WORK_DIR/data/tado"
  cp data/tado/tado_config.py "$WORK_DIR/data/tado/tado_config.py"
fi

echo "Dumping MariaDB databases: $DATABASES"
compose exec -T mariadb mariadb-dump \
  -uroot \
  -p"$DB_ROOT_PASSWORD" \
  --single-transaction \
  --routines \
  --events \
  --add-drop-database \
  --databases $DATABASES \
  > "$WORK_DIR/db/homeserver.sql"

if [ "${BACKUP_CUPS:-0}" = "1" ]; then
  if [ -d /etc/cups ]; then
    echo "Backing up /etc/cups because BACKUP_CUPS=1"
    if [ "$(id -u)" -eq 0 ]; then
      tar -czf "$WORK_DIR/host/etc-cups.tar.gz" -C /etc cups
    elif command -v sudo >/dev/null 2>&1; then
      sudo tar -czf "$WORK_DIR/host/etc-cups.tar.gz" -C /etc cups
    else
      echo "WARNING: sudo unavailable; could not back up /etc/cups." | tee -a "$WORK_DIR/manifest.txt"
    fi
  else
    echo "NOTE: /etc/cups not found; skipping CUPS backup." | tee -a "$WORK_DIR/manifest.txt"
  fi
fi

tar -czf "$ARCHIVE" -C "$BACKUP_ROOT" ".staging-$BACKUP_NAME"

echo "Backup created:"
echo "$ARCHIVE"
echo
echo "Keep this archive somewhere outside the Raspberry Pi if you want real disaster recovery."
