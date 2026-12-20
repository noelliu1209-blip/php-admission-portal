FROM php:8.3-apache-bookworm
RUN docker-php-ext-install pdo_mysql && install -d -o www-data -g www-data /private/uploads && printf 'upload_max_filesize=30M\npost_max_size=40M\ndisplay_errors=Off\nsession.use_strict_mode=1\n' > /usr/local/etc/php/conf.d/app.ini
COPY --chown=www-data:www-data src /var/www/src
COPY --chown=www-data:www-data public /var/www/html
