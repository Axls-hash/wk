# 精简网课系统 6.5.7 —— 单容器（Nginx + PHP-FPM + MariaDB），适配 orkestr
FROM php:8.2-fpm-bookworm

ENV TZ=Asia/Shanghai

RUN apt-get update && apt-get install -y --no-install-recommends \
        nginx \
        mariadb-server \
        mariadb-client \
        curl \
        ca-certificates \
    && rm -rf /var/lib/apt/lists/*

# 官方 PHP 镜像已自带 curl / mbstring / openssl / pdo_sqlite / sqlite3，
# 这里只补装应用需要的扩展，依赖库由安装脚本自动处理
ADD https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions pdo_mysql mysqli gd intl zip bcmath exif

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
