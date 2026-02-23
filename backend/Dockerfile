FROM php:7.1-apache

# Instalar extensões necessárias
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Ativar mod_rewrite (opcional mas útil)
RUN a2enmod rewrite

# Copia o código
COPY public /var/www/html
COPY src /var/www/src