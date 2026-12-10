#!/bin/sh
# A separate user, working database and test database per service. Runs only when the volume is first created.
set -e

for service in world witness game; do
    psql -v ON_ERROR_STOP=1 -v password="$SERVICE_DB_PASSWORD" --username postgres <<SQL
CREATE ROLE $service LOGIN PASSWORD :'password';
CREATE DATABASE $service OWNER $service;
CREATE DATABASE ${service}_test OWNER $service;
REVOKE CONNECT ON DATABASE $service FROM PUBLIC;
REVOKE CONNECT ON DATABASE ${service}_test FROM PUBLIC;
SQL
done
