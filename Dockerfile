# ==============================================
# Base Stage - Common setup for all environments
# ==============================================
FROM webdevops/php-nginx:8.3-alpine AS base

ENV WEB_DOCUMENT_ROOT=/var/www/html/public
ENV WEB_DOCUMENT_INDEX=index.php
ENV PHP_DATE_TIMEZONE=UTC
ENV PHP_MEMORY_LIMIT=512M
ENV PHP_POST_MAX_SIZE=50M
ENV PHP_UPLOAD_MAX_FILESIZE=50M

WORKDIR /var/www/html

RUN apk add --no-cache bash curl postgresql-client nodejs npm

COPY composer.json composer.lock ./
RUN composer install --optimize-autoloader --no-interaction --no-scripts

COPY package.json ./
RUN npm install

COPY . .


COPY docker-entrypoint.sh /usr/local/bin/
COPY docker-entrypoint.dev.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.dev.sh

RUN mkdir -p /var/www/html/storage/logs \
    && mkdir -p /var/www/html/storage/framework/cache \
    && mkdir -p /var/www/html/storage/framework/sessions \
    && mkdir -p /var/www/html/storage/framework/views \
    && mkdir -p /var/www/html/bootstrap/cache \
    && chown -R application:application /var/www/html \
    && chmod -R 755 /var/www/html/storage \
    && chmod -R 755 /var/www/html/bootstrap/cache

RUN git config --global --add safe.directory /var/www/html

RUN composer install --optimize-autoloader --no-interaction --no-scripts

EXPOSE 80

# ==============================================
# Development Stage
# ==============================================
FROM base AS development

# Copy development .env file
COPY .env.docker .env

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.dev.sh"]
CMD ["/opt/docker/bin/entrypoint.sh", "supervisord"]

# ==============================================
# Production Stage (Default)
# ==============================================
FROM base AS production

# No .env file - use environment variables from Dokploy
# Build frontend assets for production
RUN npm run build

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["/opt/docker/bin/entrypoint.sh", "supervisord"]
