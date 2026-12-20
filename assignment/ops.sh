#!/usr/bin/env bash
set -eu
cd "$(dirname "$0")"
docker compose exec -T -e OPS_OPERATOR="${OPS_OPERATOR:-operator}" web php /var/www/src/ops.php "$@"
