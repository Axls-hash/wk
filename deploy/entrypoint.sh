#!/bin/bash
set -e

echo "[wk] starting (uid=$(id -u))"

mkdir -p /tmp/mysqld 2>/dev/null || true

# 数据目录已在镜像构建时初始化并属于 www-data，运行期不做 chown
mariadbd \
    --datadir=/var/lib/mysql \
    --socket=/tmp/mysqld/mysqld.sock \
    --pid-file=/tmp/mysqld/mysqld.pid \
    --log-error=/tmp/mysqld/mysqld.log \
    --bind-address=127.0.0.1 \
    >/dev/null 2>&1 &

for i in $(seq 1 30); do
    if mariadb -uroot --socket=/tmp/mysqld/mysqld.sock -e 'SELECT 1' >/dev/null 2>&1; then
        echo "[wk] mariadb ready"
        break
    fi
    sleep 1
done

php-fpm -F &
echo "[wk] php-fpm started"

exec nginx -g 'daemon off;'
