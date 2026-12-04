#!/bin/sh
set -e

echo "Esperando a la base de datos ${DB_HOST}:${DB_PORT:-3306}..."
tries=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306).";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); }'; do
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
        echo "La base de datos no esta disponible, abortando." >&2
        exit 1
    fi
    sleep 2
done

php artisan migrate --force

exec "$@"
