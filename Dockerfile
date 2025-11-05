# Usa uma imagem PHP que já inclui o servidor Apache
FROM php:8.2-apache

# Comando para instalar a extensão PDO MySQL
# O && rm -rf /var/lib/apt/lists/* é para manter o container pequeno
RUN docker-php-ext-install pdo_mysql \
    && docker-php-ext-enable pdo_mysql