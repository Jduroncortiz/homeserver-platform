#!/bin/sh
set -e

mkdir -p /var/lib/homeserver/tado /var/lib/homeserver/print-jobs /var/lib/homeserver/backups /var/lib/homeserver/firmware-build /var/lib/homeserver/arduino

for dir in /var/lib/homeserver/tado /var/lib/homeserver/print-jobs /var/lib/homeserver/backups /var/lib/homeserver/firmware-build /var/lib/homeserver/arduino; do
  chown www-data:www-data "$dir" 2>/dev/null || true
  chmod u+rwX,g+rwX "$dir" 2>/dev/null || true
done

exec docker-php-entrypoint "$@"
