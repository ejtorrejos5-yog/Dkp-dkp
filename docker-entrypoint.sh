#!/bin/sh
set -e

# Update Apache port to match $PORT (Render/Railway)
sed -i "s/80/${PORT:-80}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# If no external DB_HOST / MYSQLHOST is provided, start built-in MariaDB
if [ -z "$DB_HOST" ] && [ -z "$MYSQLHOST" ]; then
    echo "Starting built-in MariaDB server..."
    service mariadb start
    mariadb -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY ''; GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION; FLUSH PRIVILEGES;" || true
fi

exec apache2-foreground
