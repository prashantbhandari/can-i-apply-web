FROM php:8.4-fpm-alpine

# System dependencies and PHP extensions
RUN apk add --no-cache \
        bash \
        curl \
        freetype-dev \
        git \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev \
        mysql-client \
        unzip \
        zip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd pcntl pdo_mysql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Run as a user matching the host user so files written to the bind mount
# (vendor/, storage/, .env, ...) are not owned by root.
ARG UID=1000
ARG GID=1000
RUN addgroup -g "${GID}" app \
    && adduser -D -u "${UID}" -G app app

COPY docker-compose/php/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www
USER app

EXPOSE 9000
ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
