# 精简网课系统 6.5.7 —— 单容器（Nginx + PHP-FPM + MariaDB），适配 orkestr
# 系统要求 PHP 7.1~7.4，这里用 PHP 7.4；orkestr 会丢弃 capabilities 且非 root，全部以 www-data 运行
FROM php:7.4-fpm-bullseye

ENV TZ=Asia/Shanghai

RUN set -eux; \
    if ! apt-get update; then \
        sed -i -e 's|deb.debian.org|archive.debian.org|g' -e 's|security.debian.org|archive.debian.org|g' /etc/apt/sources.list; \
        rm -f /etc/apt/sources.list.d/*; \
        echo 'Acquire::Check-Valid-Until "false";' > /etc/apt/apt.conf.d/99archive; \
        apt-get update; \
    fi; \
    apt-get install -y --no-install-recommends \
        nginx \
        mariadb-server \
        mariadb-client \
        curl \
        ca-certificates \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libicu-dev \
        libzip-dev \
        libonig-dev \
        libcurl4-openssl-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli gd intl zip bcmath exif; \
    rm -rf /var/lib/apt/lists/*

COPY . /var/www/html
RUN cd /var/www/html \
    && rm -rf .git __MACOSX \
    && find . -name '.DS_Store' -delete \
    && rm -rf public/template public/admin/assets public/user/template \
    && ln -s ../template public/template \
    && ln -s ../../admin/assets public/admin/assets \
    && ln -s ../../user/template public/user/template \
    && find . -type d -exec chmod 755 {} + \
    && find . -type f -exec chmod 644 {} + \
    && mkdir -p temp/sessions \
    && chmod 755 temp/sessions \
    && chown -R www-data:www-data /var/www/html

# 配置文件（nginx / php-fpm 全部以非 root 方式运行，端口 8080）
COPY deploy/nginx.conf /etc/nginx/nginx.conf
COPY deploy/php-fpm.conf /usr/local/etc/php-fpm.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/mariadb.cnf /etc/mysql/mariadb.conf.d/99-app.cnf
COPY deploy/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && rm -rf /usr/local/etc/php-fpm.d \
    && rm -f /etc/nginx/sites-enabled/default

# 构建时把 MariaDB 数据目录初始化好（运行期无权限 chown / setuid）
RUN set -eux; \
    mkdir -p /var/lib/mysql /tmp/mysqld; \
    chown -R www-data:www-data /var/lib/mysql /tmp/mysqld; \
    mariadb-install-db --user=www-data --datadir=/var/lib/mysql --auth-root-authentication-method=normal >/dev/null; \
    mariadbd --user=www-data --datadir=/var/lib/mysql --socket=/tmp/mysqld/mysqld.sock --pid-file=/tmp/mysqld/mysqld.pid --skip-networking --log-error=/tmp/mysqld/build.log >/dev/null 2>&1 & \
    for i in $(seq 1 60); do mariadb -uroot --socket=/tmp/mysqld/mysqld.sock -e 'SELECT 1' >/dev/null 2>&1 && break; sleep 1; done; \
    mariadb -uroot --socket=/tmp/mysqld/mysqld.sock -e "CREATE DATABASE IF NOT EXISTS sky CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS 'sky'@'localhost' IDENTIFIED BY 'sky123456'; CREATE USER IF NOT EXISTS 'sky'@'127.0.0.1' IDENTIFIED BY 'sky123456'; GRANT ALL PRIVILEGES ON sky.* TO 'sky'@'localhost'; GRANT ALL PRIVILEGES ON sky.* TO 'sky'@'127.0.0.1'; FLUSH PRIVILEGES;"; \
    mariadb-admin -uroot --socket=/tmp/mysqld/mysqld.sock shutdown; \
    sleep 2; rm -f /tmp/mysqld/build.log

USER www-data
EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
