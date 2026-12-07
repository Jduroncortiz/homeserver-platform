#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

COMPOSE_FILES=(-f docker-compose.yml)
if [ -f docker-compose.rpi.yml ] && [ "${USE_RPI_OVERRIDE:-1}" = "1" ]; then
  COMPOSE_FILES+=(-f docker-compose.rpi.yml)
fi

failures=0
warnings=0

compose() {
  docker compose "${COMPOSE_FILES[@]}" "$@"
}

env_value() {
  local key="$1"
  if [ -f .env ]; then
    awk -F= -v k="$key" '$1 == k {print substr($0, length(k)+2)}' .env | tail -n 1 | tr -d '\r'
  fi
}

check_ok() {
  echo "OK: $1"
}

check_warn() {
  echo "WARNING: $1"
  warnings=$((warnings + 1))
}

check_fail() {
  echo "FAIL: $1"
  failures=$((failures + 1))
}

WEB_PORT="${WEB_PORT:-$(env_value WEB_PORT)}"
WEB_PORT="${WEB_PORT:-8080}"
WS_PORT="${WS_PORT:-${WS_HOST_PORT:-$(env_value WS_HOST_PORT)}}"
WS_PORT="${WS_PORT:-8081}"
DB_ROOT_PASSWORD="${MARIADB_ROOT_PASSWORD:-root}"

echo "Homeserver health check"
echo "Repo: $ROOT_DIR"
echo

if [ ! -f .env ]; then
  check_warn ".env is missing; defaults will be used, but Tado/WOL production settings may be absent"
else
  check_ok ".env exists"
fi

for dir in data/tado data/print-jobs data/backups; do
  if [ -d "$dir" ]; then
    check_ok "$dir exists"
  else
    check_fail "$dir is missing"
  fi
done

if docker compose version >/dev/null 2>&1; then
  check_ok "docker compose available"
else
  check_fail "docker compose unavailable"
fi

if compose ps >/dev/null 2>&1; then
  echo
  compose ps
  echo
else
  check_fail "could not query Compose stack"
fi

if compose exec -T mariadb mariadb -uroot -p"$DB_ROOT_PASSWORD" -e "SELECT 1" >/dev/null 2>&1; then
  check_ok "MariaDB responds"
else
  check_fail "MariaDB does not respond"
fi

if command -v curl >/dev/null 2>&1; then
  if curl -fsS "http://127.0.0.1:$WEB_PORT/" >/dev/null; then
    check_ok "web UI responds on port $WEB_PORT"
  else
    check_fail "web UI did not respond on http://127.0.0.1:$WEB_PORT/"
  fi

  dashboard_body="$(mktemp)"
  dashboard_status=0
  curl -fsS "http://127.0.0.1:$WEB_PORT/php/system/dashboard-data.php?refresh=1" > "$dashboard_body" || dashboard_status=$?
  if [ "$dashboard_status" -eq 0 ] && command -v python3 >/dev/null 2>&1 && python3 -m json.tool "$dashboard_body" >/dev/null 2>&1; then
    check_ok "dashboard data endpoint returns valid JSON"
  elif [ "$dashboard_status" -eq 0 ] && grep -q '^[[:space:]]*{' "$dashboard_body"; then
    check_ok "dashboard data endpoint returns JSON"
  else
    check_warn "dashboard data endpoint failed or returned unexpected data"
    sed -n '1,5p' "$dashboard_body" 2>/dev/null || true
  fi
  rm -f "$dashboard_body"

  wol_body="$(mktemp)"
  wol_status=0
  curl -fsS "http://127.0.0.1:$WEB_PORT/php/system/wol-devices.php" > "$wol_body" || wol_status=$?
  if [ "$wol_status" -eq 0 ] && command -v python3 >/dev/null 2>&1; then
    wol_summary="$(python3 - "$wol_body" <<'PY'
import json, sys
with open(sys.argv[1], encoding="utf-8") as handle:
    data = json.load(handle)
devices = data.get("devices") or []
configured = [d for d in devices if d.get("enabled") and d.get("macAddress")]
print(f"{len(devices)} device(s), {len(configured)} configured for waking")
PY
)"
    check_ok "WOL device endpoint returns $wol_summary"
  elif [ "$wol_status" -eq 0 ] && grep -q '^[[:space:]]*{' "$wol_body"; then
    check_ok "WOL device endpoint returns JSON"
  else
    check_warn "WOL device endpoint failed or returned unexpected data"
  fi
  rm -f "$wol_body"
else
  check_warn "curl unavailable; web endpoint checks skipped"
fi

if timeout 2 bash -c "cat < /dev/null > /dev/tcp/127.0.0.1/$WS_PORT" >/dev/null 2>&1; then
  check_ok "WebSocket TCP port $WS_PORT is reachable"
else
  check_warn "WebSocket TCP port $WS_PORT is not reachable from host"
fi

if [ -S /run/cups/cups.sock ]; then
  check_ok "host CUPS socket exists"
else
  check_warn "host CUPS socket missing; USB printer integration will not work"
fi

if [ -f data/tado/tokens.json ]; then
  check_ok "Tado token file exists"
else
  check_warn "Tado token file missing; Tado may need login/renewal"
fi

for key in WOL_NAS_MAC WOL_SERVER_MAC WOL_BROADCAST; do
  value="${!key:-$(env_value "$key")}"
  if [ -n "$value" ]; then
    check_ok "$key fallback configured"
  else
    echo "INFO: $key fallback not configured; use the System UI for database-backed WOL devices."
  fi
done

echo
echo "Health check complete: $failures failure(s), $warnings warning(s)."

if [ "$failures" -ne 0 ]; then
  exit 1
fi
