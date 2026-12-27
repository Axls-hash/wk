#!/bin/bash
set -e

DB_NAME="${DB_NAME:-sky}"
DB_USER="${DB_USER:-sky}"
DB_PASSWORD="${DB_PASSWORD:-sky123456}"

# 运行期可写目录
for dir in install admin uploads storage temp logs ROOTtemp; do
    if [ -d "/var/www/html/$dir" ]; then
        chown -R www-data:www-data "/var/www/html/$dir" 2>/dev/null || true
    fi
done

# 启动 MariaDB（容器内数据，部署/重启会重置）
mkdir -p /run/mysqld
chown mysql:mysql /run/mysqld
mkdir -p /var/lib/mysql
chown -R mysql:mysql /var/lib/mysql

if [ ! -d /var/lib/mysql/mysql ]; then
    mariadb-install-db --user=mysql --datadir=/var/lib/mysql >/dev/null
fi

mariadbd --user=mysql --datadir=/var/lib/mysql \
    --socket=/run/mysqld/mysqld.sock \
    --bind-address=127.0.0.1 \
    >/var/log/mariadb-start.log 2>&1 &

for i in $(seq 1 60); do
    if mariadb -uroot --socket=/run/mysqld/mysqld.sock -e "SELECT 1" >/dev/null 2>&1; then
        break
    fi
    sleep 2
done

mariadb -uroot --socket=/run/mysqld/mysqld.sock <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASSWORD}';
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASSWORD}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL

php-fpm -F &
exec nginx -g 'daemon off;'
