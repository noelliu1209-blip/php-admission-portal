#!/usr/bin/env bash
set -euo pipefail
framework=$(cd "$(dirname "$0")/.." && pwd)
cd "${1:-$framework/../assignment}"
find public src -name '*.php' -exec php -l {} +
phpstan analyse --level=6 --no-progress public src
psalm --config="$framework/configs/psalm.xml" --taint-analysis --no-progress
phpunit --do-not-cache-result "$framework/tests/Unit"
eslint --config "$framework/configs/eslint.config.mjs" public/js/form.js
