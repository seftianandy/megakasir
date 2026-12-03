# Nama image dibuat fully-qualified agar Podman tidak menampilkan prompt
# pemilihan registry (short-name resolution) saat build.
FROM docker.io/dunglas/frankenphp:php8.4-alpine

# Install system dependencies + PHP build deps
RUN apk add --no-cache \
    git curl zip unzip dos2unix \
    postgresql-client \
    nodejs npm \
    $PHPIZE_DEPS \
    libpq-dev \
    icu-dev \
    libzip-dev \
    libxml2-dev \
    freetype-dev \
    libjpeg-turbo-dev \
    libpng-dev \
    oniguruma-dev

# Install PHP extensions
RUN install-php-extensions \
    pdo_pgsql \
    pgsql \
    gd \
    intl \
    zip \
    opcache \
    pcntl \
    bcmath \
    redis \
    exif \
    mbstring \
    xml

# Composer
COPY --from=docker.io/library/composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Node deps
COPY package.json package-lock.json* ./
RUN npm install

# PHP deps
COPY composer.json composer.lock* ./
RUN composer install --optimize-autoloader --no-interaction --no-scripts --no-autoloader || true

# Copy app
COPY . /app

RUN npm run build
RUN composer dump-autoload --optimize

# Permissions
RUN chown -R www-data:www-data /app \
    && chmod -R 775 /app/storage /app/bootstrap/cache

# PHP config
RUN echo "opcache.enable=1" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "memory_limit=512M" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "max_execution_time=300" >> /usr/local/etc/php/conf.d/timeout.ini \
    && echo "upload_max_filesize=64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size=64M" >> /usr/local/etc/php/conf.d/uploads.ini

# Caddy & Entrypoint
COPY Caddyfile /etc/caddy/Caddyfile
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN dos2unix /usr/local/bin/docker-entrypoint.sh && \
    chmod +x /usr/local/bin/docker-entrypoint.sh

RUN git config --global --add safe.directory /app

EXPOSE 80
ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
