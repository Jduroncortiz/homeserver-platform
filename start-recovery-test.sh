#!/usr/bin/env sh
set -eu

docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap up -d --build
docker compose --env-file .env.recovery -p homeserver-recovery-bootstrap ps

printf '\nRecovery bootstrap UI: http://localhost:18180/\n'
printf 'Recovery bootstrap WebSocket: ws://localhost:18181/\n'
