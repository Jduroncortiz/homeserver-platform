FROM node:20-bookworm

RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    cups-client \
    iputils-ping \
    php-cli \
    php-mysql \
    python3 \
    python3-requests \
    supervisor \
    wakeonlan \
  && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY server/package*.json /app/server/
RUN npm --prefix /app/server ci --omit=dev

COPY . /app

RUN mkdir -p /var/lib/homeserver/tado /var/lib/homeserver/print-jobs /var/lib/homeserver/backups

ENV TADO_TOKEN_FILE=/var/lib/homeserver/tado/tokens.json
ENV AP_DB_HOST=mariadb \
  AP_DB_PORT=3306 \
  AP_DB_USER=esp32airco \
  AP_DB_PASSWORD=changeme \
  AP_DB_NAME=home \
  GH_DB_HOST=mariadb \
  GH_DB_PORT=3306 \
  GH_DB_USER=espuser \
  GH_DB_PASSWORD=changeme \
  GH_DB_NAME=greenhouse \
  EXP_DB_HOST=mariadb \
  EXP_DB_PORT=3306 \
  EXP_DB_USER=loggerexp \
  EXP_DB_PASSWORD=loggerexp \
  EXP_DB_NAME=logexp \
  DB_HOST=mariadb \
  DB_PORT=3306 \
  DB_USER=esp32airco \
  DB_PASSWORD=changeme \
  DB_NAME=home \
  WOL_NAS_MAC= \
  WOL_SERVER_MAC= \
  WOL_BROADCAST=192.168.0.255 \
  WOL_PORT=9

EXPOSE 80 8081 8090

CMD ["/usr/bin/supervisord", "-c", "/app/docker/all-in-one/supervisord.conf"]
