FROM php:8.2-apache
RUN apt-get update && apt-get install -y unzip git && rm -rf /var/lib/apt/lists/*
RUN docker-php-ext-install mysqli pdo pdo_mysql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock* ./
RUN if [ -f composer.json ]; then composer install --no-dev --no-interaction --optimize-autoloader; fi
COPY . .
RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
