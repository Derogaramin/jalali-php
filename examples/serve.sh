#!/usr/bin/env bash
#
# Start the Jalali examples server.
#
# Usage: ./examples/serve.sh [host:port]
# Default: 127.0.0.1:8080

set -e

HOST_PORT="${1:-127.0.0.1:8080}"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

PHP_BIN="${PHP_BIN:-php}"

echo "Starting Jalali examples server on http://${HOST_PORT}/"
echo "Press Ctrl+C to stop."
echo ""

exec "${PHP_BIN}" -S "${HOST_PORT}" -t "${SCRIPT_DIR}" "${SCRIPT_DIR}/router.php"
