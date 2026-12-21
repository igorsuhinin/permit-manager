#!/usr/bin/env bash
set -euo pipefail

# The development image provides a dedicated CLI until the fixer supports PHP 8.6.
if [[ -x /opt/style/php ]]; then
    export PHP_BINARY=/opt/style/php
    export PHP_INI_SCAN_DIR=/opt/style/conf.d
    exec "$PHP_BINARY" vendor/bin/php-cs-fixer "$@"
fi
exec php vendor/bin/php-cs-fixer "$@"
