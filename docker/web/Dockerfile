FROM php:8.2-apache

RUN apt-get update \
  && apt-get install -y --no-install-recommends ca-certificates cups-client gzip iputils-ping python3 python3-requests tar wakeonlan \
  && rm -rf /var/lib/apt/lists/* \
  && docker-php-ext-install mysqli pdo pdo_mysql

RUN a2enmod rewrite proxy proxy_http proxy_wstunnel \
  && printf '<Directory /var/www/html>\n    AllowOverride All\n</Directory>\nProxyPass /ws ws://server:8081/\nProxyPassReverse /ws ws://server:8081/\n' > /etc/apache2/conf-available/homeserver-override.conf \
  && a2enconf homeserver-override

COPY tado /opt/homeserver/tado
COPY docker/web/entrypoint.sh /usr/local/bin/homeserver-web-entrypoint

RUN mkdir -p /var/lib/homeserver/tado /var/lib/homeserver/print-jobs /var/lib/homeserver/backups /var/lib/homeserver/firmware-build /var/lib/homeserver/arduino \
  && sed -i 's/\r$//' /usr/local/bin/homeserver-web-entrypoint \
  && chown -R www-data:www-data /var/lib/homeserver/tado /var/lib/homeserver/print-jobs /var/lib/homeserver/backups /var/lib/homeserver/firmware-build /var/lib/homeserver/arduino \
  && chmod +x /usr/local/bin/homeserver-web-entrypoint

ENV TADO_TOKEN_FILE=/var/lib/homeserver/tado/tokens.json

ENTRYPOINT ["homeserver-web-entrypoint"]
CMD ["apache2-foreground"]
