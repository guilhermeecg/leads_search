FROM php:8.2-apache

RUN apt-get update && apt-get install -y \ 
    libzip-dev \ 
    unzip && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install pdo pdo_mysql mysqli

RUN a2enmod rewrite

COPY public /var/www/html
COPY src /var/www/src
