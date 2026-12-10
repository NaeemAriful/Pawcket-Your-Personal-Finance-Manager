# Pawcket in one container: PHP 8.2 + Apache + MariaDB.
# The database lives inside the container, so data resets whenever the service restarts.
# That is fine for a demo; point DB_HOST at an external MySQL server for real use.
FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mysqli

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads/profile_pictures \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod +x /var/www/html/docker/start.sh

ENV DB_HOST=127.0.0.1 \
    DB_USER=pawcket \
    DB_NAME=pawcketdb \
    PORT=10000

EXPOSE 10000
CMD ["/var/www/html/docker/start.sh"]
