FROM nginx:alpine

RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/certs \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,DNS:analytics-nginx" \
        -keyout /etc/nginx/certs/analytics.key -out /etc/nginx/certs/analytics.crt

COPY default.conf.template /etc/nginx/templates/default.conf.template
