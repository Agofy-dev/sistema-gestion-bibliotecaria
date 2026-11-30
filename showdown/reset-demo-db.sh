#!/usr/bin/env bash
# Resetea la base de datos configurada para el showdown.
#
# No crea ni elimina servidores/bases: usa la conexión Laravel actual (DB_*) o
# las variables que exportes en esta sesión. El agente debe apuntar a una base
# DESECHABLE; `migrate:fresh` borra todos sus datos.
#
# Uso:
#   SHOWDOWN_CONFIRM=1 ./showdown/reset-demo-db.sh
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

if [ "${SHOWDOWN_CONFIRM:-}" != "1" ]; then
    echo "Rechazado: esto borra todos los datos de la base configurada." >&2
    echo "Confirma que es una base desechable y ejecuta:" >&2
    echo "  SHOWDOWN_CONFIRM=1 ./showdown/reset-demo-db.sh" >&2
    exit 1
fi

ENV_NAME="$(php artisan tinker --execute="echo app()->environment();" 2>/dev/null | tail -n 1 | tr -d '[:space:]')"
if [ "$ENV_NAME" = "production" ]; then
    echo "Rechazado: APP_ENV=production. Usa una base desechable." >&2
    exit 1
fi

php artisan migrate:fresh --force
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=E2eSeeder --force

php artisan tinker --execute="
echo 'showdown DB lista: '.App\Models\User::count().' usuario(s), '.App\Models\Book::count().' obra(s), '.App\Models\BookCopy::count().' ejemplar(es).'.PHP_EOL;
"
