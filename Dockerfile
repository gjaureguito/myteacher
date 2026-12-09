FROM node:22-bookworm-slim AS frontend
WORKDIR /app
RUN npm install --no-audit --no-fund --save-exact tailwindcss@4.3.5 @tailwindcss/cli@4.3.5
COPY frontend ./frontend
COPY public/index.php public/dashboard.php public/voice-test.php ./public/
RUN mkdir -p /app/dist && ./node_modules/.bin/tailwindcss -i ./frontend/myteacher.css -o ./dist/myteacher-ui.css --minify && test -s ./dist/myteacher-ui.css

FROM composer:2 AS twilio-dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts --no-plugins

FROM php:8.3-apache

# Extensiones que usa la aplicación; la imagen base no incluye cURL ni mbstring.
RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev \
 && docker-php-ext-install pdo_mysql opcache mbstring curl \
 && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers remoteip \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n  AllowOverride All\n  Require all granted\n</Directory>\nServerTokens Prod\nServerSignature Off\nServerName localhost\n' > /etc/apache2/conf-available/app.conf \
 && a2enconf app

COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh && chmod +x /usr/local/bin/start.sh

WORKDIR /var/www/html
COPY . .
COPY --from=twilio-dependencies /app/vendor ./vendor
COPY --from=frontend /app/dist/myteacher-ui.css ./public/assets/myteacher-ui.css
RUN chown -R www-data:www-data storage

CMD ["start.sh"]
