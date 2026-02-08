FROM dunglas/frankenphp:php8.4

# Install system dependencies + Git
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

RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    postgresql-client \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer files first (for caching)
COPY composer.json composer.lock* ./

# Install dependencies
RUN composer install --optimize-autoloader --no-interaction --no-scripts --no-autoloader || true

# Copy application files
COPY . /app

# Jalankan composer lagi untuk autoloader & scripts
RUN if [ -f "vendor/autoload.php" ]; then \
        composer dump-autoload --optimize; \
    else \
        composer install --optimize-autoloader --no-interaction; \
    fi

# Set permissions
RUN chown -R www-data:www-data /app \
    && chmod -R 775 /app/storage /app/bootstrap/cache 2>/dev/null || true

# PHP configuration
RUN echo "opcache.enable=1" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.memory_consumption=256" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.interned_strings_buffer=16" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.max_accelerated_files=20000" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "opcache.validate_timestamps=1" >> /usr/local/etc/php/conf.d/opcache.ini \
    && echo "upload_max_filesize=64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "post_max_size=64M" >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo "memory_limit=512M" >> /usr/local/etc/php/conf.d/memory.ini \
    && echo "max_execution_time=120" >> /usr/local/etc/php/conf.d/timeouts.ini \
    && echo "max_input_time=120" >> /usr/local/etc/php/conf.d/timeouts.ini

# Copy Caddyfile
COPY Caddyfile /etc/caddy/Caddyfile

# Copy entrypoint script
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Git safe directory
RUN git config --global --add safe.directory /app

EXPOSE 80 443

ENTRYPOINT ["docker-entrypoint.sh"]
