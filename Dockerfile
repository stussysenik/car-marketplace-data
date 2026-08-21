FROM php:8.4-cli

WORKDIR /app

COPY . /app

RUN apt-get update && apt-get install -y sqlite3 libsqlite3-dev && docker-php-ext-install pdo_sqlite && apt-get clean

RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

RUN composer install --no-dev --optimize-autoloader 2>/dev/null || true

EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "."]
