#!/usr/bin/env sh
set -eu

docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap down
