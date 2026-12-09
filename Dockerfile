FROM node:22-bookworm-slim AS frontend
WORKDIR /app
RUN npm install --no-audit --no-fund --save-exact tailwindcss@4.3.5 @tailwindcss/cli@4.3.5
COPY frontend ./frontend
COPY src/views ./src/views
RUN mkdir -p /app/dist && ./node_modules/.bin/tailwindcss -i ./frontend/myteacher-live.css -o ./dist/myteacher-live.css --minify && test -s ./dist/myteacher-live.css

FROM composer:2 AS twilio-dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-plugins

FROM php:8.3-apache

# Extensiones que usa la aplicación; la imagen base no incluye cURL ni mbstring.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev python3 python3-venv \
 && docker-php-ext-install pdo_mysql opcache mbstring curl \
 && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers remoteip \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n  AllowOverride All\n  Require all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\nServerName localhost\n' > /etc/apache2/conf-available/app.conf \
 && a2enconf app

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

COPY scripts/dialogue-sideband-requirements.txt /tmp/dialogue-sideband-requirements.txt
RUN python3 -m venv /opt/dialogue-voice && /opt/dialogue-voice/bin/pip install --no-cache-dir -r /tmp/dialogue-sideband-requirements.txt
WORKDIR /var/www/html
COPY . .
COPY --from=twilio-dependencies /app/vendor ./vendor
COPY --from=frontend /app/dist/myteacher-live.css ./public/assets/myteacher-live.css
RUN chown -R www-data:www-data storage

CMD ["start.sh"]
