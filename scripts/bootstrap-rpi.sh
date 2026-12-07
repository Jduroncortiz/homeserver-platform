#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

INSTALL_PACKAGES="${INSTALL_PACKAGES:-0}"
START_STACK="${START_STACK:-0}"

is_linux() {
  [ "$(uname -s)" = "Linux" ]
}

have_cmd() {
  command -v "$1" >/dev/null 2>&1
}

echo "Homeserver Raspberry Pi bootstrap"
echo "Repo: $ROOT_DIR"
echo

if ! is_linux; then
  echo "This script is intended for Raspberry Pi OS / Linux hosts." >&2
  exit 1
fi

if [ "$INSTALL_PACKAGES" = "1" ]; then
  if ! have_cmd sudo; then
    echo "sudo is required for INSTALL_PACKAGES=1." >&2
    exit 1
  fi
  echo "Installing host packages: docker.io docker-compose-plugin cups curl"
  sudo apt-get update
  sudo apt-get install -y docker.io docker-compose-plugin cups curl
  sudo systemctl enable --now docker
  sudo systemctl enable --now cups
else
  echo "Package installation skipped. Set INSTALL_PACKAGES=1 to install Docker/CUPS dependencies."
fi

missing=0
for cmd in docker curl; do
  if ! have_cmd "$cmd"; then
    echo "MISSING: $cmd"
    missing=1
  else
    echo "OK: $cmd"
  fi
done

if ! docker compose version >/dev/null 2>&1; then
  echo "MISSING: docker compose plugin"
  missing=1
else
  echo "OK: docker compose"
fi

mkdir -p data/tado data/print-jobs data/backups
touch data/tado/.gitkeep data/print-jobs/.gitkeep data/backups/.gitkeep

if [ ! -f .env ]; then
  cp .env.example .env
  echo "Created .env from .env.example. Edit it before production use."
else
  echo "OK: .env exists"
fi

if [ -S /run/cups/cups.sock ]; then
  echo "OK: host CUPS socket found at /run/cups/cups.sock"
else
  echo "WARNING: /run/cups/cups.sock not found. USB printing will not work until host CUPS is installed and running."
fi

if have_cmd lpstat; then
  echo "Detected CUPS queues:"
  lpstat -p 2>/dev/null || echo "  No printers configured yet."
else
  echo "lpstat not available; install cups-client/cups if printer support is needed."
fi

if [ "$missing" -ne 0 ]; then
  echo
  echo "Bootstrap checks found missing host dependencies."
  echo "Run again with INSTALL_PACKAGES=1, or install the missing packages manually."
  exit 1
fi

echo
echo "Validating Compose file..."
docker compose -f docker-compose.yml -f docker-compose.rpi.yml config >/dev/null
echo "OK: Compose configuration is valid"

echo "Validating recovery contract..."
bash ./scripts/recovery-validate.sh

if [ "$START_STACK" = "1" ]; then
  echo "Starting homeserver stack..."
  docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build
else
  echo "Stack start skipped. Set START_STACK=1 to build and start after bootstrap."
fi

echo
echo "Bootstrap complete."
echo "Next:"
echo "  1. Edit .env only for secrets and integrations that are not configured in the UI yet."
echo "  2. Configure the USB printer in host CUPS."
echo "  3. Run: docker compose -f docker-compose.yml -f docker-compose.rpi.yml up -d --build"
echo "  4. Open http://<raspberry-pi-ip>:8080/setup/ and complete the first-run wizard."
echo "  5. Run: ./scripts/health-check.sh"
