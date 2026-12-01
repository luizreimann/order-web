# Tarefas — Gateway Pagar.me
Status: aceita

Ordem: T1, T2, T3, T4, T5, T6, T7, T8, T9, T10, T11, T12, T13, T14, T15.

| Id | Depende de |
| --- | --- |
| T1 | nenhuma |
| T2 | T1 |
| T3 | T2 |
| T4 | nenhuma |
| T5 | nenhuma |
| T6 | T4, T5 |
| T7 | T6 |
| T8 | T7 |
| T9 | T1, T2 |
| T10 | T6 |
| T11 | T10 |
| T12 | T6, T9 |
| T13 | T6, T9 |
| T14 | T7 |
| T15 | T11, T12 |

Critérios da spec: 1 em T4 e T10. 2 em T10. 3 em T10. 4 em T11. 5 em T11. 6 em T1, T2, T3 e T9. 7 em T12 e T13. 8 em T12 e T13. 9 em T5, T6, T12 e T13. 10 em T13. 11 em T4 e T8. 12 em T7 e T14. 13 em T12.

Lacuna: nenhuma. A máscara dígito a dígito não roda no PHPUnit. O input `data-cpf-mask` é a T9. A T15 abre o checkout e vê o campo.

## T1 — CPF de quem paga
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Rules/ValidCpf.php`, `src/tests/Unit/Rules/ValidCpfTest.php`, `src/app/Rules/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter ValidCpfTest`
- Feito quando: `390.533.447-05` e `39053344705` passam; `111.111.111-11`, o CNPJ `27.776.980/0001-75` e texto que não é CPF não passam. `ValidCpfCnpj` continua aceitando CPF e CNPJ.

A rule delega a `CpfCnpj::canonical` e só aceita 11 dígitos. Vazio não chega nela. Não criar tela nem coluna.

## T2 — CPF no pedido
- Estado: feita
- Depende de: T1
- Arquivos: `src/database/migrations/`, `src/app/Models/Order.php`, `src/app/Services/OrderService.php`, `src/tests/Feature/Orders/OrderCustomerDocumentTest.php`, `src/app/Models/CLAUDE.md`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter OrderCustomerDocumentTest`
- Feito quando: o checkout que chama `createFromCart` grava `39053344705`; CNPJ, `111.111.111-11` e vazio não criam pedido; o documento da loja não preenche a coluna; pedido antigo fica null; outra loja não lê esse CPF.

Coluna `orders.customer_document`, 11 ou null, no `$fillable`. `createFromCart` grava o canônico de 11 dígitos ou lança em `customer_document` e desfaz a transação. Não ler `settings.store`. O `CLAUDE.md` de Services ganha a coluna e permanece abaixo de 300 linhas, senão o excedente vai para `services-claude-pt1.md`. Não criar a ficha nem o campo na tela.

## T3 — CPF nas fichas
- Estado: feita
- Depende de: T2
- Arquivos: `src/resources/views/livewire/admin/orders/show.blade.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/tests/Feature/Orders/OrderCustomerDocumentTest.php`, `src/tests/Feature/Invoices/OrderInvoiceTest.php`
- Prova: `docker compose exec app php artisan test --filter 'OrderCustomerDocumentTest|OrderInvoiceTest'`
- Feito quando: a ficha do pedido na loja e a ficha na conta mostram `390.533.447-05`; sem CPF a linha não aparece; a fatura não contém esse número. As fichas não editam o campo.

`CpfCnpj::format` na view. `OrderInvoice` não recebe a coluna. Não criar o campo do checkout.

## T4 — Formas do Pagar.me
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Enums/PaymentMethod.php`, `src/app/Console/Commands/ReconcilePayments.php`, `src/tests/Unit/Enums/PaymentMethodTest.php`, `src/tests/Feature/Payments/ReconcilePaymentsCommandTest.php`, `src/app/Enums/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'PaymentMethodTest|ReconcilePaymentsCommandTest'`
- Feito quando: `pagarme_pix` e `pagarme_credit_card` nascem desligados, com provider `pagarme` e os rótulos `PIX (Pagar.me)` e `Cartão de crédito (Pagar.me)`; `isMercadoPago()` continua só nos três `mp_*`; `isOnlinePix()` inclui `mp_pix` e `pagarme_pix`; `--pix-only` pega o Pix do Pagar.me e não pega o cartão dele nem o débito do Mercado Pago.

Não registrar o gateway e não criar tela. O comando deixa de comparar só `MP_PIX`.

## T5 — QR do Pix
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Support/PixQr.php`, `src/tests/Unit/Support/PixQrTest.php`, `src/app/Support/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter PixQrTest`
- Feito quando: o EMV vira um PNG em base64 que decodifica como imagem; string vazia não vira imagem.

Um único gerador. O modal do checkout não muda nesta tarefa. Uma linha na tabela do `CLAUDE.md` de Support.

## T6 — Cobrança no Pagar.me
- Estado: feita
- Depende de: T4, T5
- Arquivos: `src/app/Gateways/PagarmeGateway.php`, `src/app/Gateways/Pagarme/OrderStatusMapper.php`, `src/app/Gateways/PaymentGatewayManager.php`, `src/tests/Feature/Payments/PagarmeGatewayTest.php`, `src/app/Gateways/CLAUDE.md`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter PagarmeGatewayTest`
- Feito quando: `POST /orders` leva o CPF da coluna, o `total_cents` do pedido, `expires_in` de `PixExpiration` e parcela 1; o Pix devolve `qr_code` e `qr_code_base64`; cartão só segue com `card_token`, e número, validade ou CVV não geram HTTP; pago só com order e charge `paid`; contradição e status desconhecido ficam `in_process` e não pagam; `testConnection` é `GET /orders?page=1&size=1` e não cria order; a secret key não aparece no payload nem no log do teste.

`extend('pagarme', …)` no construtor do manager. Host `https://api.pagar.me/core/v5`, Basic com a secret key e senha vazia, timeout 30, TLS ligado. `Http::fake`. Não implementar webhook nem a tela. O subagente não edita o `CLAUDE.md` da raiz: o orquestrador, antes de marcar feita, acrescenta a frase de que o pagamento online é Mercado Pago e Pagar.me e o prazo do Pix é o mesmo para os dois. O `CLAUDE.md` de Services ganha essa frase do prazo e continua na regra das 300 linhas.

## T7 — Aviso e cancelamento
- Estado: feita
- Depende de: T6
- Arquivos: `src/app/Gateways/PagarmeGateway.php`, `src/tests/Feature/Payments/PagarmeGatewayTest.php`, `src/app/Gateways/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter PagarmeGatewayTest`
- Feito quando: o Basic com usuário `quitanda` e a senha gravada autentica; sem senha, fora de `local`/`testing`, recusa; `parseWebhook` devolve o id `or_` e, na charge, `data.order.id`; não devolve status; evento fora da lista é ignorado; `getPayment` lê `GET /orders/{id}`; 404 é pagamento ausente; cancelar a charge usa a chave `pix-expiry:{paymentId}` e distingue já cancelada, não cancelável e indisponível.

Id que não começa com `or_` não é consultado. O id `ch_…` fica em `meta`. Não criar a rota: ela já é `POST /webhooks/{gateway}/{tenantId}`.

## T8 — Pix vencido
- Estado: feita
- Depende de: T7
- Arquivos: `src/tests/Feature/Payments/PagarmePixExpiryTest.php`
- Prova: `docker compose exec app php artisan test --filter PagarmePixExpiryTest`
- Feito quando: Pix do Pagar.me vencido e ainda `pending` deixa de ser pagável só depois que o `GET` confirma; pago não é cancelado; falha de rede não muda o pedido; cartão do Pagar.me não vence por essa regra. O prazo lido é o de `PixWindow`, o mesmo do Pix que a loja já usa.

`Http::fake` no host do Pagar.me. Não alterar `MercadoPagoGateway`. O enforcer que já existe chama `CancelsPayments`.

## T9 — CPF no checkout
- Estado: feita
- Depende de: T1, T2
- Arquivos: `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/app/Http/Controllers/TenantPaymentController.php`, `src/resources/js/cpf-mask.js`, `src/resources/js/app.js`, `src/tests/Feature/Checkout/CheckoutCpfTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/resources/js/CLAUDE.md`, `src/app/Http/Controllers/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CheckoutCpfTest`
- Feito quando: todo pedido, manual ou Mercado Pago, exige CPF; `390.533.447-05` colado sem máscara conclui; `111.111.111-11`, CNPJ e vazio não criam pedido; o documento da loja não preenche o campo; quem entra na conta vê o CPF do pedido mais recente desta loja, pode trocar, e o pedido antigo não muda; outra loja não preenche; o input tem `data-cpf-mask`.

A máscara só formata, no `app.js`, e não vira CNPJ no 12º dígito. O `processPayment` usa a mesma rule. Não montar o cartão do Pagar.me nesta tarefa.

## T10 — Uma lista de métodos
- Estado: feita
- Depende de: T6
- Arquivos: `src/app/Livewire/Admin/Tenant/PaymentSettings.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/resources/views/livewire/admin/tenant/partials/payment-method-row.blade.php`, `src/tests/Feature/Admin/PaymentSettingsMethodsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'PaymentSettingsMethodsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Feito quando: a aba Métodos tem uma lista só, sem bloco separado e sem alerta de gateway faltando; a badge ao lado do nome é Manual, Mercado Pago ou Pagar.me; loja que já existia ganha as duas formas do Pagar.me desligadas; ligar, renomear, reordenar e a instrução seguem as regras atuais; gravar a lista não apaga `payment.mercadopago` nem `payment.pagarme`; quem não liga métodos não grava; a forma de gateway só aparece com public key e secret key, sem depender do teste; quem não vê segredo ainda vê a forma; apagar a secret key esconde e não apaga o que estava ligado, e gravar de novo devolve no mesmo lugar; a Prévia mostra só as ligadas, na ordem da lista, com o título Prévia.

Um `tbody[data-sortable]`. `isConfigured()` não consulta `manageIntegrations`. O teste de markup deixa de exigir dois `tbody`. Não criar o formulário da credencial do Pagar.me: a badge «Não verificado» sai na T11.

## T11 — Credencial do Pagar.me
- Estado: feita
- Depende de: T10
- Arquivos: `src/app/Livewire/Admin/Tenant/PaymentSettings.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/tests/Feature/Admin/PaymentSettingsWriteOnlyCredentialsTest.php`, `src/app/Livewire/Admin/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter PaymentSettingsWriteOnlyCredentialsTest`
- Feito quando: quem já vê a credencial do Mercado Pago grava a do Pagar.me ao lado, sem apagar a do Mercado Pago; secret key e senha do webhook mascaram, vazio preserva e há como apagar; quem só liga métodos não vê segredo; o teste não cria order, não cobra e não revela o segredo; a badge não diz «Não verificado» nos dois gateways; sem credencial diz «Não configurado»; com credencial gravada não há aviso de pendência; teste que passa mostra «Conectado» e o que falha mostra «Falha na conexão»; reabrir o componente não recoloca «Não verificado»; trocar ou apagar a credencial tira «Conectado» e «Falha na conexão». A URL do webhook só aparece em https público e o texto mostra o usuário `quitanda`.

Segredos são argumento do método, no gesto de `saveIntegrations`. Public key fica visível. Os cartões «Em breve» continuam.

## T12 — Um checkout
- Estado: feita
- Depende de: T6, T9
- Arquivos: `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Checkout/CheckoutOnlinePaymentLivewireTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CheckoutOnlinePaymentLivewireTest`
- Feito quando: com as duas credenciais e as formas ligadas, mais um manual, o checkout mostra cinco escolhas na ordem da lista, na mesma página; o débito do Mercado Pago continua; desligar um gateway não esconde o outro; sem credencial ou com a forma desligada, a forma não aparece; loja sem Pagar.me segue com manuais e Mercado Pago; o payload do cartão Pagar.me tem `provider` `pagarme` e `flow` `card`, e o do Pix tem `flow` `direct`; os eventos continuam `checkout-mp-init`, `checkout-mp-reset` e `checkout-mp-pay`; o script do Mercado Pago não carrega para o cartão do Pagar.me, e o `tokenizecard.js` não carrega para o Mercado Pago.

Não há segunda página nem ida para o Pagar.me. O Brick permanece no ramo `mercadopago`. Não cobrar de verdade: a cobrança é a T13.

## T13 — Cobrar sem guardar cartão
- Estado: feita
- Depende de: T6, T9
- Arquivos: `src/app/Http/Controllers/TenantPaymentController.php`, `src/tests/Feature/Payments/PagarmeCheckoutChargeTest.php`, `src/app/Http/Controllers/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter PagarmeCheckoutChargeTest`
- Feito quando: o Pix do Pagar.me usa o CPF e o total do pedido; pagar essa forma não chama o Mercado Pago; o pedido e o histórico dizem Pagar.me; número, validade ou CVV respondem 422 e não geram HTTP; recusa não marca o pedido como pago e a pessoa pode tentar de novo; repetir a cobrança já aceita não abre outro pedido nem cobra de novo.

`Http::fake`. O valor do navegador não altera `total_cents`. O token não entra em log nem em `payments.meta`.

## T14 — Webhook do Pagar.me
- Estado: feita
- Depende de: T7
- Arquivos: `src/tests/Feature/Payments/PagarmeWebhookTest.php`
- Prova: `docker compose exec app php artisan test --filter PagarmeWebhookTest`
- Feito quando: aviso de outra loja não muda o pedido; gateway que a loja não tem responde 404; o estado aplicado é o do `GET`, não o texto do aviso; reenvio não aplica de novo.

A rota já existe. Não consultar a API antes de autenticar.

## T15 — Telas da sprint
- Estado: feita
- Depende de: T11, T12
- Arquivos: `src/e2e/sprint/11-pagarme.spec.ts`, `src/database/seeders/E2eSeeder.php`
- Prova: `E2E_SPRINT=.sprint/11-pagarme (cd src && npm run e2e -- sprint/11-pagarme.spec.ts)`
- Feito quando: a aba Métodos mostra uma lista só, as badges e o título Prévia; a aba Integrações não mostra «Não verificado»; o checkout mostra o CPF e as formas do Mercado Pago e do Pagar.me na mesma página. Cada tela grava um PNG de página inteira em `E2E_CAPTURA`.

Copiar login, seed e bloqueio de rede do spec vizinho. A loja é a do `E2eSeeder`, com as duas formas do Pagar.me ligadas e a credencial de teste no mesmo bloco do Mercado Pago de E2E. Não pagar de verdade. Não usar `toHaveScreenshot` nem `e2e:update`. Sem `src/e2e/`, a prova falha e a tarefa fica bloqueada. `DatabaseSeeder` não chama `E2eSeeder`.
