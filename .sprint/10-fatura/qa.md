# QA — Fatura do pedido

## Rodada 1
Veredito: aberta

### Cumprido

- Critério 1: `CustomerLogoutTest` (cumprimento, botão e sessão) e `CustomerOrdersTest` — Sair fica no topo da conta, encerra só esta loja, e não aparece no menu, em Meus Dados, em Pedidos nem na ficha. A classe de logout falha num assert de lista de URI; o comportamento de Sair passou nos outros dois métodos.
- Critério 2: `CustomerOrdersTest` — a lista traz todos os pedidos desta pessoa, do mais novo ao mais antigo, e o vazio não oferece fatura.
- Critério 3: `CustomerOrdersTest` — o Início segue com no máximo cinco e a linha abre a ficha.
- Critério 4: `CustomerOrdersTest` e `OrderInvoiceTest` — a ficha é só leitura, cancelado abre, e pedido alheio, de outra loja, inexistente ou sem cliente não devolve PDF.
- Critério 5: `OrderInvoiceTest` — cliente e loja baixam o mesmo texto; quem não abre a ficha não baixa; pedido sem cliente só sai na loja.
- Critério 6: `OrderInvoiceTest` — `Fatura-{número}.pdf`, `application/pdf`, e duas baixadas não avançam o `TenantCounter`.
- Critério 7: `OrderInvoiceTest` — subtotal R$ 259,00 e entrega R$ 22,00 fecham em R$ 281,00; desconto de R$ 10,00 com taxa zero deixa o total R$ 10,00 abaixo. O texto está certo. O arranjo do topo não: nome, documento e endereço saem embaixo da logo.
- Critério 8: `OrderInvoiceTest` — 02:30 UTC em São Paulo cai no dia anterior; `scheduled_on` sai como o dia gravado.
- Critério 9: `OrderInvoiceTest` — nome, telefone e endereço são os do pedido; o documento novo sai na fatura seguinte.
- Critério 10: `CpfCnpjTest`, `StoreDocumentTest` e o E2E — documento válido grava e reabre mascarado; inválido não apaga o anterior; vazio apaga; a máscara mostra `390.533.447-05` e, no dígito seguinte, o formato de CNPJ.
- Telas: `E2E_SPRINT=.sprint/10-fatura bash -c 'cd src && npm run e2e -- sprint/10-fatura.spec.ts'` — 1 passed. Os seis PNG estão em `capturas/` e o gitignore os segura.

### Achados

- Código: `CustomerLogoutTest::test_store_header_profile_and_home_do_not_show_logout` espera quatro URIs de conta e a rota real inclui `{tenant}/conta/pedidos/{orderId}/fatura`. A prova da classe fica vermelha. Vira a T10.
- Código: em `src/app/Http/Controllers/CLAUDE.md`, `## Fatura` ficou no meio do webhook do Zaptria. O parágrafo de `instance.status_changed` saiu de baixo do título do webhook. Vira a T11.
- Código: no PDF, a logo fica sozinha e o nome, o documento e o endereço da loja descem em seguida. No exemplo, esses dados ficam na coluna à direita da logo. `invoices/order.blade.php` imprime a imagem e, abaixo, `store-name`. Vira a T12.
- Spec: nenhuma.
- Pergunta: nenhuma.

### Provas reexecutadas

- `docker compose exec app php artisan test --filter 'CpfCnpjTest|StoreDocumentTest|CustomerLogoutTest|CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest|OrderInvoiceTest'` — falhou. 1 failed, 82 passed (885 assertions). A falha é só `CustomerLogoutTest`.
- `E2E_SPRINT=.sprint/10-fatura bash -c 'cd src && npm run e2e -- sprint/10-fatura.spec.ts'` — passou. 1 passed.

## Rodada 2
Veredito: fechada

### Cumprido

- Os três achados da rodada 1 sumiram. `CustomerLogoutTest` lista a URI da fatura e passa. `instance.status_changed` está sob `## Webhook do Zaptria`. Com logo, nome, documento e endereço ficam na célula direita do cabeçalho.
- Critérios 1 a 10: a suíte abaixo cobre Sair, a lista, a ficha, o PDF, o fuso, o documento e a máscara. O cabeçalho com a logo à esquerda passou em `store details sit in the right cell of the logo header`.
- Telas: o E2E passou. Os seis PNG continuam em `capturas/` e o gitignore os segura.

### Achados

- Código: nenhum.
- Spec: nenhuma.
- Pergunta: nenhuma.

### Provas reexecutadas

- `docker compose exec app php artisan test --filter 'CpfCnpjTest|StoreDocumentTest|CustomerLogoutTest|CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest|OrderInvoiceTest'` — passou. 84 passed (930 assertions).
- `E2E_SPRINT=.sprint/10-fatura bash -c 'cd src && npm run e2e -- sprint/10-fatura.spec.ts'` — passou. 1 passed.
