# Imagem oficial do PHP 8.2 que já vem com o servidor Apache
FROM php:8.6-apache

# Instala a extensão PDO do MySQL/MariaDB e liga o mod_rewrite (usado pelo .htaccess)
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite

# Permite que o .htaccess funcione na pasta da API
RUN printf '<Directory /var/www/html>\n    AllowOverride All\n</Directory>\n' \
        > /etc/apache2/conf-available/petcare.conf \
    && a2enconf petcare

# Usa a configuração de PRODUÇÃO do PHP (não mostra erros internos para quem chama a API)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# Copia o código da API para a pasta pública do Apache
COPY . /var/www/html/

# Versão da aplicação: o pipeline informa a versão real; aparece no /health
ARG APP_VERSION=dev
ENV APP_VERSION=${APP_VERSION}

# O Docker chama o /health a cada 10 s; 3 falhas seguidas = contêiner "unhealthy"
HEALTHCHECK --interval=10s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://localhost/health || exit 1

# A API escuta na porta 80 dentro do contêiner
EXPOSE 80