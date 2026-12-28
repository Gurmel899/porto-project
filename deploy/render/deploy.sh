#!/usr/bin/env bash
set -euo pipefail
cd /var/www/html
umask 077

# Rendering this template does not authorize production schema changes.
# Select a new, reviewed external DB and deliberately enable initial migration.
export APP_ENV=production APP_DEBUG=false SESSION_SECURE_COOKIE=true
export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-}}"
export DB_CONNECTION=pgsql DB_SSLMODE=verify-full
# Supabase poolers use the provider's private root CA, not the OS CA bundle.
# Select it only for the provider hostnames; retain system trust elsewhere.
db_host="$(php -r 'echo strtolower((string) parse_url((string) getenv("DB_URL"), PHP_URL_HOST));')"
case "$db_host" in
    *.pooler.supabase.com|db.*.supabase.co)
        export PGSSLROOTCERT=/etc/ssl/certs/portfolio-supabase-root-2021.crt
        ;;
    *)
        export PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt
        ;;
esac
export SESSION_DRIVER=database CACHE_STORE=database QUEUE_CONNECTION=database
export MAIL_MAILER=array PORTFOLIO_EPHEMERAL_DEMO=true

php -r '
    $url = parse_url((string)getenv("APP_URL"));
    $db = parse_url((string)getenv("DB_URL"));
    $key = (string)getenv("APP_KEY");
    parse_str($db["query"] ?? "", $query);
    if (!is_array($url) || ($url["scheme"] ?? "") !== "https" || empty($url["host"])
        || isset($url["user"]) || isset($url["pass"]) || isset($url["query"]) || isset($url["fragment"])
        || !in_array($url["path"] ?? "", ["", "/"], true)
        || !is_array($db) || !in_array($db["scheme"] ?? "", ["postgres", "postgresql", "pgsql"], true)
        || empty($db["host"]) || empty($db["user"]) || empty($db["pass"]) || empty($db["path"])
        || ($query["sslmode"] ?? "verify-full") !== "verify-full"
        || array_diff(array_keys($query), ["sslmode"])
        || !str_starts_with($key, "base64:") || strlen((string)base64_decode(substr($key, 7), true)) !== 32) {
        fwrite(STDERR, "Missing or unsafe runtime configuration. Configure HTTPS APP_URL, APP_KEY, and verified TLS DB_URL privately.\n");
        exit(1);
    }
'
if [[ "${PORT:-10000}" != 10000 ]]; then
    echo 'Set PORT=10000 for this Apache configuration.' >&2
    exit 1
fi
php artisan package:discover --no-interaction
if [[ "${PORTFOLIO_RUN_MIGRATIONS:-false}" == true ]]; then
    php artisan migrate --force --no-interaction
fi
php artisan portfolio:schema-ready --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction
php artisan portfolio:readiness --no-interaction
exec apache2-foreground
