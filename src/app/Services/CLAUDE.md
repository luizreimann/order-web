# Services

Cobre o fechamento do pedido (`CartService`, `OrderService`, `FulfillmentService`, `FulfillmentQuote`), o pagamento online (`PaymentService`, `PaymentWebhookProcessor`, `PaymentReconciler`, `PixExpiryEnforcer`), o login do cliente (`CustomerAuthService`, `CustomerLoginCodeService`), o aviso de status e a mensagem da ficha (`WhatsAppNotifier`), a janela, o calendário e a vaga de agendamento (`SchedulingService`) e o cupom (`CouponService`). O Mercado Pago e o Pagar.me em si estão em `src/app/Gateways/CLAUDE.md`. A vitrine que chama o carrinho está em `src/app/Livewire/Tenant/CLAUDE.md`. `ZaptriaClient` é o único HTTP ao Zaptria, com timeout de 15 segundos; a credencial fica em `services.zaptria` e não entra em `tenants.settings`. A fatura (`OrderInvoice`) imprime as colunas do pedido; não recalcula.

Livewire e controller chamam estes serviços. Preço, taxa, mínimo, estoque e desconto não se decidem em propriedade pública de componente: o cliente edita esse estado.

## Carrinho

`CartService` é a única leitura e escrita do carrinho (ARC-008).

A sessão guarda `cart.{tenant_id}`: lista de `{product_id, qty}`. Códigos aplicados ficam à parte, em `cart.coupons.{tenant_id}`, em maiúsculas e na ordem em que a pessoa aplicou. Preço, nome e estoque vêm do banco em `resolveLines()`. Entram produto da loja, ativo e não excluído. O resto é descartado, sem preço.

`sanitize()` exige `product_id` UUID e `qty` >= 1. `count()` conta linhas válidas, não a soma das quantidades. `decrement()` para em 1; sair da linha é `remove()`. `clear()` esquece as duas chaves.

`add` / `increment` recusam passar de `availableQuantity()` quando `track_inventory` está ligado (`CartStockLimitException`). Sem controle, não há teto. Essa checagem é da sessão, sem lock. A venda é o `OrderService`.

`totalCents()` hoje é o subtotal. Frete e desconto não entram no carrinho. Quem for cobrar soma pela cotação, no pedido. `applyCoupon` e `removeCoupon` só mudam `cart.coupons.{tenant_id}`. `coupons()` é a leitura do carrinho e do checkout, a mesma chave. Recusado não entra. Sem recebimento, a cotação é entrega com taxa maior que zero. O telefone é o argumento de `applyCoupon`, ou null. O uso conta pedido não cancelado, e o daquele telefone quando ele foi passado, sem `lockForUpdate`.

## Cotação (`tenants.settings`)

`FulfillmentService` lê o JSON. Sem chave, a loja só retira, sem taxa e sem mínimo. Valores negativos viram 0. O teto de 100 bairros (`MAX_REGIONS`) é aplicado no Livewire `Admin/Tenant/DeliverySettings`, não dentro de `quote()`.

| Chave | Padrão | Efeito |
|---|---|---|
| `pickup.enabled` | `true` | retirada disponível |
| `pickup.fee_cents` | `0` | taxa de retirada |
| `delivery.enabled` | `false` | entrega disponível |
| `delivery.minimum_order_cents` | `0` | mínimo sobre o subtotal, nos dois tipos |
| `delivery.default_fee_cents` | `0` | taxa de entrega quando não há bairro ativo |
| `delivery.free_delivery_above_cents` | `0` | `0` desliga; senão zera a taxa de entrega |
| `delivery.estimated_time_minutes` | ausente | só na cotação de entrega, se > 0 |
| `delivery.regions[]` | `[]` | `id`, `name`, `fee_cents`, `active` (padrão `true`) |

Os dois desligados caem em retirada. O tipo padrão é o primeiro de `availableTypes()` (retirada, se existir). Tipo vazio usa o padrão. Tipo desconhecido ou desligado lança `FulfillmentException` no campo `fulfillment_type`.

`quote($tenant, $subtotalCents, $type, $regionId)` devolve um `FulfillmentQuote` imutável. `fee_kind`:

| Situação | `fee_kind` |
|---|---|
| retirada sem taxa | `none` |
| retirada com taxa | `pickup` |
| entrega com bairro ativo escolhido | `region` |
| entrega sem bairro ativo | `default` |
| subtotal atingiu o frete grátis | `free` (taxa 0; bairro escolhido continua no snapshot) |

Com bairro ativo, `region_id` fora da lista lança no campo `region_id`. Região sem `id` string ou sem nome é ignorada. A lista volta em ordem alfabética do nome.

O mínimo incide no subtotal, antes da taxa, para retirada e para entrega. A chave mora debaixo de `delivery` mesmo quando o pedido é retirada. `meetsMinimum()` é `shortfallCents === 0`. `totalCents($subtotal)` soma a taxa. O snapshot gravado em `orders.meta.fulfillment` é `snapshot()`.

Endereço só na entrega, por `validateAddress()`. Rua 3–160, complemento até 160, cidade obrigatória até 100, UF com 2 letras. CEP vazio passa; se vier, são 8 dígitos e grava `00000-000`. Erros voltam todos de uma vez, na chave da coluna (`address_line1`, …).

## Janela de agendamento (`tenants.settings.scheduling`)

`SchedulingService::window($tenant, $products)` é a conta da data. Lista vazia usa só a loja. Não olha checkout, folga, dia da semana nem vaga. `scheduling.enabled` não muda esta conta.

| Chave | Ausente | Faixa |
|---|---|---|
| `scheduling.min_days` | `0` | 0–365 |
| `scheduling.max_days` | `30` | 0–365 |

O que não é inteiro conta como ausente. Fora de 0–365 entra no limite. `max_days` 0 não é ilimitado: a última é hoje, que nunca entra, então não há data.

Fuso: `business_hours.timezone`, default `America/Sao_Paulo`, mesmo com o horário desligado. Timezone inválido cai no default. Hoje é o começo do dia nesse fuso.

`timezone()` é público; o cupom e a fatura só leem.

`min_days_notice` null no produto usa `scheduling.min_days`. 0 substitui a loja. O carrinho fica com a maior. Primeira candidata = hoje + antecedência + 1 dia de calendário. Última = hoje + `scheduling.max_days`. A contagem não pula dia sem entrega nem folga. Candidata depois da última: `has_day` falso e `candidate` e `last` null. O retorno também traz `notice_days`.

## Calendário (`SchedulingService::calendar`)

`calendar($tenant, $products)` monta o que a tela pinta. Não há parâmetro de entrega ou retirada: os dois tipos usam o mesmo calendário. A antecedência é a de `window()`; a candidata não se move se cair em folga ou em dia sem opção. `scheduling.enabled`, o expediente e a pausa da vitrine não entram. A vaga entra sem lock: a tela pode estar um instante atrasada. A contagem é `Order` da loja, com aquele `scheduled_on` e `status` diferente de `cancelled`. Pedido sem dia não conta. Não é SQL cru e não usa `withoutTenantScope()`.

Sem candidata, `first_month` e `last_month` são null, `month_names` e `days` vêm vazios. Com candidata, o mapa vai do dia 1 do mês dela até o último dia do mês de `last`. Não há mês anterior nem posterior.

```text
week_starts_on: sunday
locale: pt
month_names: Y-m => janeiro … dezembro, só dos meses visíveis
first_month: Y-m ou null
last_month: Y-m ou null
days: Y-m-d => {state: open|disabled, reason: null|off|full|no_option|weekday|window}
```

`reason` é null só quando `state` é `open`. Um motivo só, nesta ordem: folga (`off`), lotado (`full`), dia marcado sem nenhum item em `options` (`no_option`), dia desmarcado (`weekday`), antes da candidata ou depois da última (`window`). Folga é a data `Y-m-d` exata de `off_days`, ganha de lotado e não se repete no ano seguinte. `weekdays.{dia}.capacity` null não limita. `0`, ou a contagem desse dia maior ou igual ao limite, é `full`. Cada data tem a própria contagem. Um pedido ocupa uma vaga; entrega e retirada dividem; a quantidade de itens não conta. As chaves dos dias são `sunday` … `saturday`, as mesmas de `business_hours.schedule`. Dia ausente nasce marcado e sem horário. Um item na lista já é opção; o fim do intervalo não é validado aqui e não há grade de horário. O primeiro `open` é o próximo dia válido, para a frente.

## Confirmar no pedido

`confirm($tenant, $products, $schedule)` é a regra. `createFromCart` só chama, dentro da transação. Reusa `window()` e o mesmo dia de `calendar()`, sem tratar lotado como dia fechado antes do lock. Entrega e retirada são iguais.

`scheduling.enabled` true liga. Bloco ausente ou qualquer outro valor devolve null.

Ligado, sem `date` em `Y-m-d`, ou com o dia fechado (folga, sem opção, dia desmarcado, fora da janela, inclusive a antecedência do carrinho), lança `SchedulingException` no campo `scheduled_on`. A opção tem de ser exatamente um item de `weekdays` daquele dia (`kind` `time` ou `range`, `start`, `end`). No horário, `end` é null. Senão o campo é `schedule_option`. O `label` do cliente não entra.

Com dia e opção válidos, trava `pg_advisory_xact_lock(hashtext('order-schedule'), hashtext(tenantId|data))` via `DB::select` com binding e conta de novo. Sem vaga, `SchedulingException` no campo `scheduled_on` e nada é gravado. `capacity` null não recusa. O lock não fica num método que o calendário chama: fora de transação ele cairia no fim da sentença. Esse `SELECT` está na lista fechada de `TenantIsolationAuditTest` porque segura o buraco da vaga, o dia ainda sem linha. A contagem continua no `Order`.

O rótulo gravado é `10:00` ou `14:00–16:00` (travessão). O retorno leva `scheduled_on`, `scheduled_for` (início da opção no fuso da loja) e o snapshot `date` + `option` (`kind`, `start`, `end`, `label`).

## Gravar o pedido

`OrderService::createFromCart` é uma transação. Qualquer exceção desfaz cliente, estoque, número e pedido.

Ordem: resolver linhas, cotar, mínimo, endereço, agendamento, cupom, aí sim cliente, baixa de estoque, `Order::create`, itens e `order_coupons`. Carrinho vazio (`EmptyCartException`) e cotação inválida saem antes de escrever.

`createFromCart` confirma o dia antes do cliente e do estoque. Desligado, grava `scheduled_on` null e não cria `meta.scheduling`, mesmo que o cliente mande data. Ligado, `SchedulingException` sobe da transação e desfaz o que ela escreveu. O snapshot fica em `meta.scheduling`, irmão de `payment` e `fulfillment`.

Os códigos entram num argumento. O chamador leu `CartService`. O serviço não lê cupom do array de cliente. Depois do agendamento e antes do cliente, `CouponService::quote` recalcula. Código recusado lança `CouponException` e nada fica gravado. Sem cupom, `discount_cents` nasce 0 e a taxa é a da cotação. Com cupom, `discount_cents` é a soma e `delivery_fee_cents` é a taxa já com frete grátis, que pode ser menor que a cotação. `meta.fulfillment` continua o snapshot da cotação da loja, antes do cupom.

O lock do cupom é `lockForUpdate()` em ordem de id, dentro da transação e antes do estoque: no fechamento, depois do agendamento, a contagem dos pedidos não cancelados entra em `quote`; ao sair de `cancelled`, depois do lock do pedido, o limite do cupom ou do telefone recusa no campo `status` e o pedido segue cancelado, sem refazer vigência, rascunho, gasto, oferta, produto, categoria nem telefone, e `coupon_id` null não bloqueia.

O que o cliente manda em `$fulfillment` é só `type`, `region_id` e `address`. Taxa e total gravados já incluem o cupom. Acima de zero nasce `pending` / `unpaid`. Total zero nasce `pending` / `paid` e não cria pagamento. `payment_method` é a string recebida; este serviço não valida o método. `meta.payment` guarda `$paymentMeta`.

Cliente (E3.2b): telefone válido acha ou cria por `Customer::firstOrCreateByPhone`. Cliente já existente só ganha nome ou e-mail se o campo estava vazio. O checkout não reescreve cadastro. O pedido guarda o nome, o telefone e o CPF informados (`customer_name`, `customer_phone`, `customer_document`), que podem divergir do cadastro. O CPF entra na chave `document` desse array. `createFromCart` grava o canônico de 11 dígitos (`CpfCnpj::canonical`). CNPJ, `111.111.111-11`, outro texto e vazio lançam `ValidationException` no campo `customer_document` e a transação não cria pedido. `settings.store` não preenche a coluna. Pedido que já existia fica null. Telefone vazio ou inválido cria um cliente novo com `phone` null e não agrupa com outro.

Estoque em `reserveStock`, dentro da transação:

- soma a quantidade do mesmo produto antes de validar;
- `SELECT … FOR UPDATE ORDER BY id` nos que têm `track_inventory`;
- lê o saldo da linha travada, não o model do carrinho;
- some entre a leitura e o lock vira `InsufficientStockException` (available 0);
- `track_inventory` desligado no meio do caminho deixa de baixar;
- produto sem controle não entra no lock;
- `stock_deducted_quantity` do item é a qty da linha só para quem entrou na baixa.

`updateOrder` trava a linha do pedido. Entrar em `cancelled` devolve o estoque uma vez (`stock_released_at`). Sair de `cancelled` baixa de novo e, sem saldo, lança e não muda o pedido. Cancelar de novo não mexe no estoque. Devolução e rebaixa ignoram produto excluído ou que já não controla estoque. Na devolução a marca `stock_released_at` fica mesmo assim.

Se o pedido tem `scheduled_on` e o status entra ou sai de `cancelled`, `updateOrder` toma o mesmo lock. Cancelar só muda o status: a contagem deixa de vê-lo e a vaga volta. Sair de `cancelled` no limite lança `SchedulingException` no campo `status` antes de `reacquireStock` e antes do `save`; a transação desfaz e o pedido segue `cancelled`. Sem `scheduled_on`, essa regra não entra. Baixar `capacity` não apaga pedido já feito.

O aviso de status sai de `updateOrder` depois do commit, `sender=tenant`, e falha não desfaz o status. O cancelamento pelo pagamento usa o mesmo aviso, depois do commit de fora. A mensagem escrita na ficha sai do mesmo notifier, `sender=tenant`, `purpose=generic`, sem o interruptor de status, e falha não muda o pedido; o lock é do pedido só enquanto o HTTP daquele clique corre.

## Pagamento online

Método manual (`PaymentMethod::isManual()`) não passa por gateway. `PaymentGatewayManager::forMethod()` lança para ele. Online: `begin()` grava o pedido e a tentativa; `charge()` chama o gateway fora de transação e depois consolida. Nenhuma transação de banco fica aberta durante HTTP.

`checkoutKey` é o SHA-256 (40 hex) de tenant, nonce da sessão, linhas ordenadas por `product_id` e, se houver, tipo, bairro e endereço. Os códigos entram na ordem da sessão, sem ordenar pelo texto. Outra ordem ou outro código é outra chave. Sem código, a chave não ganha esse trecho. Método e dados do cliente ficam de fora: trocar Pix por cartão é o mesmo checkout. Outro endereço é outra chave. `checkoutKey` inclui data, kind, start e end só com `scheduling.enabled` true. Desligado, a chave não ganha esses campos. O lock da vaga solta no commit de `begin()`, antes do HTTP de `charge()`. A primeira tentativa usa a chave pura; cada recusa seguinte ganha sufixo `:n` (`checkoutKey:2`).

`begin()` reencontra tentativa não falha do mesmo par (tenant, gateway, chave) e devolve `PaymentAttempt` com `duplicate = true`, sem criar pedido nem cobrar. A tentativa nasce `created`, `amount_cents` = `order.total_cents`, `idempotency_key` persistida. Total zero não cria linha em `payments` e não chama `charge()`. Unique da chave: a corrida reverte a transação inteira (estoque junto) e devolve quem venceu.

`charge()` não lança por falha do gateway. Repassa `idempotency_key` em `$data`.

| `ChargeOutcome` | O que aconteceu |
|---|---|
| `settled` | gateway aceitou (pago ou pendente) e o banco gravou |
| `failed` | recusa, timeout ou exceção: payment `failed`/`rejected`, pedido `cancelled`, estoque devolvido uma vez |
| `unconsolidated` | o gateway aceitou e a gravação falhou. Log `payment.incident.charge_not_consolidated`. Não cancela: o webhook adota a tentativa |

Se, ao compensar, o pedido já está `paid` (webhook no meio do timeout), não cancela. Log de falha de compensação: `payment.incident.compensation_failed`.

Consolidar Pix online ainda não pago grava `payments.meta.pix_expires_at` (`PixWindow`), se ainda não houver. Não sobrescreve status que o webhook já tirou de `created`. `gateway_payment_id` só é preenchido se estava vazio.

## Transição (webhook e consulta)

`PaymentWebhookProcessor` é o único lugar que muda status a partir do gateway. `parseWebhook()` não devolve status. O status vem de `getPayment()` com o token do tenant, antes da transação.

Lock sempre pedido e depois pagamento. A mesma ordem de `PaymentService` e de `OrderService::updateOrder`.

Cada par `(gateway, gateway_payment_id, status)` entra uma vez em `payment_webhook_events` (`insertOrIgnore`). Inserir zero linhas é no-op. Reenvio com o mesmo `x-request-id` também é no-op, antes da API. Consulta atrasada que ainda diz "em aberto" não reabre pagamento já decidido (`PaymentReconciler::openStatuses()`: `created`, `pending`, `in_process`, `authorized`).

Efeito no pedido, via `GatewayPaymentStatus::toPaymentStatus()`:

| Status do gateway | `orders.payment_status` |
|---|---|
| `approved` | `paid` |
| `pending`, `in_process` | `unpaid` |
| `refunded`, `charged_back` | `refunded` |
| o resto (`authorized`, `rejected`, `cancelled`, `created`, `failed`, desconhecido) | não altera |

`rejected` ou `cancelled` com pedido `pending` e pagamento `unpaid` cancela o pedido e devolve o estoque (`updateOrder`). Dinheiro em pedido já `cancelled` não reabre: log `payment.incident.paid_on_cancelled_order`.

Pagamento avisado sem id gravado adota a tentativa mais recente do pedido com `gateway_payment_id` null. Sem tentativa, cria uma com `meta.origin = webhook`. Metadata `tenant_id` / `order_id` do resultado, se vier, tem de bater com o pedido; senão a transição é ignorada.

Rota com tenant (`POST /webhooks/{gateway}/{tenantId}`) autentica o secret desse tenant antes de consultar API ou pedido. Tenant inexistente ou assinatura ruim: 401. Gateway desconhecido: 404. Definitivo (processado, reenvio, ignorado): 200. Falha transitória (`WebhookResult::retry`): 503. A rota sem tenant é legado: uma leitura `Payment::withoutTenantScope()` por `(gateway, gateway_payment_id)`, assina com o secret dele e processa dentro de `TenantContext::runFor`. Sem tenant para autenticar, 401, salvo `local`/`testing` (`WebhookSecurity`).

`PaymentReconciler` é a mesma transição, por consulta. Throttle de 3 s por pagamento (`Cache::add`); o comando passa `throttle: false`. Erro de rede devolve null e não propaga. `payments:reconcile --pix-only` roda todo minuto (`routes/console.php`, `withoutOverlapping(10)`). Sem `--pix-only`, o resto em aberto só entra se foi criado há pelo menos `--minutes` (padrão 10).

## Pix: dois prazos

`PixExpiration` (`services.mercadopago.pix_expiration`, padrão `PT30M`, faixa 30 min–30 dias) e `PixWindow` (`services.mercadopago.pix_window`, padrão e teto 300 s, piso 60 s) são lidos pelo Mercado Pago e pelo Pagar.me. As chaves `services.mercadopago.*` não são renomeadas. Abaixo ou acima, `PixExpiration` cai em `PT30M`. `PixWindow` é o prazo nosso. Mais `GRACE_SECONDS` (10) antes de cancelar. Sem `pix_expires_at`, um Pix online vence `janela + tolerância` depois de `payments.created_at`. Cartão nunca vence por esta regra.

`PixExpiryEnforcer`, chamado pelo reconciler quando o Pix aberto está vencido: consulta, aplica, e se ainda `pending` cancela no gateway (`CancelsPayments`) e reconsulta. O pedido local só muda quando o gateway mostra o estado. Cancelamento com rede/5xx não mexe no pedido. Pago não é cancelado. Order 404 `order_not_found` vira `cancelled` local. `in_process` sem QR nenhum é cancelado localmente (`pix_expired_without_qr`); se já houve QR, espera o gateway. Aprovação tardia cai no incidente de pago sobre cancelado.

## Login do cliente

`CustomerAuthService` é o único emissor da sessão. Decisão D3: o fator é o telefone, sem prova de posse. O guard `customer` (`CustomerSessionGuard`) só valida o cookie; `validate()` devolve falso.

`login($tenant, $phone)` normaliza com `Phone::normalizeOrNull`. Inválido lança `InvalidArgumentException`. `firstOrCreateByPhone` acha ou cria (nome e e-mail vazios, `is_active` true). Grava `session_token` novo (`hash('sha256', Str::random(60).time())`) e `last_login_at`. Um segundo login invalida o cookie anterior. Não consulta `is_active`: cliente desativado ganha token novo e o guard recusa na hora.

Cookie `customer_session_{tenantId}`, 90 dias, path `/`, httpOnly, SameSite `lax`. `Secure` segue `session.secure`; se for null, liga em produção ou em request já https. `logout($tenant, $token)` zera `session_token` daquela loja. A tela de sair é o botão do menu Minha Conta (`logout()` em `AuthenticatesTenantCustomer`), que chama este método e enfileira `deleteCookie()`. Cookie de dispensar o popup: `login_popup_dismissed_{tenantId}`, 1 dia, mesmos atributos.

`validateSessionToken` exige token, loja e `is_active`. O guard lê o cookie do request real e o tenant do `TenantContext`, não do snapshot. Memo só dentro do mesmo request, tenant e token. `forgetUser()` depois de login ou logout.

`CustomerLoginCodeService` confere o código (HMAC-SHA256 com a `APP_KEY`, 10 minutos) e só no acerto chama `login`; pedir não cria cliente nem sessão, e o serviço não grava cookie. Sem remetente entra pelo `login` e avisa o responsável; falha temporária não entra.

## Fatura

`OrderInvoice` imprime as colunas do pedido e a loja como está. Não recalcula subtotal, desconto, taxa nem total, e não grava arquivo. O endereço da loja sai de `settings.address`, sem `TenantHelper::getFormattedAddress`. A logo entra pelos bytes do disco `public`, sem HTTP.

## Como Usar

- Tela chama serviço. Preço, taxa, mínimo e estoque não se recalculam no Livewire nem no controller.
- Pedido novo: `OrderService::createFromCart`. Mudança de status: `updateOrder`. Cancelar por `save()` no model pula a devolução de estoque.
- Pagamento online: `begin()` na transação curta, HTTP dentro de `charge()`, consolidação numa transação nova. Não envolva o HTTP numa transação aberta.
- Quem muda status a partir do gateway é `PaymentWebhookProcessor`. Não leia status do corpo do webhook.
- Carrinho só por `CartService`. Linhas são `product_id` e `qty` em `cart.{tenant_id}`. Códigos são `cart.coupons.{tenant_id}`. `clear()` esquece as duas.
- Taxa e mínimo só por `FulfillmentService::quote`. O request não traz o valor.
- A data da encomenda sai de `SchedulingService::window`. O mês pintado sai de `calendar()`. O pedido confirma o dia com `confirm()`, antes do cliente e do estoque. Desligado, `scheduled_on` fica null. A tela não soma antecedência, não escolhe o fuso e não decide se o dia abre.
- Vaga: `calendar()` marca `full` sem lock. `confirm()` e a entrada ou saída de `cancelled` em `updateOrder` travam o dia na transação e contam de novo. O `SELECT` do lock está na lista do audit; a contagem fica no `Order`.
- Cookie de cliente só por `CustomerAuthService`. O guard valida; não emite.
- Código de login só por `CustomerLoginCodeService`. Pedir não cria cliente nem sessão. O acerto chama `login`. Este serviço não grava cookie.
- O aviso de status sai de `updateOrder` depois do commit, `sender=tenant`, e falha não desfaz o status. O cancelamento pelo pagamento usa o mesmo aviso, depois do commit de fora.
- A mensagem escrita na ficha sai do mesmo notifier, `sender=tenant`, `purpose=generic`, sem o interruptor de status, e falha não muda o pedido; o lock é do pedido só enquanto o HTTP daquele clique corre.
- O toast de pausa diz que os pedidos pararam. `TenantHelper::isOpen()` não recusa pedido. Não faça este serviço recusar checkout para combinar com o toast: isso é dívida de texto, não regra de venda.
- Comando `payments:reconcile` é a casca do `PaymentReconciler`. A regra nova entra no serviço, não no comando.
- Fatura: `OrderInvoice` imprime as colunas gravadas. Não recalcula subtotal, desconto, taxa nem total. A logo entra pelos bytes do disco `public`, sem HTTP.
- `CouponService::generateCode` sorteia o código e não grava. `quote` desconta o preço de venda vezes a quantidade, no preço original: porcentagem `intdiv(elegível * percent_bps + 5000, 10000)`; fixo uma vez, no máximo o elegível. Listas vazias aceitam todos; uma lista restringe; as duas entram em ou. A soma não passa do subtotal e o excedente sai do último — desconto zero que não zera entrega ainda maior que zero não entra, e os anteriores ficam. Uso individual recusa o segundo e mantém o primeiro. Frete grátis zera a taxa só na entrega com taxa maior que zero. Rascunho, dia já passado no fuso da loja, gasto fora do mínimo ou do máximo no subtotal sem taxa e antes do cupom, item em oferta no carrinho, telefone fora da lista ou ausente quando há lista ou limite por cliente, e uso já no limite recusam; as contagens chegam prontas em `quote` (`uses` e `phone`, por id do cupom) e esta cotação não trava o banco.

## Exemplo Real

> Antes de implementar, leia:
> - `src/app/Services/OrderService.php:createFromCart` — ordem da transação e `reserveStock`.
> - `src/app/Services/PaymentService.php:begin` e `:charge` — tentativa, HTTP e `ChargeOutcome`.
> - `src/app/Services/PaymentWebhookProcessor.php:process` — consulta antes da transação, lock pedido-depois-pagamento.
> - `src/app/Services/FulfillmentService.php:quote` — chaves de `settings` e o mínimo que vale para os dois tipos.
> - `src/app/Services/SchedulingService.php:window` — candidata, última data e a maior antecedência do carrinho.
> - `src/app/Services/SchedulingService.php:calendar` — mês visível, um motivo por dia, lotado sem lock.
> - `src/app/Services/SchedulingService.php:confirm` — dia, opção e vaga, com lock dentro da transação.
> - `src/app/Services/CartService.php` — sessão `cart.{tenant_id}` e `cart.coupons.{tenant_id}`.
> - `src/app/Services/CouponService.php:quote` — elegibilidade, desconto no preço original e teto do subtotal.
> - `src/app/Services/CustomerAuthService.php` — emissão do cookie.
> - `src/app/Services/CustomerLoginCodeService.php` — código de login; pedir não cria cliente.
> - `src/app/Services/WhatsAppNotifier.php` — aviso de status depois do commit, `sender=tenant`; a mensagem da ficha sai daqui, `purpose=generic`, sem o interruptor.
> - `src/app/Services/OrderInvoice.php` — fatura: imprime as colunas, não recalcula.

## Manutenção deste arquivo

> **Limite de 300 linhas.** Se passar, mova o excedente para `services-claude-pt1.md` no mesmo diretório e referencie-o aqui. Continuações `-pt2`, `-pt3` encadeadas. Regra válida para qualquer edição futura.
