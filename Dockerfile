# ============================================================
# SIGEC — imagem da aplicação
# Base: imagem oficial do PHP com Apache (PHP 8.3)
# O código é montado por volume em ./src -> /var/www/html,
# por isso alterações ao código aparecem sem rebuild.
# ============================================================
FROM php:8.3-apache

# Extensões necessárias para MySQL e cálculos
RUN docker-php-ext-install -j"$(nproc)" pdo_mysql mysqli bcmath

# Reescrita de URL e cabeçalhos de segurança
RUN a2enmod rewrite headers \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Configuração de desenvolvimento (erros visíveis, timezone de Angola)
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-sigec.ini

WORKDIR /var/www/html

EXPOSE 80
