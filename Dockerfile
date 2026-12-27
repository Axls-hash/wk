# 精简网课系统 6.5.7 —— 单容器（Nginx + PHP-FPM + MariaDB），适配 orkestr
FROM php:8.2-fpm-bookworm

ENV TZ=Asia/Shanghai

RUN apt-get update && apt-get install -y --no-install-recommends \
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
        libcurl4-openssl-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mysqli pdo_sqlite sqlite3 gd mbstring intl zip bcmath curl exif \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html
RUN cd /var/www/html \
    && rm -rf .git __MACOSX \
    && find . -name '.DS_Store' -delete \
    && rm -rf public/template public/admin/assets public/user/template \
    && ln -s ../template public/template \
    && ln -s ../../admin/assets public/admin/assets \
    && ln -s ../../user/template public/user/template \
    && rm -f /etc/nginx/sites-enabled/default \
    && chown -R www-data:www-data /var/www/html

COPY deploy/nginx.conf /etc/nginx/conf.d/app.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY deploy/www.conf /usr/local/etc/php-fpm.d/www.conf
COPY deploy/mariadb.cnf /etc/mysql/mariadb.conf.d/99-app.cnf
COPY deploy/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
