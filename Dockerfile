# LinuxServer nginx image includes s6 and PUID/PGID mapping
FROM lscr.io/linuxserver/nginx:latest

# The base image already runs PHP-FPM on 127.0.0.1:9000, with pdo_sqlite and curl
RUN apk add --no-cache sqlite

# Custom site content and init scripts
COPY root/ /
RUN chmod +x /custom-cont-init.d/10-init /custom-cont-init.d/20-db-init

EXPOSE 80
