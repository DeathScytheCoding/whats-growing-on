# LinuxServer nginx image includes s6 and PUID/PGID mapping
# ghcr.io has the same image as lscr.io, which refuses builds on GitHub with too many requests
FROM ghcr.io/linuxserver/nginx:latest

# The base image already runs PHP-FPM on 127.0.0.1:9000, with pdo_sqlite and curl
RUN apk add --no-cache sqlite

# Custom site content, init scripts and services
COPY root/ /
RUN chmod +x /custom-cont-init.d/10-init /custom-cont-init.d/20-db-init /custom-services.d/daily-list

EXPOSE 80
