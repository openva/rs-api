# PHP 8.4, like the web image and CI. (A floating "8" tag picked up PHP 8.6, which memcached
# 3.4.0 doesn't compile on.)
FROM php:8.4-apache

RUN docker-php-ext-install mysqli pdo pdo_mysql && a2enmod rewrite && a2enmod expires && a2enmod headers

RUN printf '<Directory /var/www/html>\n\tAllowOverride All\n</Directory>\n' >> /etc/apache2/apache2.conf

RUN apt-get update && apt-get install -y git zip unzip zlib1g-dev libmemcached-dev libssl-dev

# Install PIE, which builds and enables PHP extensions. (It replaces PECL, which PHP 8.6's image omits.)
COPY --from=ghcr.io/php/pie:1-bin /pie /usr/local/bin/pie

# Install PHP memcached extension
RUN pie install php-memcached/php-memcached:^3.4

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

WORKDIR /var/www/

COPY . deploy/

WORKDIR /var/www/html/

EXPOSE 80
CMD ["/usr/sbin/apache2ctl", "-D", "FOREGROUND"]
