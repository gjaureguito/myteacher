#!/bin/sh
set -e
# Railway asigna el puerto en $PORT; Apache tiene que escuchar ahí.
PORT="${PORT:-8080}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Evita el error "More than one MPM loaded" en algunos entornos
a2dismod -q mpm_event mpm_worker >/dev/null 2>&1 || true
a2enmod -q mpm_prefork >/dev/null 2>&1 || true
# Run the bounded voice supervisor in the existing application container.
# PHP independently checks the release gate and database identity.
if [ "${EMMA_ACCOUNT_PILOT:-0}" = "1" ]; then
    (
        while true; do
            rc=0
            php /var/www/html/scripts/voice-private-watchdog.php || rc=$?
            [ "$rc" -eq 78 ] && exit 0
            sleep 3
        done
    ) &
fi
exec apache2-foreground
