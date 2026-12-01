# Plano — Gateway Pagar.me
Status: aceita
Spec: spec.md

## Onde

A cobrança continua em `PaymentService` e o status continua em `PaymentWebhookProcessor`. Nenhum dos dois ganha `instanceof` do gateway novo. O corpo do pedido Pagar.me é montado no gateway, com o total do pedido.

- `src/app/Enums/PaymentMethod.php` — dois cases: `pagarme_pix` e `pagarme_credit_card`. `provider()` devolve `pagarme`. `isOnlinePix()` passa a ser `mp_pix` e `pagarme_pix`. `isMercadoPago()` continua só nos três `mp_*`. Labels: `PIX (Pagar.me)` e `Cartão de crédito (Pagar.me)`. Nascem desligados em `defaultConfig()`. O `CLAUDE.md` de Enums troca a frase que limita `isOnlinePix()` a `mp_pix`.
- `src/app/Gateways/PagarmeGateway.php` e `src/app/Gateways/Pagarme/OrderStatusMapper.php` — Orders API v5 (`https://api.pagar.me/core/v5`), Basic com a secret key e senha vazia. O mesmo host vale para `sk_test_` e `sk_`. `PaymentGatewayManager` registra `extend('pagarme', …)` no construtor, ao lado de `mercadopago`. O `CLAUDE.md` de Gateways deixa de dizer que só o Mercado Pago está registrado e ganha o bloco `settings.payment.pagarme`.
- `src/app/Gateways/PaymentGatewayManager.php` — `providerFor()` já lê o `provider` do método. A normalização da tela passa a gravar `PaymentMethod::provider()`, não o binário Mercado Pago/manual.
- `src/app/Support/PixQr.php` — único lugar que transforma o EMV do Pix em PNG base64. O modal que já existe não ganha outro desenho. A tabela do `CLAUDE.md` de Support ganha a linha.
- `src/app/Rules/ValidCpf.php` — só CPF. Delega a `CpfCnpj::canonical` e recusa quando o canônico não tem 11 dígitos. CNPJ válido não passa. O `CLAUDE.md` de Rules ganha a linha. `ValidCpfCnpj` continua aceitando os dois, para o documento da loja.
- `src/app/Livewire/Admin/Tenant/PaymentSettings.php` e `payment-settings.blade.php`, com `partials/payment-method-row.blade.php` — uma lista, badge ao lado do nome, Prévia, credencial do Pagar.me no mesmo gesto write-only do Mercado Pago. O `CLAUDE.md` de Admin/Tenant descreve a lista única, o bloco `payment.pagarme` e a badge sem «Não verificado».
- `src/app/Livewire/Tenant/Checkout.php` e `checkout.blade.php` — a página continua uma. O payload do gateway traz `provider` e `flow`. O Brick fica no ramo `mercadopago`. O cartão do Pagar.me tokeniza no navegador, no mesmo trecho da página. Os eventos continuam `checkout-mp-init`, `checkout-mp-reset` e `checkout-mp-pay`: o nome é histórico e o payload vale para os dois. O `CLAUDE.md` de Tenant Livewire diz isso.
- `src/resources/js/cpf-mask.js` — só formata o input `data-cpf-mask` da loja. Importado por `app.js`. Não é o `document-mask.js` do admin, que aos 12 dígitos vira CNPJ. O `CLAUDE.md` de JS ganha a frase.
- `src/app/Services/OrderService.php` — `createFromCart` grava `customer_document` a partir do array de cliente, depois de `CpfCnpj`. Inválido não cria pedido. O `CLAUDE.md` de Services diz que o Pix dos dois gateways usa `PixExpiration` e `PixWindow`, e que o CPF do pedido é coluna. Se o arquivo passar de 300 linhas, o excedente vai para `services-claude-pt1.md`, como a manutenção dele manda.
- `src/app/Console/Commands/ReconcilePayments.php` — o filtro `--pix-only` deixa de comparar só `PaymentMethod::MP_PIX`. Entra todo método com `isOnlinePix()`.
- `src/app/Http/Controllers/TenantPaymentController.php` — continua só com `PaymentGatewayInterface`. Recusa corpo com número de cartão, validade ou CVV antes de chamar o gateway. O `CLAUDE.md` de Controllers ganha essa frase. A forma do JSON de Pix não muda: `point_of_interaction.transaction_data.qr_code` e `qr_code_base64`.
- `src/app/Models/Order.php` e a migration — coluna `customer_document`, 11 dígitos ou null. O `CLAUDE.md` de Models cita a coluna ao lado de `customer_name` e `customer_phone`.
- `src/resources/views/livewire/admin/orders/show.blade.php` e `src/resources/views/livewire/tenant/account/order-show.blade.php` — mostram o CPF formatado quando a coluna tem valor. Não editam. A fatura não recebe o campo.
- `src/database/seeders/E2eSeeder.php` — a loja do E2E ganha as duas formas do Pagar.me ligadas e a credencial de teste, no mesmo bloco em que o Mercado Pago de E2E já existe. `DatabaseSeeder` não chama esse seeder.

`MercadoPagoGateway::createPayment`, o débito, os cartões «Em breve» de Stripe e PagSeguro, `OrderInvoice` e a ficha de cliente do admin não são editados.

Quem grava o `CLAUDE.md` da raiz é o orquestrador, na tarefa que registra o gateway. Uma frase: o pagamento online é Mercado Pago e Pagar.me, e o prazo do Pix é o mesmo para os dois. O mapa de pastas não ganha linha.

## Dados

Migration: `orders.customer_document`, string nullable, 11. Sem backfill. Pedido antigo fica null. Entra no `$fillable` junto de `customer_name`. Não é JSON. A fatura não lê essa coluna.

`settings.payment.pagarme`, bloco inteiro no `save` da integração:

| Chave | Uso |
|---|---|
| `public_key` | checkout transparente, texto claro |
| `secret_key` | API, cifrada (`enc:`) |
| `webhook_password` | senha do Basic que o painel do Pagar.me envia, cifrada |

Chave irmã `payment.mercadopago` e `payment.methods` sobrevivem. Chave extra dentro de `pagarme` é descartada. `saveMethods()` continua escrevendo só `payment.methods`.

`isConfigured()` é public key preenchida e secret key decifrável. Não olha permissão nem o teste de conexão. A senha do webhook não liga método: sem ela, o webhook falha fechado, como no Mercado Pago.

O usuário do Basic é a constante `quitanda`, mostrada no passo a passo. Não é segredo e não entra no JSON.

`mpConnectionStatus` e o equivalente do Pagar.me continuam propriedade do componente, não coluna. Reabrir a tela zera os dois. Com credencial gravada e status vazio, a tela não desenha badge. Isso é o fim de «Não verificado».

`payments.gateway` grava `pagarme`. `gateway_payment_id` é o id da order (`or_` + alfanumérico). O id da charge (`ch_…`) fica em `meta`. Id que não é order não é consultado.

Invariantes da raiz que a mudança atravessa:

- Isolamento. Credencial, método e CPF são da loja do pedido. A pré-carga do CPF lê pedido do cliente desta loja, com o scope. Outra loja não vê.
- Dinheiro em centavos. O gateway envia `order.total_cents`. O navegador não manda o valor que vale.
- `settings` é o bloco inteiro. Plano não entra nesse JSON.
- Os três status não se misturam. O vocabulário do Pagar.me vira `GatewayPaymentStatus` no gateway. `parseWebhook` não devolve status.
- Segredo não é propriedade pública. O valor chega como argumento, como `saveIntegrations`.
- Cartão não é gravado. O servidor só aceita `card_token`.
- PostgreSQL segue como está. A coluna nova não tem CHECK além do tamanho.

## Fluxo

`ValidCpf` no checkout, no `placeOrder` manual e no `processPayment`. Vazio não chega na rule: o campo é `required`. `OrderService::createFromCart` chama `CpfCnpj::canonical` e só grava se o resultado tem 11 dígitos. CNPJ, `111.111.111-11` e texto que não é CPF lançam no campo `customer_document` e a transação não cria pedido. O documento em `settings.store` não é lido aqui.

A máscara, no input da loja: letra não entra, o 12º dígito não entra, `000.000.000-00`. Colar só números cai na mesma conta. O admin não usa esse script.

Quem entra na conta: o checkout busca o pedido mais recente desse `customer_id` nesta loja com `customer_document` preenchido e abre o campo com `CpfCnpj::format`. Trocar o campo não altera esse pedido. Visitante abre vazio. As duas fichas imprimem `format` quando a coluna tem 11 dígitos. Sem coluna, a linha não aparece.

Lista de métodos: um `tbody[data-sortable]`. Some o segundo bloco e o alerta «Mercado Pago não integrado». A badge da linha sai do `provider`: `manual` → Manual, `mercadopago` → Mercado Pago, `pagarme` → Pagar.me. Forma de gateway sem `isConfigured()` não é renderizada e não entra na Prévia. O array `payment.methods` guarda a linha no índice antigo. Reordenar mexe só nas linhas visíveis e reinsere as ocultas no índice que tinham. Apagar a secret key esconde a forma; gravar de novo a devolve nesse índice. `isConfigured()` não chama `manageIntegrations`. Quem não vê segredo continua sem a aba de credencial e ainda vê a forma, se a loja tem a secret key.

A Prévia lê as formas ligadas e configuradas, na ordem do array. O título do card é Prévia.

Integração do Pagar.me, ao lado da do Mercado Pago, copia o gesto: argumento do método, máscara `••••` + 4, vazio preserva, limpar grava null. Public key é visível. Testar chama `PagarmeGateway::testConnection`: `GET /orders?page=1&size=1`, timeout 30, TLS ligado. Não cria order. Exceção não vai para log nem flash. Sucesso põe «Conectado»; falha, «Falha na conexão»; sem credencial, «Não configurado» e o status de teste é descartado. Salvar ou apagar a credencial zera o status. Não existe ramo «Não verificado», nos dois gateways.

`WebhookUrl::for(APP_URL, 'pagarme', tenantId)` segue a regra que já anula localhost. O texto do painel manda criar o webhook em Configurações, ligar a autenticação, usuário `quitanda`, senha igual à gravada, eventos `order.paid`, `order.payment_failed`, `order.canceled`, `charge.paid`, `charge.pending`, `charge.payment_failed` e `charge.refunded`. A cobrança não envia `notification_url`.

Checkout. `enabledPaymentMethods()` já exige `isConfigured()` no online. A ordem é a do array. A página não ganha rota. `$isCard` continua `flow === 'card'`. O script do Mercado Pago carrega quando o método escolhido é dele. O `tokenizecard.js` do Pagar.me carrega quando o método escolhido é o cartão dele. Os dois não definem uma segunda página.

`checkoutPayload` do Pagar.me devolve `provider`, `publicKey`, `flow` (`direct` no Pix, `card` no crédito), `amount` em reais só para a tela, `processPaymentUrl` e os segundos de `PixExpiration` e `PixWindow`. Não devolve secret key.

Cartão: o navegador pede o token com a public key e posta `card_token`. Parcela vai 1 no corpo montado no servidor. `processPayment` responde 422 se o JSON trouxer número, validade ou CVV, e não chama a API. O gateway, se ainda assim receber esses campos, devolve falha sem HTTP. O token não entra em log, em `payments.meta` nem em propriedade pública.

Pix: `POST /orders`. `code` é o UUID do pedido (36, abaixo do teto 52). `items` saem das linhas do pedido, amount em centavos. `customer` leva nome, e-mail, `type` `individual`, `document` com os 11 dígitos da coluna e `phones` a partir de `customer_phone` (`Phone`, DDI 55, DDD e número). `payments[0].payment_method` é `pix`, `expires_in` é `PixExpiration::seconds()`. A resposta preenche `qr_code` com o EMV e `qr_code_base64` com o PNG de `PixQr`. O `#pixModal` que já lê esses dois campos mostra o copia-e-cola e a imagem. Não se baixa `qr_code_url`.

`OrderStatusMapper`: pago só se a order e a charge dizem `paid`. Contradição fica `in_process` com `note = conflict`. `failed` é recusa, não erro de transporte. Status fora da tabela fica `in_process` com `note = unknown` e não paga sozinho. O bruto fica em `meta`.

`validateWebhook` lê `Authorization` Basic. Usuário `quitanda` e senha igual à decifrada, com `hash_equals`. Sem senha, `WebhookSecurity` falha fechado fora de `local`/`testing`. `parseWebhook` devolve `WebhookEvent::payment` com o id `or_`. Em evento de charge, o id vem de `data.order.id`. Sem id de order, ou evento fora da lista, é `ignored`. Não lê status.

`getPayment` é `GET /orders/{id}` com a secret key da loja. `cancelPayment` cancela a charge guardada em `meta`, com chave estável `pix-expiry:{paymentId}`. Já cancelada, estado que a API recusa, rede e 5xx seguem os quatro resultados de `PaymentCancellation`. 404 da order é `paymentIsMissing()`. O enforcer que já existe não ganha ramo Pagar.me: o gateway implementa `CancelsPayments`, `ReportsMissingPayments` e `ValidatesPaymentIds`. Cartão não entra no filtro `isOnlinePix()`, então não vence por `PixWindow`.

Recusa marca a tentativa como o Mercado Pago já marca (`ChargeOutcome::failed`): pedido não fica pago. A pessoa tenta de novo. A chave repetida de uma tentativa já aceita continua no `PaymentService::begin`: devolve a tentativa, sem outro pedido e sem outro `charge()`. O CPF não entra no `checkoutKey`.

## Prova

HTTP do Pagar.me é `Http::fake`. Nenhum teste chama a rede.

- Métodos novos desligados, rename, ordem, instrução, e `saveMethods` sem mexer nos dois blocos de credencial: teste de `PaymentSettings`, estendendo `PaymentSettingsWriteOnlyCredentialsTest`.
- Uma lista, três badges, Prévia com as formas ligadas na ordem do array, título Prévia: o mesmo teste de markup. `ShowcaseAndSettingsValidationMarkupTest` deixa de exigir dois `tbody[data-sortable]`.
- Forma some sem secret key, volta no mesmo índice, e quem não tem `manageIntegrations` ainda a vê: teste de `PaymentSettings` com dois usuários.
- Credencial write-only, máscara, vazio preserva, limpar, teste sem `POST /orders` e sem o segredo na resposta: o teste write-only, com um caso Pagar.me.
- Badge sem o texto «Não verificado»; «Não configurado», «Conectado» e «Falha na conexão»; reabrir o componente não traz o texto: o mesmo teste, nos dois gateways.
- CPF `390.533.447-05` grava `39053344705` e a ficha formata. `111.111.111-11`, CNPJ `27.776.980/0001-75` e vazio não criam pedido, no manual e no online. Documento da loja não preenche. Pedido antigo null. Pré-carga só do cliente desta loja: teste de checkout e de `OrderService`. A fatura, no teste que já lê o PDF, não contém esse CPF.
- Checkout com as duas formas e o débito do Mercado Pago, cinco opções quando há um manual ligado, sumiço ao desligar: `CheckoutOnlinePaymentLivewireTest`.
- Pix preenche `qr_code` e `qr_code_base64`, `document` é o da coluna, amount é `total_cents`, parcela 1, sem número de cartão no corpo: `PagarmeGatewayTest`.
- Recusa não paga; repetir a tentativa aceita não cria outro pedido: o teste do gateway mais o fluxo que já cobre `PaymentService::begin`.
- Pix vencido deixa de ser pagável só depois do `GET`; pago não cancela; cartão não entra no `--pix-only`: `PixExpiryTest` com `Http::fake` no host do Pagar.me, e `ReconcilePaymentsCommandTest`.
- Webhook de outra loja 401; gateway desconhecido 404; status aplicado é o do `GET`, não o do corpo: teste no formato de `WebhookIdempotencyTest`, com `pagarme`.
- Loja sem o bloco `pagarme` não mostra as formas e o Mercado Pago segue: o teste de checkout já citado.

E2E da sprint, porque a aba de pagamentos e o checkout mudam de tela:

`E2E_SPRINT=.sprint/11-pagarme (cd src && npm run e2e -- sprint/11-pagarme.spec.ts)`

O spec fica em `src/e2e/sprint/11-pagarme.spec.ts`. Afirma a lista única, as badges, o título Prévia, o campo CPF e as formas dos dois gateways na mesma página de checkout. Cada tela grava PNG em `E2E_CAPTURA`. Não paga de verdade e não usa `toHaveScreenshot`.

Lacuna: nenhuma. O E2E não cobra; a cobrança, a recusa, o webhook e o Pix vencido ficam no PHPUnit com `Http::fake`.

## Fora deste plano

- Boleto, cartão de débito, voucher e parcelamento no Pagar.me.
- Página hospedada do Pagar.me, ou mandar a pessoa sair da loja para concluir.
- Outro gateway além do Pagar.me. O checkout fica uma página só; esta sprint não registra o próximo.
- Mudar `MercadoPagoGateway::createPayment`. O débito continua. A tela de pagamentos muda na lista, na Prévia e na badge.
- Tirar os cartões «Em breve» de Stripe e PagSeguro.
- Fazer o manual passar por gateway, mudar a ficha que marca pago sem gateway, ou imprimir o CPF de quem paga na fatura.
- Campo de CPF na ficha do cliente no admin, ou aceitar CNPJ de quem paga.
- Split, assinatura, marketplace e painel de antifraude.
- Taxa do gateway na tela, ou repasse no total.
- Renomear `services.mercadopago.pix_expiration` e `pix_window`. Os dois gateways leem essas chaves como estão.
