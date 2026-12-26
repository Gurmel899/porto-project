#!/usr/bin/env bash
set -euo pipefail

cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.."

skip_audit=false
if [[ ${1:-} == --skip-audit ]]; then
    skip_audit=true
    shift
fi
if (( $# != 0 )); then
    echo 'Usage: bash scripts/verify.sh [--skip-audit]' >&2
    exit 2
fi

for command in php composer node; do
    command -v "$command" >/dev/null || { echo "Missing command: $command" >&2; exit 1; }
done
[[ -f vendor/autoload.php && -x vendor/bin/pint ]] || {
    echo 'Install locked Composer dependencies first; this script does not install packages.' >&2
    exit 1
}

# Application features use extensions beyond Composer's declared dependencies.
php -r 'foreach (["gd", "zip", "pdo_sqlite", "pdo_pgsql"] as $extension) { if (!extension_loaded($extension)) { fwrite(STDERR, "Missing PHP extension: ".$extension.PHP_EOL); $failed = true; } } exit(empty($failed) ? 0 : 1);'

# Local runs must not reuse .env database, SMTP, key or compiled-cache paths.
check_dir="$(mktemp -d "${TMPDIR:-/tmp}/portfolio-ci.XXXXXXXX")"
trap 'rm -rf -- "$check_dir"' EXIT
mkdir -p "$check_dir/views"

export APP_ENV=testing APP_DEBUG=false APP_URL=http://localhost APP_NAME=PortfolioCI
export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')" APP_PREVIOUS_KEYS=
export APP_MAINTENANCE_DRIVER=file
export APP_CONFIG_CACHE="$check_dir/config.php" APP_ROUTES_CACHE="$check_dir/routes.php"
export APP_EVENTS_CACHE="$check_dir/events.php" APP_PACKAGES_CACHE="$check_dir/packages.php"
export APP_SERVICES_CACHE="$check_dir/services.php" VIEW_COMPILED_PATH="$check_dir/views"
export DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= DB_HOST=127.0.0.1 DB_PORT=5432
export DB_USERNAME=ci DB_PASSWORD= DB_FOREIGN_KEYS=true
export DB_CACHE_CONNECTION=sqlite DB_CACHE_LOCK_CONNECTION=sqlite DB_CACHE_TABLE=cache DB_CACHE_LOCK_TABLE=cache_locks
export DB_QUEUE_CONNECTION=sqlite DB_QUEUE_TABLE=jobs DB_QUEUE=default
export CACHE_STORE=array CACHE_PREFIX=portfolio-ci SESSION_DRIVER=array SESSION_CONNECTION=sqlite
export SESSION_COOKIE=portfolio_ci_session SESSION_DOMAIN= SESSION_SECURE_COOKIE=false
export QUEUE_CONNECTION=sync QUEUE_FAILED_DRIVER=database-uuids
export MAIL_MAILER=array MAIL_URL= MAIL_HOST=127.0.0.1 MAIL_PORT=2525 MAIL_SCHEME=smtp
export MAIL_USERNAME= MAIL_PASSWORD= MAIL_FROM_ADDRESS=portfolio@example.test MAIL_FROM_NAME=PortfolioCI
export LOG_CHANNEL=testing FILESYSTEM_DISK=local BROADCAST_CONNECTION=null

composer validate --strict
composer check-platform-reqs
if [[ "$skip_audit" == false ]]; then
    composer audit --locked
else
    echo 'Composer audit skipped explicitly; use full verification before release.'
fi

php artisan test --compact
./vendor/bin/pint --test
node scripts/check-assets.cjs
node --test tests/JavaScript/*.test.cjs

echo 'Portfolio verification passed.'
