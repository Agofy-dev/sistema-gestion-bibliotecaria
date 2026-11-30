#!/usr/bin/env bash
# Recrea la base PostgreSQL desechable del showdown en clementine.
# Solo toca `ramo_sucre_showdown`; nunca `ramo_sucre` ni `ramo_sucre_test`.
set -euo pipefail

DB_NAME="ramo_sucre_showdown"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

ssh clementine "docker exec -i ramo-sucre-postgres psql -q -U ramo_sucre -d ramo_sucre" <<SQL
DROP DATABASE IF EXISTS ${DB_NAME} WITH (FORCE);
CREATE DATABASE ${DB_NAME} OWNER ramo_sucre;
SQL

PGENV="$(mktemp)"
ssh clementine 'grep -E "^POSTGRES_PASSWORD=" /home/alpha/images/ramo-sucre/.env' > "$PGENV"
chmod 600 "$PGENV"
set -a
# shellcheck disable=SC1090
. "$PGENV"
set +a
rm -f "$PGENV"

export DB_CONNECTION=pgsql
export DB_HOST=100.99.153.61
export DB_PORT=55432
export DB_DATABASE="$DB_NAME"
export DB_USERNAME=ramo_sucre
export DB_PASSWORD="$POSTGRES_PASSWORD"

php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force

php artisan tinker --execute="
\$role = App\Models\Role::byKey('director');
App\Models\User::updateOrCreate(
 ['email' => 'director.demo@example.com'],
 ['first_name' => 'Dirección','middle_name' => null,'first_surname' => 'Demo','second_surname' => null,'identification_number' => 'V-90000001','password' => 'Demo-Director-2026!','role_id' => \$role->id]
);
echo 'showdown DB lista: '.App\Models\User::count().' usuario(s), '.App\Models\Book::count().' obra(s).'.PHP_EOL;
"
