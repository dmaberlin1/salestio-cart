FROM php:8.3-fpm-alpine

# Install system dependencies
RUN apk add --no-cache \
    git \
    curl \
    zip \
    unzip \
    libzip-dev \
    oniguruma-dev \
    icu-dev

# Install PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    zip \
    mbstring \
    intl \
    opcache

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

# Copy dependency files first (layer caching)
COPY composer.json composer.lock* ./

# Install dependencies (no dev in production, use --no-scripts until source is copied)
ARG APP_ENV=prod
RUN if [ "$APP_ENV" = "dev" ] || [ "$APP_ENV" = "test" ]; then \
        composer install --no-interaction --prefer-dist; \
    else \
        composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader; \
    fi

# Copy application source
COPY . .

# Fix permissions
RUN chown -R www-data:www-data /var/www/app/var

EXPOSE 9000
CMD ["php-fpm"]
