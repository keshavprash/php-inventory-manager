FROM php:8.4-cli
RUN apt-get update && apt-get install -y --no-install-recommends libsqlite3-dev && docker-php-ext-install pdo_sqlite && rm -rf /var/lib/apt/lists/*
WORKDIR /app
COPY . /app
CMD php -S 0.0.0.0:${PORT:-10000} -t /app
