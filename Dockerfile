FROM php:8.4-cli
RUN docker-php-ext-install pdo_sqlite
WORKDIR /app
COPY . /app
CMD php -S 0.0.0.0:${PORT:-10000} -t /app
