# One image for the whole app: Apache serves the built frontend
# and routes /api to the PHP backend. SQLite lives in backend/data.

FROM node:24-alpine AS frontend
WORKDIR /app
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
RUN npm run build

FROM php:8.4-apache

ENV PORT=8080 \
    DB_PATH=/var/www/backend/data/catalog.sqlite

RUN a2enmod rewrite headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php = Off\n' > "$PHP_INI_DIR/conf.d/app.ini" \
    && sed -i 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-app.conf

COPY docker/vhost.conf /etc/apache2/sites-available/000-default.conf
COPY backend/ /var/www/backend/
COPY --from=frontend /app/dist/ /var/www/html/

RUN php /var/www/backend/bin/migrate.php --fresh \
    && chown -R www-data:www-data /var/www/backend/data

HEALTHCHECK --interval=30s --timeout=3s CMD php -r "exit(@file_get_contents('http://127.0.0.1:' . getenv('PORT') . '/api/health') ? 0 : 1);"
