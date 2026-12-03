FROM nginx:alpine

RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/certs \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,DNS:search-nginx" \
        -keyout /etc/nginx/certs/search.key -out /etc/nginx/certs/search.crt

COPY default.conf.template /etc/nginx/templates/default.conf.template
