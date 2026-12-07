#!/usr/bin/env bash
set -euo pipefail

if rg -n "^(<<<<<<<|=======|>>>>>>>)" docker-compose.yml server/services/schedulerService.js; then
  echo
  echo "❌ Hay marcadores de conflicto sin resolver."
  exit 1
fi

echo "✅ Sin marcadores de conflicto en archivos críticos."
