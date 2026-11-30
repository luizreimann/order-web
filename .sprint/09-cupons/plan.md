# Plano — Cupons da loja
Status: aceita
Spec: spec.md

## Onde

A regra de vale, desconto, frete e uso mora num serviço. A tela não calcula dinheiro. O cliente não manda o desconto.

- `src/app/Services/CouponService.php` — única cotação do cupom. O `CLAUDE.md` de Services manda a tela chamar serviço, e preço, taxa e mínimo não se decidem em propriedade pública. Este serviço entra nessa frase. `CartService::totalCents()` continua sendo o subtotal dos produtos: quem cobra não passa a usá-lo como total a pagar.
- `src/app/Services/CartService.php` — dono da sessão. Linhas seguem `cart.{tenant_id}` = `{product_id, qty}`. Códigos aplicados ficam à parte, em `cart.coupons.{tenant_id}`, na ordem em que a pessoa aplicou. `clear()` esquece as duas chaves. `sanitize()` não muda.
- `src/app/Services/OrderService.php` — `createFromCart` continua a única criação. A transação passa a gravar desconto, taxa já com frete grátis e total. `updateOrder` continua a única troca de status. Ao sair de `cancelled`, o limite do cupom que ainda existe é conferido na mesma transação, antes do estoque, no mesmo ponto em que a vaga já é conferida. Cupom apagado não entra nessa conta.
- `src/app/Services/PaymentService.php` — `amount_cents` segue `order.total_cents`. `checkoutKey` ganha os códigos na ordem da sessão. Método e cliente continuam de fora. Total zero não cria linha em `payments` e não chama `charge()`.
- `src/app/Services/SchedulingService.php` — `timezone()` deixa de ser privado e não muda a regra (fuso de `business_hours`, senão `America/Sao_Paulo`). O cupom só lê. O calendário não muda.
- `src/app/Services/FulfillmentService.php` — `quote()` não muda. Mínimo e frete grátis da loja continuam sobre o subtotal antes do cupom. `FulfillmentQuote` não ganha setter.
- `src/app/Models/Coupon.php`, `OrderCoupon.php` — loja, com `TenantScoped` e `BelongsToTenant`. Cupom não tem soft delete: a spec não tem lixeira. `OrderCoupon` é documento, como o item do pedido. O `CLAUDE.md` de Models ganha os dois e a frase de que o uso conta por `coupon_id`, não pelo texto do código.
- `src/app/Policies/CouponPolicy.php` — estende `TenantResourcePolicy` e pede `Permission::ManageCatalog`, como `ProductPolicy`. Registro explícito em `AppServiceProvider`, no mesmo bloco das outras policies. Não nasce permissão nova.
- `src/app/Policies/TenantPolicy.php` — método `manageCatalog`, a mesma permissão. Só existe porque o menu faz `Gate::allows($can, $tenant)` e o `AdminNavigationTest` exige método de `TenantPolicy`. A policy do cupom não passa a olhar papel.
- `src/app/Enums/CouponStatus.php`, `CouponDiscountType.php` — vocabulário próprio. Não reutiliza status de pedido nem de pagamento. Rótulos Rascunho e Publicado. Variante do badge: rascunho `warning`, publicado `success`.
- `src/app/Exceptions/CouponException.php` — nasce dentro de `createFromCart` e desfaz a transação. Carrega o campo `coupon` e a mensagem, no formato de `FulfillmentException`. O `CLAUDE.md` de Exceptions inclui esta classe na lista que aborta o pedido.
- `src/app/Rules/ValidPercent.php` — porcentagem do formulário. Delega a um parser em `Support` que não é `Money`: `10` em reais viraria 1000 centavos. O `CLAUDE.md` de Rules ganha uma linha.
- `src/app/Livewire/Admin/Coupons/Index.php` e `Form.php` — `AuthorizesOnHydrate`. Escrita busca com `forTenant`. O `CLAUDE.md` de Admin ganha a tela: lista até 200, sem página; apagar nas duas telas.
- `src/app/Livewire/Tenant/Cart.php`, `Checkout.php` e as views — o código digitado é propriedade pública. Códigos aplicados, desconto e total são `#[Computed]`, relidos do serviço. `payOnline`, com total a pagar zero, não dispara `checkout-mp-pay`. O `CLAUDE.md` de Tenant Livewire troca o “subtotal + taxa” por subtotal − desconto + taxa já ajustada.
- `src/app/Http/Controllers/TenantPaymentController.php` — continua sem ler carrinho, preço ou cupom do JSON. Códigos saem de `CartService`. Total a pagar zero não chama `charge()`. O `CLAUDE.md` de Controllers ganha essa frase. O POST segue em `checkout.blade.php`.
- `src/routes/web.php` — três GET no grupo `admin` já com `tenant.auth`: `/cupons`, `/cupons/novo`, `/cupons/{couponId}/editar`. Nomes `tenant.admin.coupons.index|create|edit`. Sem `Route::resource`. Não entra na allowlist do `RouteMiddlewareAuditTest`.
- `src/app/Support/AdminNavigation.php` — item Cupons na seção Catálogo, depois de Vitrines. Rota `tenant.admin.coupons.index`, `active` `tenant.admin.coupons.*`, ícone `fa-solid fa-ticket`, `can` `manageCatalog`. O `CLAUDE.md` de Support não muda a regra do `can`. O teste de menu ganha a tupla e os totais 19 e 17. A asserção não afrouxa.
- `src/resources/views/livewire/admin/orders/show.blade.php` — a ficha passa a listar código e desconto de cada cupom. Totais continuam nas colunas. `updateStatus` não mexe em cupom. O `CLAUDE.md` de Admin diz isso.
- `CLAUDE.md` da raiz — na tarefa que grava o desconto no pedido, o orquestrador acrescenta o cupom na frase do servidor que recalcula. Quem grava o da raiz é o orquestrador.

Vitrine, preço riscado na loja, pedido mínimo, frete grátis acima de um valor, `TenantCounter` e login não são editados.

## Dados

Migration nova. Não editar migration já aplicada. Cupom sem `deleted_at`. Unique `(tenant_id, id)` para a FK composta. Unique `(tenant_id, code)`.

```text
coupons
  code: 1–32, CHECK ^[A-Z0-9]{1,32}$, gravado em maiúsculas
  description: varchar(200) nullable
  status: draft | published, CHECK
  discount_type: percent | fixed, CHECK
  percent_bps: inteiro nullable, 1–10000 (10,5% = 1050, 100% = 10000)
  amount_cents: inteiro nullable, > 0
  free_shipping: bool
  expires_on: date nullable (dia de calendário, como orders.scheduled_on)
  minimum_subtotal_cents, maximum_subtotal_cents: inteiro nullable
  individual_use, exclude_sale_items: bool
  phones: jsonb, lista de canônicos; [] não restringe
  usage_limit, usage_limit_per_customer: inteiro nullable, >= 1
```

CHECK de dinheiro: porcentagem tem `percent_bps` e `amount_cents` null; fixo é o inverso; frete grátis sozinho tem os dois null. Com mínimo e máximo, mínimo ≤ máximo. `MonetaryColumnsTest` ganha `amount_cents`, `minimum_subtotal_cents`, `maximum_subtotal_cents` e `order_coupons.discount_cents`. Nenhuma linha antiga sai.

Pivôs `coupon_product` e `coupon_category`, no formato de `category_product`: PK com `tenant_id`, FK composta para as duas pontas, `withTenantPivot`. Produto ou categoria de outra loja falha no banco.

```text
order_coupons
  coupon_id nullable, nullOnDelete
  code: snapshot
  discount_cents
  free_shipping: o cupom tinha o efeito
  customer_phone: canônico do telefone do pedido, ou null
  position: ordem em que foi aplicado
```

Sem soft delete. O uso é a contagem de linhas com aquele `coupon_id` cujo pedido não está `cancelled`. Apagar o cupom zera `coupon_id` e o texto `code` fica. Outro cupom com o mesmo código é outro id e não herda uso. `orders.discount_cents` é a soma. `orders.delivery_fee_cents` é a taxa cobrada. `orders.meta.fulfillment` continua o snapshot da cotação da loja, antes do cupom. A ficha lê as colunas, não esse snapshot.

Sessão, por loja:

| Chave | Conteúdo |
| --- | --- |
| `cart.coupons.{id}` | lista de códigos em maiúsculas, na ordem de aplicação |
| `checkout.retry_coupons.{id}` | a mesma lista, gravada antes do `clear()`, reposta se o pagamento cancelar |

Invariantes da raiz que a mudança atravessa:

- Isolamento. Cupom, pivô e `order_coupons` usam a trait. A lista fechada de `TenantIsolationAuditTest` não ganha opt-out nem SQL cru. O `SELECT … FOR UPDATE` do cupom é `lockForUpdate()` do Eloquent, ordenado por id.
- Dinheiro em centavos. Porcentagem não passa por `Money::toCents`.
- O servidor recalcula o cupom. Propriedade pública é só o código que a pessoa digita.
- Os três status não se misturam. Total zero grava `orders.payment_status = paid` sem linha em `payments` e sem status de gateway. Pedido com total acima de zero continua nascendo `unpaid`, e o gateway segue dono do próprio status.
- PostgreSQL. O CHECK e a unique não cabem em SQLite.
- `TenantCounter` não entra.

## Fluxo

Quem administra o catálogo abre a lista. O item do menu só aparece com `manageCatalog`. A rota autoriza de novo. Id de outra loja é 404. A lista filtra pelo código, sem distinguir maiúscula, no máximo 200, mais recentes primeiro. Usos são o `withCount` dos não cancelados. Com limite do cupom, a lista mostra os dois números.

O formulário novo não grava até salvar, e o status inicial do campo é rascunho. `generateCode` autoriza, sorteia e devolve. Não há `save`. O sorteio usa `random_int` no alfabeto `A–Z` e `0–9`, em maiúsculas, e tenta de novo se o código já existe na loja. O teste injeta o sorteio. Salvar com inválido não escreve. A unique estourada vira erro no campo código. Apagar, na lista e no formulário, é `wire:confirm` com o mesmo texto das outras exclusões do admin. Confirmar chama `delete` no model buscado com `forTenant`. Não há restore.

Porcentagem gravada em `percent_bps`. Fixo, mínimo e máximo passam por `Money`. Telefone da lista passa por `Phone::normalize`, e duplicata na lista vira um. Data é `Y-m-d` na coluna `date`.

No carrinho e no checkout, aplicar e tirar só mudam `cart.coupons.{id}`. Os dois leem a mesma chave. `CouponService::quote` relê produto, categoria, preço riscado e cupom do banco. Código que deixou de valer sai da sessão nesse refresh, com a mensagem no campo `coupon`. Esvaziar o carrinho limpa os códigos. O carrinho mostra subtotal, desconto e o valor dos produtos depois do desconto, e não mostra taxa. Se algum cupom aceito tem frete grátis e o recebimento ainda não foi escolhido, o aviso é que a entrega fica grátis. O `shortfallCents` do pedido mínimo não usa o desconto.

O checkout soma a taxa depois do cupom. Trocar cupom, quantidade, produto ou recebimento recalcula e reenvia `checkout-mp-init` pelo mesmo caminho da troca de bairro. O Brick recebe esse total.

`quote`, na ordem:

1. Cada código, na ordem da sessão. Maiúsculas, pontas cortadas. Vazio pede o código e não chama o serviço.
2. Recusa, e os anteriores ficam: inexistente, rascunho, dia `expires_on` anterior a hoje no fuso da loja, subtotal dos produtos fora do mínimo ou do máximo, uso individual com outro já aceito, item em oferta no carrinho inteiro (`compare_at_cents` não nulo e maior que `price_cents`), nenhum item elegível, telefone fora da lista, telefone ausente quando há lista ou limite por cliente, limite do cupom, limite daquele telefone.
3. Item elegível: listas vazias aceitam todos. As duas preenchidas: o produto está na lista ou em uma das categorias.
4. Desconto no preço original, vezes a quantidade. Porcentagem: `intdiv(elegível * percent_bps + 5000, 10000)`. Fixo: uma vez, no máximo o elegível. A soma não passa do subtotal. O excedente sai do último. Se esse último fica com desconto zero e não zera taxa de entrega que ainda era maior que zero, ele não entra e os anteriores voltam ao valor de antes dele.
5. Frete grátis zera a taxa só quando o tipo é entrega e a taxa da cotação é maior que zero. Retirada não muda. Entrega que já está zero, pela regra da loja ou por taxa zero, não muda. Cupom sem desconto e sem essa mudança de taxa não entra.

Mensagens, uma por motivo: não encontrado; não está disponível; vencido; não atingiu o gasto mínimo; passou do gasto máximo; não pode combinar; não vale com item em oferta; não vale para estes itens; não é para este telefone; informe o telefone; esgotado; você já usou; não altera este pedido. A descrição não vai para essas telas nem para a ficha.

`createFromCart` recebe os códigos do chamador. O chamador leu `CartService`. O JSON do pagamento não tem campo de cupom. Dentro da transação, depois do agendamento e antes do cliente e do estoque: trava as linhas dos cupons com `lockForUpdate` em ordem de id, conta de novo e, se algum falhou, lança `CouponException`. Nada do pedido fica gravado. O checkout e o controller tiram esse código da sessão e mostram a mensagem. O manual cai no mesmo `catch` que já põe erro no carrinho.

Total a pagar zero: o pedido nasce `pending` / `paid`, sem `Payment`. `placeOrderManual` e `payOnline` limpam o carrinho e voltam à home, sem evento do Brick. Se o POST ainda chegar, o controller não chama `charge()`, responde `200` com `ok` e `free: true`, e o script trata `free` como cobrança aceita: o mesmo `finishCheckout`, sem Pix. `finishCheckout` grava `checkout.retry_coupons.{id}` antes do `clear()`. `retryAfterCancellation` devolve linhas e códigos.

Total acima de zero: nasce `unpaid`, como hoje. `amount_cents` é o total com desconto e taxa. A chave de idempotência inclui os códigos na ordem. Outra ordem ou outro código é outra tentativa.

Cancelar, pelo admin ou pelo pagamento, não apaga `order_coupons`. A contagem deixa de ver o pedido. Cancelar de novo não muda a conta. Reabrir trava o pedido, depois os cupons que ainda têm id, e recusa se a contagem não cancelada já atingiu o limite do cupom ou do telefone. A exceção sobe antes do estoque. O pedido segue cancelado. Cupom com `coupon_id` null não bloqueia.

A ficha mostra cada código e o desconto da linha, mais as colunas que já existiam. A conta do cliente continua mostrando `total_cents`.

Concorrência do último uso: dois processos, o filho em `src/tests/Feature/Coupons/Support/`, no padrão do estoque. Não vale duas chamadas no mesmo processo.

## Prova

Cada critério da spec tem teste. A suíte é `docker compose exec app php artisan test` com o filtro da classe. Lista fechada não afrouxa: isolamento, rotas, menu, componente admin, colunas de dinheiro.

| Critério | Prova |
| --- | --- |
| Menu, lista, gravar, reabrir, outra loja, quem não administra | `Tests\Feature\Admin\CouponAdminTest`. Negar `catalog.manage` no mesmo esquema de `PoliciesMatrixTest`. Menu omite o item. Rota 403. Outra loja 404 e não apaga. |
| Código, sorteio, maiúscula, unique | `CouponAdminTest` e `Tests\Unit\Services\CouponCodeTest` |
| Descrição só no admin, formulário nasce rascunho, rascunho não entra no carrinho | `CouponAdminTest` e `Tests\Feature\Coupons\CouponCheckoutTest` |
| Porcentagem, fixo, vazio só com frete grátis, mínimo > máximo, limite zero, telefone, produto e categoria de outra loja, data que reabre | `CouponAdminTest` |
| 10% de R$ 50, 10% de R$ 1,99, fixo uma vez, teto do elegível | `Tests\Unit\Services\CouponQuoteTest` |
| Produto, categoria, e os dois em ou | `CouponQuoteTest` |
| Dois cupons, excedente no último, uso individual | `CouponQuoteTest` e `CouponCheckoutTest` |
| Frete grátis, retirada, total manual e online, total zero sem cobrança | `CouponCheckoutTest` e `Tests\Feature\Coupons\CouponPaymentTest` |
| Gasto mínimo e máximo no subtotal, sem taxa | `CouponQuoteTest` |
| Oferta no carrinho inteiro, preço riscado vazio, igual ou menor, vitrine sem riscado | `CouponQuoteTest` e um GET da ficha do produto em `CouponCheckoutTest` |
| Telefones e pedido sem telefone | `CouponCheckoutTest` |
| Limites, cancelar, cancelar pelo pagamento, reabrir, último uso simultâneo | `Tests\Feature\Coupons\CouponUsageTest` e o filho em `Support/` |
| Ficha com códigos, edição posterior não muda o pedido, cupom que vence ou estoura entre aplicar e fechar | `CouponCheckoutTest` |
| Pedido mínimo e frete grátis da loja iguais aos de hoje; carrinho avisa e não mostra taxa | `CouponCheckoutTest` |
| Apagar nas duas telas, confirmação, código reutilizável, pedido antigo reabre | `CouponAdminTest` afirma `wire:confirm` e o `delete()`. O E2E abre o diálogo, cancela e confirma. |
| Carrinho sem cupom segue o total de hoje | `OrderServiceTest::test_create_from_cart_creates_customer_order_and_items` continua `unpaid` e não é afrouxado |

Frontend, última prova, com as telas já montadas. Comando da raiz:

```text
E2E_SPRINT=.sprint/09-cupons (cd src && npm run e2e -- sprint/09-cupons.spec.ts)
```

O spec é `src/e2e/sprint/09-cupons.spec.ts`. Viewport do projeto desktop. Abre a lista, o formulário, o carrinho com desconto e o checkout com desconto e taxa. Cada tela grava PNG de página inteira em `.sprint/09-cupons/capturas/`. Sem `E2E_CAPTURA`, falha. Não usa `toHaveScreenshot`.

Lacuna: nenhuma. Diálogo de confirmação não roda no PHPUnit. O E2E cobre o cancelar e o confirmar.

## Fora deste plano

Apagar vários de uma vez, lixeira e importar planilha. Lista negativa, desconto por unidade, limite de unidades, brinde e cupom sem código. Data de início, hora de expiração e página pública de cupons. Aplicar cupom em pedido já gravado pela ficha. Mostrar preço riscado na vitrine. Mudar o pedido mínimo ou o frete grátis acima de um valor. Zerar taxa de retirada. Enviar o código por WhatsApp, e-mail ou campanha. Cupom na landing. Relatório além da contagem na lista e dos códigos na ficha. Seed de cupom na demo.
