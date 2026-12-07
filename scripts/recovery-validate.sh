#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

failures=0
tmp_docker_config=""

cleanup() {
  if [ -n "$tmp_docker_config" ]; then
    rm -rf "$tmp_docker_config"
  fi
}
trap cleanup EXIT

if [ -z "${DOCKER_CONFIG:-}" ]; then
  tmp_docker_config="$(mktemp -d)"
  export DOCKER_CONFIG="$tmp_docker_config"
fi

fail() {
  echo "FAIL: $1" >&2
  failures=$((failures + 1))
}

ok() {
  echo "OK: $1"
}

require_file() {
  if [ -f "$1" ]; then
    ok "$1 exists"
  else
    fail "$1 is missing"
  fi
}

require_dir() {
  if [ -d "$1" ]; then
    ok "$1 exists"
  else
    fail "$1 is missing"
  fi
}

require_env_key() {
  if grep -Eq "^$1=" .env.example; then
    ok ".env.example contains $1"
  else
    fail ".env.example is missing $1"
  fi
}

echo "Homeserver recovery validation"
echo "Repo: $ROOT_DIR"
echo

for file in \
  docker-compose.yml \
  docker-compose.rpi.yml \
  .env.example \
  DOCKER_RUN.md \
  RECOVERY.md \
  docker/web/Dockerfile \
  docker/web/entrypoint.sh \
  docker/all-in-one/Dockerfile \
  docker/all-in-one/supervisord.conf \
  docker/mariadb/initdb/01-init.sql \
  scripts/bootstrap-rpi.sh \
  scripts/backup.sh \
  scripts/restore.sh \
  scripts/health-check.sh
do
  require_file "$file"
done

for dir in data/tado data/print-jobs data/backups docker/mariadb/migrations html server tado wol-server; do
  require_dir "$dir"
done

for key in WEB_PORT WS_HOST_PORT WOL_SERVICE_PORT CONTAINER_PREFIX APP_VERSION GH_INGEST_TOKEN TADO_CLIENT_ID WOL_NAS_MAC WOL_SERVER_MAC WOL_BROADCAST HOME_NETWORK_CIDR; do
  require_env_key "$key"
done

mapfile -t migrations < <(find docker/mariadb/migrations -maxdepth 1 -type f -name '[0-9][0-9]-*.sql' | sort)
if [ "${#migrations[@]}" -eq 0 ]; then
  fail "no numbered SQL migrations found"
else
  expected=1
  for migration in "${migrations[@]}"; do
    number="$(basename "$migration" | cut -d- -f1)"
    if [ "$number" != "$(printf '%02d' "$expected")" ]; then
      fail "migration sequence gap at $migration; expected $(printf '%02d' "$expected")"
      break
    fi
    expected=$((expected + 1))
  done
  ok "${#migrations[@]} numbered SQL migrations found"
fi

if grep -R "server1\|server2\|/app/server/server.js" docker/all-in-one >/dev/null; then
  fail "all-in-one Docker assets still reference removed server paths"
else
  ok "all-in-one Docker assets reference current services"
fi

if grep -q '/run/cups:/run/cups' docker-compose.yml; then
  ok "base Compose keeps the Raspberry Pi CUPS bind mount for production convenience"
else
  ok "base Compose omits the Raspberry Pi CUPS bind mount; use docker-compose.rpi.yml on the Pi"
fi

if docker compose -f docker-compose.yml config >/dev/null; then
  ok "base Compose config is valid"
else
  fail "base Compose config is invalid"
fi

if docker compose -f docker-compose.yml -f docker-compose.rpi.yml config >/dev/null; then
  ok "Raspberry Pi Compose config is valid"
else
  fail "Raspberry Pi Compose config is invalid"
fi

echo
if [ "$failures" -eq 0 ]; then
  echo "Recovery validation passed."
else
  echo "Recovery validation failed: $failures issue(s)." >&2
  exit 1
fi
