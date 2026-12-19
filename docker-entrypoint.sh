#!/bin/sh
set -e

# Update Apache port to match $PORT (Render/Railway)
sed -i "s/80/${PORT:-80}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# If no external DB host/URL (TiDB Cloud / MySQL) is provided, start built-in MariaDB on TCP 127.0.0.1:3306
if [ -z "$DB_HOST" ] && [ -z "$MYSQLHOST" ] && [ -z "$TIDB_HOST" ] && [ -z "$DATABASE_URL" ] && [ -z "$MYSQL_URL" ] && [ -z "$TIDB_URL" ]; then
    echo "Starting built-in MariaDB server..."
    mkdir -p /run/mysqld
    chown -R mysql:mysql /run/mysqld
    if [ ! -d "/var/lib/mysql/mysql" ]; then
        mariadb-install-db --user=mysql --datadir=/var/lib/mysql
    fi
    mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 --port=3306 &

    # Wait until MariaDB is accepting connections
    for i in $(seq 1 30); do
        if mariadb-admin ping --silent 2>/dev/null; then
            break
        fi
        sleep 1
    done

    mariadb -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); CREATE USER IF NOT EXISTS 'root'@'127.0.0.1' IDENTIFIED BY ''; GRANT ALL PRIVILEGES ON *.* TO 'root'@'127.0.0.1' WITH GRANT OPTION; FLUSH PRIVILEGES;" || true
fi

exec apache2-foreground
