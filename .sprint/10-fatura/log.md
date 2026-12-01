## T1 — CPF e CNPJ — tentativa 1
- Subagente: 01a22e4c-0eea-7d01-b6de-b55d3351c9f8
- Prova: `docker compose exec app php artisan test --filter CpfCnpjTest`
- Resultado: passou
- Arquivos: `src/app/Support/CpfCnpj.php`, `src/app/Rules/ValidCpfCnpj.php`, `src/tests/Unit/Support/CpfCnpjTest.php`, `src/app/Support/CLAUDE.md`, `src/app/Rules/CLAUDE.md`, `Claude.md`

A prova do orquestrador: 25 passed (112 assertions). `390.533.447-05` e `27.776.980/0001-75` compartilham o canônico e reabrem mascarados. `111.111.111-11`, `00.000.000/0000-00` e texto não viram canônico. A rule delega e deixa o vazio para quem chama. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz ganhou documento na linha de Rules.

## T2 — Documento da loja — tentativa 1
- Subagente: 01a22e55-dc45-7562-ba83-4fd5b2992407
- Prova: `docker compose exec app php artisan test --filter StoreDocumentTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Admin/Tenant/StoreInfo.php`, `src/resources/views/livewire/admin/tenant/store-info.blade.php`, `src/resources/js/document-mask.js`, `src/resources/js/admin.js`, `src/tests/Feature/Admin/StoreDocumentTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`, `src/resources/js/CLAUDE.md`

A prova do orquestrador: 14 passed (170 assertions). Canônico reabre mascarado, inválido não apaga o anterior, vazio grava null, outra loja não recebe o documento, o input tem a máscara e o bundle fica no admin. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz não precisou de frase nova.

## T3 — Sair da conta — tentativa 1
- Subagente: 01a22e61-e5c5-79f0-b848-d589b2af0e33
- Prova: `docker compose exec app php artisan test --filter CustomerLogoutTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Account/Index.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/tests/Feature/Auth/CustomerLogoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/app/Services/CLAUDE.md`

A prova do orquestrador: 3 passed (106 assertions). Cumprimento no topo com Sair em contorno; header, perfil e home sem Sair; o logout derruba só esta loja, o pedido continua e o admin segue. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. `CustomerAuthService.php` não precisou mudar. O mapa da raiz não precisou de frase nova.

## T4 — Pedidos na conta — tentativa 1
- Subagente: 01a22e73-b648-7630-8eb3-af3752eead86
- Prova: `docker compose exec app php artisan test --filter 'CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest'`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Account/Orders.php`, `src/resources/views/livewire/tenant/account/orders.blade.php`, `src/resources/views/livewire/tenant/account/menu.blade.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/resources/views/livewire/tenant/account/profile.blade.php`, `src/routes/web.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/tests/Feature/Auth/CustomerLogoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/routes/CLAUDE.md`

A prova do orquestrador: 20 passed (120 assertions). A lista traz todos os pedidos desta pessoa, o Início segue em cinco, vazio não oferece fatura, deslogado não abre. O menu ganhou Pedidos e o `CustomerLogoutTest` passou a esperar esse item, sem soltar o Sair. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz não precisou de frase nova.

## T5 — Ficha do pedido do cliente — tentativa 1
- Subagente: 01a22e7e-7b22-7611-86d5-5b742021d76e
- Prova: `docker compose exec app php artisan test --filter 'CustomerOrdersTest|CustomerAccountRoutesTest|RouteMiddlewareAuditTest'`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Account/OrderShow.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/resources/views/livewire/tenant/account/orders.blade.php`, `src/resources/views/livewire/tenant/account/menu.blade.php`, `src/routes/web.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/tests/Feature/Auth/CustomerLogoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/routes/CLAUDE.md`

A prova do orquestrador: 26 passed (238 assertions). A ficha mostra o pedido gravado e não escreve. Cancelado abre. Outra pessoa, outra loja, inexistente e sem cliente são 404. Deslogado não abre. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz não precisou de frase nova.

## T6 — PDF com o pedido gravado — tentativa 1
- Subagente: 01a22e95-23e9-7243-bf26-5a4f4a18b3cd
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Resultado: passou
- Arquivos: `src/composer.json`, `src/composer.lock`, `src/app/Services/OrderInvoice.php`, `src/resources/views/invoices/order.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `src/app/Services/CLAUDE.md`

A prova do orquestrador: 10 passed (130 assertions). R$ 259,00 mais R$ 22,00 fecham em R$ 281,00. Desconto de R$ 10,00 com taxa zero deixa o total R$ 10,00 abaixo. 02:30 UTC em São Paulo cai no dia anterior. O documento da loja muda a fatura seguinte. A lista longa repete o cabeçalho. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz não precisou de frase nova. A logo ficou para a T7.

## T7 — Logo no PDF — tentativa 1
- Subagente: 01a22ea6-4fbb-7561-bfb7-8fc78b2df47b
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Resultado: passou
- Arquivos: `src/app/Services/OrderInvoice.php`, `src/resources/views/invoices/order.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `docker/php/Dockerfile`, `.github/workflows/ci.yml`, `src/app/Services/CLAUDE.md`

A prova do orquestrador: 11 passed (146 assertions). Com logo no disco o PDF traz a imagem; sem arquivo, não traz. `php -m` lista `gd`. O CI ganhou `gd` na lista de extensões. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz não precisou de frase nova.

## T8 — Baixar a fatura — tentativa 1
- Subagente: 01a22eaf-6577-7d73-ae3c-d5695c1fb9d2
- Prova: `docker compose exec app php artisan test --filter 'OrderInvoiceTest|CustomerOrdersTest|RouteMiddlewareAuditTest|CustomerAccountRoutesTest'`
- Resultado: passou
- Arquivos: `src/app/Http/Controllers/OrderInvoiceController.php`, `src/routes/web.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/resources/views/livewire/admin/orders/show.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/app/Http/Controllers/CLAUDE.md`, `src/routes/CLAUDE.md`, `src/app/Livewire/Admin/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`, `Claude.md`

A prova do orquestrador: 41 passed (498 assertions). Cliente e loja baixam o mesmo texto sem avançar o contador. Quem não abre a ficha não recebe PDF. Pedido sem cliente só sai na loja. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou. O mapa da raiz ganhou a fatura na linha de Controllers.

## T9 — Telas da sprint — tentativa 1
- Subagente: 01a22ebd-bd25-79a1-864b-790584239ffe
- Prova: `E2E_SPRINT=.sprint/10-fatura (cd src && npm run e2e -- sprint/10-fatura.spec.ts)`
- Resultado: passou
- Arquivos: `src/e2e/sprint/10-fatura.spec.ts`

A prova do orquestrador: 1 passed. PNGs em `.sprint/10-fatura/capturas/`: `conta.png`, `pedidos.png`, `pedido.png`, `admin-pedido.png`, `documento.png`, `depois-de-sair.png`. O ignore de `capturas/` segurou os PNG. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou.

## T10 — Lista de rotas da conta — tentativa 1
- Subagente: 01a22ef5-c245-7a30-8e6e-814c9c70cdc2
- Prova: `docker compose exec app php artisan test --filter CustomerLogoutTest`
- Resultado: passou
- Arquivos: `src/tests/Feature/Auth/CustomerLogoutTest.php`

A prova do orquestrador: 3 passed (116 assertions). A lista de URIs inclui a fatura. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou.

## T11 — Mapa do controller — tentativa 1
- Subagente: 01a22ef6-6940-7440-bf98-d655c7084152
- Prova: `grep -n "instance.status_changed\|## Fatura\|## Webhook do Zaptria" src/app/Http/Controllers/CLAUDE.md && wc -l src/app/Http/Controllers/CLAUDE.md`
- Resultado: passou
- Arquivos: `src/app/Http/Controllers/CLAUDE.md`

A prova do orquestrador: `instance.status_changed` na linha 61, sob `## Webhook do Zaptria` (55). `## Fatura` na 63. 87 linhas. O Como Usar nomeia o webhook. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou.

## T12 — Cabeçalho da fatura — tentativa 1
- Subagente: 01a22ef7-c025-7ae0-8ec2-480570477fda
- Prova: `docker compose exec app php artisan test --filter OrderInvoiceTest`
- Resultado: passou
- Arquivos: `src/resources/views/invoices/order.blade.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`

A prova do orquestrador: 16 passed (289 assertions). Com logo, o nome da loja fica na célula direita da mesma linha da imagem. Sem logo, os dados continuam no topo. HEAD `3aee0df9dbfe350c9fd1d65ee84afde3e9d0523f` não mudou.
