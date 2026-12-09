#!/bin/sh
# Arranque da API no Render. Corre em cada publicação e sempre que o serviço
# acorda (o plano grátis adormece ao fim de 15 minutos sem pedidos).
set -e

# Sem APP_KEY definida no Render, gera-se uma nova em cada arranque.
# Não há problema: os tokens do Sanctum são guardados com hash, não cifrados.
if [ -z "$APP_KEY" ]; then
  APP_KEY="$(php artisan key:generate --show)"
  export APP_KEY
fi

# O disco do plano grátis é temporário: a base de dados SQLite é criada de novo,
# com os dados de demonstração do DatabaseSeeder, em cada arranque.
touch database/database.sqlite
php artisan migrate:fresh --seed --force

# Guarda a configuração (com as variáveis de ambiente) num só ficheiro: mais rápido
php artisan config:cache

# O Render indica a porta na variável PORT
# --no-reload permite usar vários processos (PHP_CLI_SERVER_WORKERS): um pedido
# lento deixa de bloquear os outros
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}" --no-reload
