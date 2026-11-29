#!/bin/sh
# Создаёт отдельную роль и базу для catalog-service в уже существующем контейнере postgres.
# Выполняется образом postgres только на пустом data-dir (при первом старте с чистым volume).
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    CREATE ROLE "${CATALOG_DB_USER}" LOGIN PASSWORD '${CATALOG_DB_PASSWORD}';
    CREATE DATABASE "${CATALOG_DB}" OWNER "${CATALOG_DB_USER}";
    REVOKE ALL ON DATABASE "${CATALOG_DB}" FROM PUBLIC;
    CREATE DATABASE "${CATALOG_DB}_test" OWNER "${CATALOG_DB_USER}";
    REVOKE ALL ON DATABASE "${CATALOG_DB}_test" FROM PUBLIC;
EOSQL
