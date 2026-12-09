# Enunciado do Projeto - API de Condomínio

## Objetivo
Desenvolver uma API RESTful para gerir um condomínio, incluindo apartamentos, proprietários, quotas, assembleias e ocorrências.

## Requisitos funcionais

1. Autenticação
   - Login via email e password.
   - Geração de token de acesso usando Laravel Sanctum.
   - Todas as rotas de gestão apenas acessíveis com token.

2. Gestão de Apartamentos
   - Listar todos os apartamentos.
   - Criar novos apartamentos com número de porta e piso.

3. Gestão de Proprietários
   - Registar um novo proprietário.
   - Associar o proprietário a um apartamento existente.
   - Armazenar também a role do utilizador (`owner` ou `admin`).

4. Gestão de Quotas
   - Gerar quotas para todos os apartamentos para um mês/ano específico.
   - Cada quota deve ficar com status `pending` e `amount_paid` inicial em 0.
   - Listar apartamentos com quotas pendentes, mostrando total em dívida.
   - Registar pagamentos parciais ou totais de quotas.
   - Marcar a quota como `paid` quando o valor pago atingir o valor total.

5. Assembleias e Votações
   - Convocar novas assembleias com título, descrição e data.
   - Registar votos de proprietários usando o ID do apartamento.
   - Validar se o utilizador que vota é proprietário ou administrador.
   - Mostrar resultados da assembleia com verificação de quórum.

6. Ocorrências
   - Registar ocorrências associadas a um apartamento.
   - Guardar título, descrição e status (`open`, `in_progress`, `resolved`).

## Estrutura da API

### Rotas públicas
- `POST /api/login` - Autenticação e geração de token.

### Rotas protegidas (auth:sanctum)
- `GET /api/apartments`
- `POST /api/apartments`
- `POST /api/owners`
- `GET /api/fees/pending`
- `POST /api/fees`
- `POST /api/fees/{id}/pay`
- `POST /api/assemblies`
- `POST /api/assemblies/{id}/votes`
- `GET /api/assemblies/{id}/results`
- `POST /api/incidents`

## Atualizações realizadas
- Corrigido o processamento de pagamentos de quotas.
- Adicionados campos `status` e `amount_paid` à tabela `fees`.
- Ajustada a geração de quotas para criar status `pending` e valor `amount_paid = 0`.
- Corrigido relatório de morosidade para calcular dívida com base em `value` e `amount_paid`.
- Corrigida validação e criação de proprietários.
- Adicionadas relações `user`/`apartments` para facilitar associações.
- Registada a policy de assembleia no `AppServiceProvider`.

## Como testar
1. Executar `composer install`.
2. Copiar `.env.example` para `.env` e configurar a base de dados.
3. Executar `php artisan migrate --seed`.
4. Usar o `admin@condominio.pt` ou criar proprietários via `POST /api/owners`.
5. Efetuar login em `POST /api/login` e usar o token para as rotas protegidas.

## Critérios de avaliação
- Implementação de rotas RESTful.
- Validações corretas de entrada de dados.
- Autenticação com Sanctum.
- Funcionalidade de quotas com status e pagamento.
- Votação com controle de acesso e quórum.
- Documentação clara do enunciado.
