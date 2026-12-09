# Imagem da API para publicar no Render (plano grátis, serviço Docker).
# O PHP 8.2 é a mesma versão usada em desenvolvimento (o composer.lock foi gerado com ela).
FROM php:8.2-cli

# git e unzip: o Composer precisa deles para descarregar as dependências.
# A imagem oficial do PHP já traz o pdo_sqlite e o mbstring.
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Primeiro só o composer.json/lock: se não mudarem, o Docker reaproveita esta camada.
# Instala também as dependências de desenvolvimento porque o config/scribe.php
# (documentação da API) usa classes do Scribe e o seeder pode usar o Faker.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize

ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_LOCALE=pt_PT \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite \
    PHP_CLI_SERVER_WORKERS=4

CMD ["sh", "docker/iniciar.sh"]
