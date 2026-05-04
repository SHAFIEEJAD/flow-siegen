#!/bin/bash
set -e

echo "Starting Laravel Application Setup..."

if [ ! -f /var/www/html/vendor/autoload.php ]; then
    echo "vendor directory not found, running composer install..."
    composer install --no-interaction --optimize-autoloader
fi

echo "Running frontend build with npm..."
npm install --legacy-peer-deps
npm run build


echo "Waiting for PostgreSQL to be ready..."
echo "Environment variables:"
echo "DB_HOST: $DB_HOST"
echo "DB_USERNAME: $DB_USERNAME"
echo "DB_DATABASE: $DB_DATABASE"

echo "Waiting for PostgreSQL to be ready..."

if [ "$SKIP_DB_WAIT" = "true" ] || [ -z "$DB_HOST" ]; then
    echo "Skipping PostgreSQL connection check"
else
    until pg_isready -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "$DB_USERNAME"; do
        echo "PostgreSQL is unavailable - sleeping..."
        sleep 2
    done

    echo "PostgreSQL is ready!"
fi

chown -R application:application /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache

echo "Clearing all caches..."
rm -rf /var/www/html/bootstrap/cache/*.php 2>/dev/null || true
rm -rf /var/www/html/storage/framework/cache/data/* 2>/dev/null || true
rm -rf /var/www/html/storage/framework/views/* 2>/dev/null || true
php artisan config:clear 2>/dev/null || true

echo "Setting up storage symlink..."
php artisan storage:link 2>/dev/null || echo "Storage link already exists or failed"

echo "Ensuring application key is properly set..."
if [ -n "$APP_KEY" ]; then
    echo "APP_KEY provided via environment. Skipping key:generate."
else
    if [ -f /var/www/html/.env ]; then
        set +e
        php artisan key:generate --force || echo "key:generate failed; continuing"
        set -e
    else
        echo "No .env and no APP_KEY env; generating a runtime APP_KEY..."
        export APP_KEY=$(php -r 'echo "base64:".base64_encode(random_bytes(32));')
        echo "Generated runtime APP_KEY."
    fi
fi

echo "Verifying application key is loaded..."
set +e
APP_KEY_CONFIG=$(php artisan config:show app.key 2>/dev/null || echo "")
set -e
if [[ -z "$APP_KEY_CONFIG" || "$APP_KEY_CONFIG" == "app.key" ]]; then
    if [ -n "$APP_KEY" ]; then
        echo "APP_KEY env is set; proceeding."
    else
        echo "WARNING: Application key still not set. The app may not function correctly."
    fi
else
    echo "Application key successfully verified: ${APP_KEY_CONFIG:0:20}..."
fi

echo "Checking database status..."
set +e
php artisan migrate:status >/dev/null 2>&1
DB_CHECK_EXIT=$?
set -e

if [ "$DB_CHECK_EXIT" -ne 0 ]; then
    # migrations table does not exist → fresh database
    echo "Fresh database detected. Running migrate:fresh..."
    php artisan migrate:fresh --force --no-interaction
    echo "Seeding database..."
    php artisan db:seed --force --no-interaction
else
    # migrations table exists → only apply pending migrations
    echo "Existing database detected. Checking for pending migrations..."
    php artisan migrate --force --no-interaction
fi

echo "Clearing application cache..."
php artisan config:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true  
php artisan view:clear 2>/dev/null || true
php artisan cache:clear 2>/dev/null || echo "Cache clear skipped (cache table may not exist yet)"

echo "Caching configuration for production..."
php artisan config:cache
if [ $? -eq 0 ]; then
    echo "Configuration cached successfully!"
else
    echo "Warning: Configuration caching failed!"
fi

php artisan route:cache
if [ $? -eq 0 ]; then
    echo "Routes cached successfully!"
else
    echo "Warning: Route caching failed!"
fi

php artisan view:cache
if [ $? -eq 0 ]; then
    echo "Views cached successfully!"
else
    echo "Warning: View caching failed!"
fi

echo "Laravel application setup completed successfully!"

exec "$@"