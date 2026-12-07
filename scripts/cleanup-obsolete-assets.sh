#!/usr/bin/env bash
set -euo pipefail
ROOT="${1:-$(pwd)}"
cd "$ROOT"
rm -f \
  html/js/airco/__cooling-control.js \
  html/js/airco/_cooling-control.js \
  html/js/airco/cooling-control2.js \
  html/js/ap/_populate_devices_table.js
