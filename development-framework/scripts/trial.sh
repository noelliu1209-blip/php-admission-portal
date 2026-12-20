#!/usr/bin/env bash
set -euo pipefail
framework=$(cd "$(dirname "$0")/.." && pwd)
cd "${1:-$framework/../assignment}"
: "${COMPOSE_PROJECT_NAME:?Set a unique disposable Compose project name}"
bash setup.sh
python "$framework/tests/Browser/trial.py"
