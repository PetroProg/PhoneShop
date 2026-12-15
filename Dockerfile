FROM docker.io/library/php:8.3-apache
WORKDIR /var/www/html
RUN docker-php-ext-install mysqli pdo pdo_mysql 
COPY --chown=www-data:www-data www/. .
EXPOSE 80
LABEL maintainer="Petro Maltsev" "petro.maltsev@eduvaud.ch"