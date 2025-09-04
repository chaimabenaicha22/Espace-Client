FROM php:8.2-fpm


RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    libzip-dev


RUN apt-get clean && rm -rf /var/lib/apt/lists/*


RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip


COPY --from=composer:latest /usr/bin/composer /usr/bin/composer


WORKDIR /app


COPY composer.json composer.lock ./


COPY . .


RUN composer install --optimize-autoloader --no-interaction --no-scripts


RUN mkdir -p /app/var/cache /app/var/log


RUN chown -R www-data:www-data /app/var
RUN chmod -R 755 /app/var


EXPOSE 9000

CMD ["php-fpm"]