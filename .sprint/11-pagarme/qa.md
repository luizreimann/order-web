# QA — Gateway Pagar.me

## Rodada 1
- Veredito: fechada
- Provas reexecutadas: `docker compose exec app php artisan test --filter ValidCpfTest` (10 passed, 17 assertions); `docker compose exec app php artisan test --filter OrderCustomerDocumentTest` (7 passed, 43 assertions); `docker compose exec app php artisan test --filter 'OrderCustomerDocumentTest|OrderInvoiceTest'` (23 passed, 337 assertions); `docker compose exec app php artisan test --filter 'PaymentMethodTest|ReconcilePaymentsCommandTest'` (39 passed, 211 assertions); `docker compose exec app php artisan test --filter PixQrTest` (6 passed, 13 assertions); `docker compose exec app php artisan test --filter PagarmeGatewayTest` (53 passed, 253 assertions); `docker compose exec app php artisan test --filter PagarmePixExpiryTest` (6 passed, 90 assertions); `docker compose exec app php artisan test --filter CheckoutCpfTest` (7 passed, 108 assertions); `docker compose exec app php artisan test --filter 'PaymentSettingsMethodsTest|ShowcaseAndSettingsValidationMarkupTest'` (43 passed, 802 assertions); `docker compose exec app php artisan test --filter PaymentSettingsWriteOnlyCredentialsTest` (39 passed, 408 assertions); `docker compose exec app php artisan test --filter CheckoutOnlinePaymentLivewireTest` (27 passed, 143 assertions); `docker compose exec app php artisan test --filter PagarmeCheckoutChargeTest` (6 passed, 142 assertions); `docker compose exec app php artisan test --filter PagarmeWebhookTest` (5 passed, 35 assertions); `E2E_SPRINT=.sprint/11-pagarme (cd src && npm run e2e -- sprint/11-pagarme.spec.ts)` (1 passed, 2.8s). PNG: `metodos.png`, `integracoes.png`, `checkout.png`.

### Achados
- Código: nenhum. Os 13 critérios da spec passaram nas provas acima. Os `CLAUDE.md` das pastas que o plano cita, e o da raiz, trazem o contrato novo.
- Spec: nenhum.
- Dispensa: nenhum.
