# Runs the site on Vercel's Container Runtime (see vercel.json). The school server does not use this file.

FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions gd intl opcache pdo_pgsql zip \
    # Memory: re-encoding a 6000 x 6000 photo holds about 300 MB of pixels.
    && printf 'memory_limit=512M\nupload_max_filesize=6M\npost_max_size=8M\nexpose_php=Off\nopcache.validate_timestamps=0\n' > "$PHP_INI_DIR/conf.d/visions.ini"
WORKDIR /app

FROM base AS dependencies
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN mkdir -p bootstrap/cache storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views \
    && composer dump-autoload --no-dev --classmap-authoritative

FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
# Tailwind also reads class names from app/ and Laravel's pagination views.
COPY --from=dependencies /app /app
RUN npm run build

FROM base AS runtime
ENV PORT=80 APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr
COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile
# Settings arrive as environment variables when the container starts, so config and routes
# (Livewire's address depends on APP_KEY) must not be cached here.
RUN php artisan event:cache && php artisan view:cache \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy storage bootstrap/cache
USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
