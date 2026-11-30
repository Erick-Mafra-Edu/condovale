# Apresentação E2E

```sh
npm install
npx playwright install chromium
npm run demo:e2e
```

O Playwright inicia seu próprio Nuxt em `127.0.0.1:43179`, sempre com dados mock. Feche qualquer processo que esteja usando essa porta. Não precisa de backend ou credenciais reais.

A apresentação percorre morador, administrador, funcionários e síndico, com cursor visível, animação de clique, digitação gradual e pausas de 650 ms. O vídeo fica em `test-results/`; `npm run e2e:report` abre o relatório com as etapas e os anexos. Para executar sem janela: `npm run test:e2e`.

Para alterar a pausa no PowerShell:

```powershell
$env:E2E_DELAY_MS = '1200'
npm run demo:e2e
```

Use `0` para validar rapidamente (sem pausas ou atraso de digitação). O movimento do cursor continua visível.

O roteiro valida cadastro pessoal e tema, notificações, abertura e anexo de ocorrência, disponibilidade e reservas por horário/diária, cancelamento, usuários e senha temporária, permissões diretas, unidades, vínculos, tipos de ocorrência, análise e atribuição, aprovação de reserva, atualização e repasse de atendimento, conclusão, publicação de comunicados, filtros e exportação Excel/PDF de ocorrências, relatórios de reservas e auditoria, e logout.

A data do navegador fica em 17/09/2026 para combinar com os filtros e dados demonstrativos existentes. Os dados vivem na memória da página: não recarregue durante o roteiro. A imagem anexada é um PNG mínimo de teste.

Limites: não valida integração com API, entrega de senha, troca obrigatória de senha (não acionada pelos usuários mock), diálogo nativo de impressão ou todas as combinações de erro/permissão. Os downloads são verificados pela emissão e extensão, sem inspeção do conteúdo.
