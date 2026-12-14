#!/usr/bin/env bash
set -e

# Configure Apache to listen on Railway's dynamic $PORT (default 8080)
PORT="${PORT:-8080}"
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Auto-initialize osave_weberp_id and osave_core on Railway MySQL if missing
if [ -n "${MYSQLHOST:-}" ]; then
  echo "[O!Save Entrypoint] Waiting for MySQL at ${MYSQLHOST}:${MYSQLPORT:-3306}..."
  for i in $(seq 1 30); do
    if mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" -e "SELECT 1;" >/dev/null 2>&1; then
      break
    fi
    sleep 2
  done

  if ! mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" -e "USE osave_weberp_id;" >/dev/null 2>&1; then
    echo "[O!Save Entrypoint] Creating and importing osave_weberp_id..."
    mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" -e "CREATE DATABASE IF NOT EXISTS osave_weberp_id CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" osave_weberp_id < /var/www/html/database/osave_weberp_id.sql
  fi

  if ! mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" -e "USE osave_core;" >/dev/null 2>&1; then
    echo "[O!Save Entrypoint] Creating and importing osave_core..."
    mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" -e "CREATE DATABASE IF NOT EXISTS osave_core CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    mysql -h "${MYSQLHOST}" -P "${MYSQLPORT:-3306}" -u "${MYSQLUSER:-root}" -p"${MYSQLPASSWORD:-}" osave_core < /var/www/html/database/osave_core.sql
  fi
  echo "[O!Save Entrypoint] Database check complete!"
fi

exec apache2-foreground
