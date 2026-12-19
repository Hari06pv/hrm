#!/bin/sh
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q "^APP_KEY=base64:" .env 2>/dev/null; then
  php artisan key:generate --force
fi

echo "Waiting for PostgreSQL..."
until php -r "
  \$host = getenv('DB_HOST') ?: 'postgres';
  \$port = getenv('DB_PORT') ?: '5432';
  \$db = getenv('DB_DATABASE') ?: 'attendance';
  \$user = getenv('DB_USERNAME') ?: 'attendance';
  \$pass = getenv('DB_PASSWORD') ?: 'attendance';
  try {
    new PDO(\"pgsql:host=\$host;port=\$port;dbname=\$db\", \$user, \$pass);
    exit(0);
  } catch (Throwable \$e) {
    exit(1);
  }
"; do
  sleep 2
done

echo "Waiting for MongoDB..."
until php -r "
  \$dsn = getenv('MONGODB_URI') ?: 'mongodb://mongo:27017';
  try {
    \$client = new MongoDB\\Client(\$dsn);
    \$client->selectDatabase('admin')->command(['ping' => 1]);
    exit(0);
  } catch (Throwable \$e) {
    exit(1);
  }
"; do
  sleep 2
done

php artisan config:clear
php artisan migrate --force
php artisan db:seed --force

exec "$@"
