FROM nginx:alpine

RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/certs \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 365 -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,DNS:order-nginx" \
        -keyout /etc/nginx/certs/order.key -out /etc/nginx/certs/order.crt

COPY default.conf.template /etc/nginx/templates/default.conf.template
