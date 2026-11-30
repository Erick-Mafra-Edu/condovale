# Varredura OWASP ZAP

O workflow **Varredura OWASP ZAP** (`.github/workflows/security-zap.yml`) sobe a
mesma API descartável dos testes de carga (Apache + MySQL, `APP_ENV=production`,
`APP_DEBUG=false`), autentica como administrador e roda o plano `plan.yaml`
do Automation Framework do ZAP:

1. o `requestor` chama cada família de rotas da API com os parâmetros que as
   listagens aceitam (`search`, `sort`, `filters`, `filtersOr`, `filtersIn`,
   `attributes`, `relations`) e alguns corpos JSON de criação;
2. a varredura passiva confere cabeçalhos, cookies e vazamento de informação;
3. a varredura ativa ataca esses parâmetros e corpos (SQL Injection, XSS,
   injeção de comando, travessia de caminho e as demais regras da política
   padrão, com força média).

Ele roda manualmente (`workflow_dispatch`) e quando o plano ou o workflow
mudam na `main` ou na `desenv-laravel`. Os relatórios HTML, JSON e Markdown, o
log da aplicação e o plano ficam no artefato `security-zap-<run_id>`; o resumo,
com os alertas por risco e a contagem de erros que os ataques provocaram no
log, vai para o Job Summary.

## Por que não em produção

A hospedagem compartilhada recusa clientes automatizados: a conexão é
encerrada sem resposta, e um navegador recebe antes um desafio JavaScript
anti-robô (o cookie `__test`, ver `tools/verify-production.py`). Uma varredura
ativa ali também atingiria os outros sites do mesmo servidor. Por isso a
varredura roda somente no ambiente de desenvolvimento, construído a partir do
mesmo código que é publicado.

O que depende do servidor, e não do código, pode diferir em produção: o
cabeçalho `Server`, a versão do PHP e a terminação TLS são do Apache do host.
