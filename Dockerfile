FROM php:8.4-cli

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    git unzip curl libpq-dev libzip-dev \
    nodejs npm \
    && docker-php-ext-install pdo pdo_pgsql zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Install pnpm
RUN npm install -g pnpm

WORKDIR /app

# Copy project
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist || (cat /root/.composer/log/* 2>/dev/null || true; exit 1)

# Install frontend dependencies and build
RUN npm ci --ignore-scripts && npm run build

# Configure Laravel
RUN php artisan config:clear

# Start Laravel server (shell form so $PORT expands).
# Boot script migrates on every start and seeds demo data on first boot.
CMD ["sh", "/app/.docker/boot-render.sh"]