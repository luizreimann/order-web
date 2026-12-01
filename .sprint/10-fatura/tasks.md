# Tarefas — Fatura do pedido
Status: aceita

Ordem: T1, T2, T3, T4, T5, T6, T7, T8, T9, T10, T11, T12.

| Id | Depende de |
| --- | --- |
| T1 | nenhuma |
| T2 | T1 |
| T3 | nenhuma |
| T4 | T3 |
| T5 | T4 |
| T6 | T2 |
| T7 | T6 |
| T8 | T5, T6, T7 |
| T9 | T2, T3, T4, T5, T8 |
| T10 | nenhuma |
| T11 | nenhuma |
| T12 | nenhuma |

Critérios da spec: 1 em T3, T4, T5 e T9. 2 em T4 e T9. 3 em T4 e T9. 4 em T5, T8 e T9. 5 em T8 e T9. 6 em T8. 7 em T6 e T8. 8 em T6. 9 em T2 e T6. 10 em T1, T2 e T9.

Lacuna: nenhuma. A máscara enquanto a pessoa digita não roda no PHPUnit; quem confere o CPF até 11 dígitos e o CNPJ a partir do 12º é a T9.

## T1 — CPF e CNPJ
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Support/CpfCnpj.php`, `src/app/Rules/ValidCpfCnpj.php`, `src/tests/Unit/Support/CpfCnpjTest.php`, `src/app/Support/CLAUDE.md`, `src/app/Rules/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CpfCnpjTest`
- Feito quando: `390.533.447-05` e `27.776.980/0001-75` valem, também só com dígitos; `111.111.111-11`, `00.000.000/0000-00` e texto que não é documento não valem; o formatado reabre com a máscara; duas grafias do mesmo número têm o mesmo canônico.

A rule delega ao support e não trata vazio: quem chama usa `nullable`. Não criar tela. Uma linha em cada `CLAUDE.md`.

## T2 — Documento da loja
- Estado: feita
- Depende de: T1
- Arquivos: `src/app/Livewire/Admin/Tenant/StoreInfo.php`, `src/resources/views/livewire/admin/tenant/store-info.blade.php`, `src/resources/js/document-mask.js`, `src/resources/js/admin.js`, `src/tests/Feature/Admin/StoreDocumentTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`, `src/resources/js/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter StoreDocumentTest`
- Feito quando: Informações da Loja grava os dois documentos, também colados sem máscara, e reabre formatado; inválido não grava e não apaga o anterior; vazio apaga; outra loja não fica com esse documento; o input tem `data-document-mask`.

O valor gravado é o canônico, dentro de `settings.store`, junto das três chaves que o `save()` já escreve. Validação que falha não chama `data_set`. A máscara só formata, no padrão de `phone-mask.js`, e não entra em `app.js`. Digitar no navegador fica na T9.

## T3 — Sair da conta
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Livewire/Tenant/Account/Index.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/app/Services/CustomerAuthService.php`, `src/tests/Feature/Auth/CustomerLogoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CustomerLogoutTest`
- Feito quando: na conta, o cumprimento e o subtítulo ficam no topo do conteúdo e Sair é o botão secundário com contorno, à direita; o header da loja, Meus Dados e a home não têm Sair; Sair encerra o cliente desta loja, a conta deixa de abrir, os pedidos continuam, entrar de novo lista, e a outra loja e o admin seguem autenticados.

`logout()` usa o cliente do guard, zera o token e enfileira `deleteCookie()`. Não chama `session()->invalidate()`. O `CLAUDE.md` de Tenant Livewire substitui a frase que proíbe a tela de sair. O de Services também. Não criar a lista de pedidos.

## T4 — Pedidos na conta
- Estado: feita
- Depende de: T3
- Arquivos: `src/app/Livewire/Tenant/Account/Orders.php`, `src/resources/views/livewire/tenant/account/orders.blade.php`, `src/resources/views/livewire/tenant/account/menu.blade.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/resources/views/livewire/tenant/account/profile.blade.php`, `src/routes/web.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/routes/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest'`
- Feito quando: Pedidos lista todos os desta pessoa nesta loja, do mais novo ao mais antigo, com número, quando foi feito, status e total; a linha ainda não abre ficha porque a ficha é a T5; sem pedido, avisa e não oferece fatura; pedido de outra pessoa não aparece; Início segue com no máximo cinco e as colunas de hoje; Sair não está nessa lista; deslogado não abre a rota.

O menu Minha Conta passa a ser um partial com Início, Meus Dados e Pedidos, sem Sair. Rota `tenant.account.orders` no grupo que já tem `tenant.customer.auth`. Sem página e sem teto. Não criar a ficha nem o PDF.

## T5 — Ficha do pedido do cliente
- Estado: feita
- Depende de: T4
- Arquivos: `src/app/Livewire/Tenant/Account/OrderShow.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/resources/views/livewire/tenant/account/orders.blade.php`, `src/routes/web.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/routes/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest'`
- Feito quando: a linha do Início e a da lista abrem a ficha; a ficha mostra itens, valores, recebimento e observação quando existem, e não grava status, item, total nem pagamento; cancelado abre; pedido de outra pessoa, de outra loja, inexistente ou sem cliente é 404; deslogado não abre; Sair não está na ficha.

A busca é `forTenant` e `customer_id` do guard. Não usar `OrderPolicy`. Método conhecido usa `PaymentMethod::label()`; texto livre sai como gravado. Sem botão de fatura: o download é a T8.

## T6 — PDF com o pedido gravado
- Estado: feita
- Depende de: T2
- Arquivos: `src/composer.json`, `src/composer.lock`, `src/app/Services/OrderInvoice.php`, `src/resources/views/invoices/order.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Feito quando: o PDF traz título Fatura, nome da loja, documento se houver, endereço da loja se houver, cliente, número, data no fuso da loja, método, itens, observação se houver, subtotal, desconto se houver, taxa, total, tipo, dia combinado se houver e WhatsApp se houver; R$ 259,00 mais R$ 22,00 fecham em R$ 281,00; desconto de R$ 10,00 com taxa zero deixa o total R$ 10,00 abaixo do subtotal; 02:30 UTC em São Paulo cai no dia anterior; o dia combinado não muda; nome, telefone e endereço são os do pedido e o cadastro novo não os troca; trocar o documento muda o PDF seguinte; a lista longa passa de uma página e a seguinte repete o cabeçalho da tabela.

Ler o pedido e a loja. Não recalcular totais e não gravar arquivo. `TenantHelper::getFormattedAddress` não serve para o endereço da loja. Pacotes: `barryvdh/laravel-dompdf` e, em dev, `smalot/pdfparser`. Sem rota ainda. O `CLAUDE.md` de Services ganha o serviço, sem apagar a frase de logout da T3, e permanece abaixo de 300 linhas. Não gravar o `CLAUDE.md` da raiz.

## T7 — Logo no PDF
- Estado: feita
- Depende de: T6
- Arquivos: `docker/php/Dockerfile`, `.github/workflows/ci.yml`, `src/app/Services/OrderInvoice.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Feito quando: com logo no disco, o PDF traz a imagem; sem `logo_path` ou sem arquivo, não traz; o restante do PDF da T6 continua passando.

A extensão `gd` entra no Dockerfile (png, jpeg, webp) e na lista `extensions` do CI. Se o Dockerfile mudou, reconstruir o serviço `app` antes da prova (`docker compose build app && docker compose up -d app`). Não buscar a logo por HTTP.

## T8 — Baixar a fatura
- Estado: feita
- Depende de: T5, T6, T7
- Arquivos: `src/app/Http/Controllers/OrderInvoiceController.php`, `src/routes/web.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/resources/views/livewire/admin/orders/show.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/app/Http/Controllers/CLAUDE.md`, `src/routes/CLAUDE.md`, `src/app/Livewire/Admin/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'OrderInvoiceTest|CustomerOrdersTest|RouteMiddlewareAuditTest|CustomerAccountRoutesTest'`
- Feito quando: cliente e loja baixam o mesmo texto em `Fatura-{número}.pdf`; o número é o do pedido e duas baixadas não mexem no `TenantCounter`; quem não abre a ficha não baixa; pedido sem cliente só sai na loja; deslogado não recebe PDF; a ficha do cliente, que continua só leitura, e a ficha da loja mostram Baixar fatura.

As duas rotas ficam no grupo `{tenant:slug}`. A do cliente repete a busca da T5. A da loja repete `forTenant` e `authorize('view', $order)`. `Cache-Control: private, no-store`. Não gravar o `CLAUDE.md` da raiz: o orquestrador acrescenta a fatura na linha de Controllers da tabela de localização.

## T9 — Telas da sprint
- Estado: feita
- Depende de: T2, T3, T4, T5, T8
- Arquivos: `src/e2e/sprint/10-fatura.spec.ts`
- Prova: `E2E_SPRINT=.sprint/10-fatura (cd src && npm run e2e -- sprint/10-fatura.spec.ts)`
- Feito quando: a conta mostra o cumprimento no topo e Sair à direita; Pedidos e a ficha do cliente abrem; a ficha da loja mostra Baixar fatura; Informações da Loja aplica a máscara de CPF até 11 dígitos e a de CNPJ a partir do 12º; depois de Sair a conta não mostra mais o cliente. Cada tela grava PNG de página inteira em `.sprint/10-fatura/capturas/`.

Seguir a seção Frontend do contrato. Login do cliente copiado de `src/e2e/specs/storefront-js.spec.ts`. Login do admin e a regra do PNG copiados de `src/e2e/sprint/09-cupons.spec.ts`. Viewport desktop. Sem `toHaveScreenshot`. Sem `E2E_CAPTURA`, o spec falha. Não alterar PHP.

## T10 — Lista de rotas da conta
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/tests/Feature/Auth/CustomerLogoutTest.php`
- Prova: `docker compose exec app php artisan test --filter CustomerLogoutTest`
- Feito quando: a lista fechada de URIs `{tenant}/conta` inclui `{tenant}/conta/pedidos/{orderId}/fatura` e os três testes da classe passam. Sair continua ausente no header, na home, em Meus Dados e em Pedidos.

A rota da fatura entrou depois que o teste gravou quatro URIs. Não tire a checagem de Sair. Não mude o controller.

## T11 — Mapa do controller
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Http/Controllers/CLAUDE.md`
- Prova: `grep -n "instance.status_changed\|## Fatura\|## Webhook do Zaptria" src/app/Http/Controllers/CLAUDE.md && wc -l src/app/Http/Controllers/CLAUDE.md`
- Feito quando: o parágrafo de `instance.status_changed` fica de novo sob `## Webhook do Zaptria`, a frase da fatura fica sob `## Fatura`, e o arquivo tem no máximo 300 linhas.

Não apague a regra da fatura. A frase de Como Usar que diz «seção acima» para o Zaptria tem de continuar apontando para o webhook, não para a fatura. Não grave o `CLAUDE.md` da raiz.

## T12 — Cabeçalho da fatura
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/invoices/order.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Feito quando: com logo, o nome, o documento e o endereço da loja ficam na coluna à direita da logo, não embaixo dela. Sem logo, esses dados continuam no topo. Os valores e o restante do PDF da T6 e da T7 continuam passando.

O arranjo é o do exemplo: logo à esquerda, dados da loja à direita. Não mude o título, a tabela nem os totais.
