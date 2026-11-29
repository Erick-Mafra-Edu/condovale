# Testes E2E

Fluxos completos pela interface de produção, falando com a API real. Um
servidor PHP entrega o build do Nuxt e manda `/api` e `/up` para o Laravel,
na mesma origem, como faz o `.htaccess` da hospedagem (`router.php`). Nenhum
arquivo do `frontend/` é alterado: os testes usam o build gerado.

| ID | Fluxo | Perfis |
| --- | --- | --- |
| E2E-01 | Morador abre ocorrência e anexa imagem; síndico inicia a análise e encaminha; funcionário põe em andamento e finaliza; morador vê o histórico completo | morador, síndico, funcionário |
| E2E-02 | Morador escolhe área, dia e período na agenda, reserva e cancela | morador |
| E2E-03 | Administrador cadastra unidade e a encontra na auditoria; morador não vê a tela e a rota responde 403 | administrador, morador |

## Executar

A partir da raiz do repositório:

```sh
# 1. build do front no modo API, igual ao do deploy
cd frontend && npm ci && NUXT_PUBLIC_API_BASE=/api NUXT_PUBLIC_DATA_SOURCE=api npx nuxt generate && cd ..

# 2. dependências dos testes
cd e2e && npm ci
npx playwright install chromium   # fora do Windows; no Windows usa o Edge do sistema

# 3. execução
npx playwright test
npx playwright show-report        # relatório HTML com vídeo e trace de cada fluxo
```

O PHP e o `composer install` do `laravel/` precisam estar prontos, como para
rodar a suíte do back-end.

## Dados

Cada execução recria o banco SQLite `e2e/.data/e2e.sqlite` com os seeders do
projeto e entra com as contas de demonstração (`users.json`, senha `123456`).
O banco do desenvolvedor nunca é tocado: as variáveis do ambiente do teste
vencem o `laravel/.env` (`support/environment.ts`).

Sessão e cache ficam nesse mesmo banco. A limitação de login (cinco tentativas
por minuto por conta) vive no cache, e um cache em arquivo carregava a
contagem de uma execução para a seguinte.

As datas são calculadas a partir de hoje, para o resultado não depender do dia
em que o teste roda.

## CI

O workflow **Testes E2E** roda em todo pull request que mexe em `laravel/`,
`frontend/` ou `e2e/`, com o Chromium do Playwright, e publica o relatório, os
vídeos e os traces como artefato.
