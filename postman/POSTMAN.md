# Postman - Condominio API

## Importar a coleção

1. Abra o Postman.
2. Clique em `Import` e selecione o arquivo `condominio-api.postman_collection.json`.
3. Importe também o ambiente `condominio-api.postman_environment.json`.

## Configurar o ambiente

1. Selecione o ambiente `Condomínio API` no canto superior direito.
2. Confirme que `baseUrl` está definido para `http://localhost:8000` (ou a URL onde a API está a correr).
3. Deixe `token` vazio até fazer login.

## Usar a coleção

1. Execute a requisição `Login`.
2. Copie o valor `token` retornado pelo login.
3. Cole o token no valor da variável `token` do ambiente.
4. Faça as requisições seguintes com o token definido.

## Sequência recomendada

1. `Login`
2. `Criar Apartamento`
3. `Criar Proprietário`
4. `Gerar Quotas`
5. `Listar Quotas Pendentes`
6. `Pagar Quota`
7. `Convocar Assembleia`
8. `Votar na Assembleia`
9. `Resultados da Assembleia`
10. `Criar Ocorrência`

## Observações

- Use `feeId` e `assemblyId` nas variáveis de ambiente para facilitar os requests com parâmetros.
- Ajuste `apartment_id` nas body requests conforme o ID do apartamento criado.
