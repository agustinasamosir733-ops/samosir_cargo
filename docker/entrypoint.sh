#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Update Apache to listen on the dynamic $PORT provided by Railway / Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Auto-configure production defaults if not explicitly set
export APP_NAME="${APP_NAME:-SAMOSIR CARGO}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
export SESSION_DRIVER="${SESSION_DRIVER:-database}"
export CACHE_STORE="${CACHE_STORE:-database}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-database}"
export DB_SSLMODE="${DB_SSLMODE:-prefer}"

# Auto-detect Railway public domain for APP_URL and Sanctum stateful domains
if [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="${APP_URL:-https://${RAILWAY_PUBLIC_DOMAIN}}"
    export SANCTUM_STATEFUL_DOMAINS="${SANCTUM_STATEFUL_DOMAINS:-${RAILWAY_PUBLIC_DOMAIN}}"
fi

# Auto-detect DB_CONNECTION from DATABASE_URL / DB_URL if not set
ACTIVE_DB_URL="${DB_URL:-${DATABASE_URL:-}}"
if [ -z "${DB_CONNECTION:-}" ] && [ -n "${ACTIVE_DB_URL}" ]; then
    case "${ACTIVE_DB_URL}" in
        postgres://*|postgresql://*)
            export DB_CONNECTION=pgsql
            ;;
        mysql://*)
            export DB_CONNECTION=mysql
            ;;
    esac
fi

# Fallback to SQLite if no external database URL is configured yet
if [ -z "${DB_CONNECTION:-}" ]; then
    export DB_CONNECTION=sqlite
    export DB_DATABASE=/var/www/html/database/database.sqlite
    mkdir -p /var/www/html/database
    touch "${DB_DATABASE}"
    chown www-data:www-data "${DB_DATABASE}"
fi

# Auto-generate APP_KEY if not provided in environment
if [ -z "${APP_KEY:-}" ]; then
    KEY_FILE="/var/www/html/storage/app/.app_key"
    if [ -f "${KEY_FILE}" ]; then
        export APP_KEY="$(cat "${KEY_FILE}")"
    else
        export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
        mkdir -p /var/www/html/storage/app
        echo "${APP_KEY}" > "${KEY_FILE}"
        chown www-data:www-data "${KEY_FILE}"
    fi
fi

# Cache Laravel configuration, routes, and Blade views for production
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations safely
php artisan migrate --force

# Seed initial demo data only if users table is empty
USER_COUNT=$(php artisan tinker --execute="echo \App\Models\User::count();" 2>/dev/null | tr -d '[:space:]' || echo "0")
if [ "${USER_COUNT}" = "0" ]; then
    echo "Database is empty. Running initial DatabaseSeeder..."
    php artisan db:seed --force || true
fi

exec apache2-foreground
