#!/usr/bin/env bash
set -e

PHP_CONTAINER="lamp2-php83"
DB_CONTAINER="lamp2-mysql8"
SEED_PATH="/var/www/html/BDbackup/seed.php"

echo " Comprobando contenedores..."
if ! docker ps --format '{{.Names}}' | grep -q "^${PHP_CONTAINER}$"; then
    echo " El contenedor '${PHP_CONTAINER}' no está en ejecución."
    exit 1
fi

if ! docker ps --format '{{.Names}}' | grep -q "^${DB_CONTAINER}$"; then
    echo " El contenedor '${DB_CONTAINER}' no está en ejecución."
    exit 1
fi

# Obtener la contraseña root directamente del entorno de lamp2-mysql8
ROOT_PASS=$(docker exec "$DB_CONTAINER" printenv MYSQL_ROOT_PASSWORD 2>/dev/null || true)

echo " Ejecutando seed.php en ${PHP_CONTAINER}..."
if [ -n "$ROOT_PASS" ]; then
    docker exec -e MYSQL_ROOT_PASSWORD="$ROOT_PASS" -it "$PHP_CONTAINER" php "$SEED_PATH"
else
    docker exec -it "$PHP_CONTAINER" php "$SEED_PATH"
fi

echo "✅ Proceso finalizado."