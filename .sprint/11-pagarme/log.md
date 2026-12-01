# Log — Gateway Pagar.me

## T1 — CPF de quem paga — tentativa 1
- Subagente: 243e215b-4f73-46e2-bd83-89cb3d246834
- Prova: `docker compose exec app php artisan test --filter ValidCpfTest`
- Resultado: passou
- Arquivos: `src/app/Rules/ValidCpf.php`, `src/tests/Unit/Rules/ValidCpfTest.php`, `src/app/Rules/CLAUDE.md`

PHPUnit: `Tests: 10 passed (17 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. O contrato de Rules está no `CLAUDE.md` local.

## T2 — CPF no pedido — tentativa 1
- Subagente: fca963bf-4e55-4556-a74c-5e2b3fbf93fe
- Prova: `docker compose exec app php artisan test --filter OrderCustomerDocumentTest`
- Resultado: passou
- Arquivos: `src/database/migrations/2026_12_01_120000_add_customer_document_to_orders.php`, `src/app/Models/Order.php`, `src/app/Services/OrderService.php`, `src/tests/Feature/Orders/OrderCustomerDocumentTest.php`, `src/app/Models/CLAUDE.md`, `src/app/Services/CLAUDE.md`

PHPUnit: `Tests: 5 passed (21 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Services ficou abaixo de 300 linhas.

## T3 — CPF nas fichas — tentativa 1
- Subagente: 270ed076-cb37-45cb-9ed8-e2540f99aa89
- Prova: `docker compose exec app php artisan test --filter 'OrderCustomerDocumentTest|OrderInvoiceTest'`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/admin/orders/show.blade.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/tests/Feature/Orders/OrderCustomerDocumentTest.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`, `src/resources/views/CLAUDE.md`, `src/app/Livewire/Admin/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`

PHPUnit: `Tests: 23 passed (337 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. As fichas documentam o CPF formatado; a fatura não imprime o número.

## T4 — Formas do Pagar.me — tentativa 1
- Subagente: 2c92ebca-195c-43a8-8c8c-96eef82dd72b
- Prova: `docker compose exec app php artisan test --filter 'PaymentMethodTest|ReconcilePaymentsCommandTest'`
- Resultado: passou
- Arquivos: `src/app/Enums/PaymentMethod.php`, `src/app/Console/Commands/ReconcilePayments.php`, `src/tests/Unit/Enums/PaymentMethodTest.php`, `src/tests/Feature/Payments/ReconcilePaymentsCommandTest.php`, `src/app/Enums/CLAUDE.md`

PHPUnit: `Tests: 39 passed (211 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. `isOnlinePix()` documentado como `mp_pix` e `pagarme_pix`.

## T5 — QR do Pix — tentativa 1
- Subagente: 007ba25c-18f7-4256-88da-23d36bbb82c4
- Prova: `docker compose exec app php artisan test --filter PixQrTest`
- Resultado: passou
- Arquivos: `src/app/Support/PixQr.php`, `src/tests/Unit/Support/PixQrTest.php`, `src/app/Support/CLAUDE.md`, `src/composer.json`, `src/composer.lock`

PHPUnit: `Tests: 6 passed (13 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Entrou `chillerlan/php-qrcode`. Vazio devolve null.

## T6 — Cobrança no Pagar.me — tentativa 1
- Subagente: 16099ffc-5867-4ba5-b160-1f8e2d0c6358
- Prova: `docker compose exec app php artisan test --filter PagarmeGatewayTest`
- Resultado: passou
- Arquivos: `src/app/Gateways/PagarmeGateway.php`, `src/app/Gateways/Pagarme/OrderStatusMapper.php`, `src/app/Gateways/PaymentGatewayManager.php`, `src/tests/Feature/Payments/PagarmeGatewayTest.php`, `src/app/Gateways/CLAUDE.md`, `src/app/Services/CLAUDE.md`, `CLAUDE.md`

PHPUnit: `Tests: 33 passed (142 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. O orquestrador gravou na raiz que o pagamento online é Mercado Pago e Pagar.me e que o prazo do Pix é o mesmo.

## T7 — Aviso e cancelamento — tentativa 1
- Subagente: 34e3dc10-5ba2-46b2-8b52-a29fc0d1a1b7
- Prova: `docker compose exec app php artisan test --filter PagarmeGatewayTest`
- Resultado: passou
- Arquivos: `src/app/Gateways/PagarmeGateway.php`, `src/tests/Feature/Payments/PagarmeGatewayTest.php`, `src/app/Gateways/CLAUDE.md`

PHPUnit: `Tests: 53 passed (253 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Basic `quitanda`, consulta `or_` e cancelamento da charge estão no contrato de Gateways.

## T8 — Pix vencido — tentativa 1
- Subagente: eaf26d8f-ee9d-488c-8991-6cecf73f7a72
- Prova: `docker compose exec app php artisan test --filter PagarmePixExpiryTest`
- Resultado: passou
- Arquivos: `src/tests/Feature/Payments/PagarmePixExpiryTest.php`

PHPUnit: `Tests: 6 passed (90 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. O enforcer que já existia alcançou o Pix do Pagar.me. Nenhum serviço mudou.

## T9 — CPF no checkout — tentativa 1
- Subagente: f1cee182-d0aa-4a10-9fd9-604cfb5411e8
- Prova: `docker compose exec app php artisan test --filter CheckoutCpfTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/app/Http/Controllers/TenantPaymentController.php`, `src/resources/js/cpf-mask.js`, `src/resources/js/app.js`, `src/tests/Feature/Checkout/CheckoutCpfTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/resources/js/CLAUDE.md`, `src/app/Http/Controllers/CLAUDE.md`

PHPUnit: `Tests: 7 passed (108 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. O campo é `customer_document`, com `data-cpf-mask`.

## T10 — Uma lista de métodos — tentativa 1
- Subagente: aa5a2f35-ff69-42d2-9c1e-6845dbb0ddf2
- Prova: `docker compose exec app php artisan test --filter 'PaymentSettingsMethodsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Resultado: falhou
- Arquivos: `src/app/Livewire/Admin/Tenant/PaymentSettings.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/resources/views/livewire/admin/tenant/partials/payment-method-row.blade.php`, `src/tests/Feature/Admin/PaymentSettingsMethodsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`

`PaymentSettingsMethodsTest` passou (8 testes). A prova falhou em `ShowcaseAndSettingsValidationMarkupTest::test_showcase_custom_products_group_shows_visible_feedback_for_a_nested_error`: `Expected: validation.uuid` / `To contain: selectedProducts.0`. Esse método não está no diff da tarefa. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`.

## T10 — Uma lista de métodos — tentativa 2
- Subagente: a001c43d-48e2-4753-b54c-790623651fa0
- Prova: `docker compose exec app php artisan test --filter 'PaymentSettingsMethodsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Resultado: passou
- Arquivos: `src/lang/pt_BR/validation.php`

PHPUnit: `Tests: 43 passed (728 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Faltava a linha `uuid` em `lang/pt_BR/validation.php`; com `:attribute`, o feedback volta a incluir `selectedProducts.0`. A lista de métodos da tentativa 1 permanece.

## T11 — Credencial do Pagar.me — tentativa 1
- Subagente: 51e0ba3f-2ef9-4207-af15-21cf9ba27ea2
- Prova: `docker compose exec app php artisan test --filter PaymentSettingsWriteOnlyCredentialsTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Admin/Tenant/PaymentSettings.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/tests/Feature/Admin/PaymentSettingsWriteOnlyCredentialsTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`

PHPUnit: `Tests: 39 passed (408 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. A badge da integração não diz «Não verificado». O CLAUDE.md de Admin/Tenant ficou em 129 linhas.

## T12 — Um checkout — tentativa 1
- Subagente: bf83b4a0-1e61-43e3-8364-e1235d57bc61
- Prova: `docker compose exec app php artisan test --filter CheckoutOnlinePaymentLivewireTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Payments/CheckoutOnlinePaymentLivewireTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`

PHPUnit: `Tests: 27 passed (143 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Os eventos `checkout-mp-*` seguem históricos, com `provider` e `flow`. O CLAUDE.md de Tenant ficou em 90 linhas.

## T13 — Cobrar sem guardar cartão — tentativa 1
- Subagente: b697a365-1627-4506-963f-05aa52d25411
- Prova: `docker compose exec app php artisan test --filter PagarmeCheckoutChargeTest`
- Resultado: passou
- Arquivos: `src/app/Http/Controllers/TenantPaymentController.php`, `src/tests/Feature/Payments/PagarmeCheckoutChargeTest.php`, `src/app/Http/Controllers/CLAUDE.md`

PHPUnit: `Tests: 6 passed (142 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. Corpo com número, validade ou CVV responde 422 e não chama o gateway. O CLAUDE.md de Controllers ficou em 90 linhas.

## T14 — Webhook do Pagar.me — tentativa 1
- Subagente: bb06a05f-2753-4c3e-b443-b5dd20af3840
- Prova: `docker compose exec app php artisan test --filter PagarmeWebhookTest`
- Resultado: passou
- Arquivos: `src/tests/Feature/Payments/PagarmeWebhookTest.php`

PHPUnit: `Tests: 5 passed (35 assertions)`. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`. O controller já autenticava antes de consultar. Nenhum contrato de pasta mudou.

## T15 — Telas da sprint — tentativa 1
- Subagente: 7f6e3957-c175-461f-8cef-8ea2ab83ddc8
- Prova: `E2E_SPRINT=.sprint/11-pagarme (cd src && npm run e2e -- sprint/11-pagarme.spec.ts)`
- Resultado: passou
- Arquivos: `src/e2e/sprint/11-pagarme.spec.ts`, `src/database/seeders/E2eSeeder.php`, `src/database/CLAUDE.md`

Playwright: `1 passed (2.5s)`. PNG: `metodos.png`, `integracoes.png`, `checkout.png`. O ignore de `capturas/` segurou os arquivos. HEAD permaneceu `f2fa5b0f1f78a5db5238bb1de7246c109697b811`.
