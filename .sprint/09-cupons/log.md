# Log — Cupons da loja

## T1 — Cupom no banco — tentativa 1
- Subagente: 01a21e30-87a6-7f50-a9b5-24e15594beec
- Prova: `docker compose exec app php artisan test --filter 'CouponSchemaTest|TenantIsolationAuditTest|MonetaryColumnsTest'`
- Resultado: passou
- Arquivos: `src/database/migrations/2026_11_27_120000_create_coupons_tables.php`, `src/app/Models/Coupon.php`, `src/app/Models/OrderCoupon.php`, `src/app/Enums/CouponStatus.php`, `src/app/Enums/CouponDiscountType.php`, `src/database/factories/CouponFactory.php`, `src/tests/Feature/Database/CouponSchemaTest.php`, `src/tests/Feature/Database/MonetaryColumnsTest.php`, `src/app/Models/CLAUDE.md`, `src/app/Enums/CLAUDE.md`, `src/database/CLAUDE.md`

A prova deste chat: 38 testes, 59 asserções, Duration 2.17s. Código minúsculo, status inválido e pivô de outra loja não gravam. O audit de isolamento passou sem opt-out novo. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T2 — Código e porcentagem — tentativa 1
- Subagente: 01a21e3f-7766-7200-ac5f-146787ed19d9
- Prova: `docker compose exec app php artisan test --filter 'CouponCodeTest|ValidPercentTest'`
- Resultado: passou
- Arquivos: `src/app/Support/Percent.php`, `src/app/Rules/ValidPercent.php`, `src/app/Services/CouponService.php`, `src/tests/Unit/Rules/ValidPercentTest.php`, `src/tests/Unit/Services/CouponCodeTest.php`, `src/app/Rules/CLAUDE.md`, `src/app/Support/CLAUDE.md`, `src/app/Services/CLAUDE.md`

A prova deste chat: 33 testes, 68 asserções, Duration 0.89s. `10` vira 1000, `10,5` vira 1050, inválido não vira zero. O sorteio não grava e pula código que já existe na loja. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T3 — Desconto, elegibilidade e teto — tentativa 1
- Subagente: 01a21e47-b5f7-7733-aac0-348f22166055
- Prova: `docker compose exec app php artisan test --filter CouponQuoteTest`
- Resultado: passou
- Arquivos: `src/app/Services/CouponService.php`, `src/tests/Unit/Services/CouponQuoteTest.php`, `src/app/Services/CLAUDE.md`

A prova deste chat: 20 testes, 66 asserções, Duration 1.02s. Porcentagem inteira, fixo uma vez, ou de produto e categoria, excedente no último e frete grátis só na entrega. `CouponQuoteTest` continua verde. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T4 — Restrições da cotação — tentativa 1
- Subagente: 01a21e52-5be3-7c43-8e80-1101aba1f538
- Prova: `docker compose exec app php artisan test --filter CouponRestrictionsTest`
- Resultado: passou
- Arquivos: `src/app/Services/CouponService.php`, `src/app/Services/SchedulingService.php`, `src/tests/Unit/Services/CouponRestrictionsTest.php`, `src/app/Services/CLAUDE.md`

A prova deste chat: 29 testes, 115 asserções, Duration 1.19s. Mínimo e máximo no subtotal, oferta, rascunho, fuso, telefone e contagens injetadas. `timezone()` está público. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T5 — Códigos na sessão — tentativa 1
- Subagente: 01a21e5d-a136-7fb2-a25e-e5f22c5db617
- Prova: `docker compose exec app php artisan test --filter CouponCartSessionTest`
- Resultado: passou
- Arquivos: `src/app/Services/CartService.php`, `src/tests/Feature/Coupons/CouponCartSessionTest.php`, `src/app/Services/CLAUDE.md`

A prova deste chat: 7 testes, 48 asserções, Duration 0.92s. A chave `cart.coupons.{tenant_id}` guarda a ordem, `clear()` esquece linhas e códigos, recusado não entra, `totalCents()` segue o subtotal. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T6 — Pedido grava o cupom — tentativa 1
- Subagente: 01a21e67-8e84-78b3-8a24-496a1ef87a56
- Prova: `docker compose exec app php artisan test --filter 'CouponOrderTest|OrderServiceTest'`
- Resultado: passou
- Arquivos: `src/app/Services/OrderService.php`, `src/app/Exceptions/CouponException.php`, `src/tests/Feature/Coupons/CouponOrderTest.php`, `src/app/Services/CLAUDE.md`, `src/app/Exceptions/CLAUDE.md`, `CLAUDE.md`

A prova deste chat: 21 testes, 115 asserções, Duration 1.20s. O pedido guarda código, desconto e taxa cobrada. Editar o cupom não muda o pedido. Cupom que vence antes de fechar não grava e sai da sessão. Sem cupom, o pedido segue não pago. O orquestrador acrescentou o cupom na frase do servidor que recalcula, no `CLAUDE.md` da raiz. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T7 — Limite, cancelamento e reabertura — tentativa 1
- Subagente: 01a21e74-0a64-7000-92ec-9cb4369acb8d
- Prova: `docker compose exec app php artisan test --filter CouponUsageTest`
- Resultado: passou
- Arquivos: `src/app/Services/OrderService.php`, `src/app/Services/CouponService.php`, `src/tests/Feature/Coupons/CouponUsageTest.php`, `src/tests/Feature/Coupons/Support/place_coupon_order_child.php`, `src/app/Services/CLAUDE.md`

A prova deste chat: 7 testes, 80 asserções, Duration 29.16s. O último uso simultâneo deixou um pedido só. Cancelar pelo `updateOrder` libera o uso uma vez. Reabrir acima do limite mantém o pedido cancelado. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T8 — Carrinho e checkout — tentativa 1
- Subagente: 01a21e8a-f310-7ab2-979c-ff8531a68ee5
- Prova: `docker compose exec app php artisan test --filter CouponCheckoutTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Cart.php`, `src/app/Livewire/Tenant/Checkout.php`, `src/app/Livewire/Tenant/Concerns/ManagesCouponCode.php`, `src/resources/views/livewire/tenant/cart.blade.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/app/Services/CartService.php`, `src/tests/Feature/Coupons/CouponCheckoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/app/Services/CLAUDE.md`

A prova deste chat: 17 testes de checkout e 7 da sessão, 220 asserções no total, Duration 12.13s. O carrinho mostra desconto sem taxa, o checkout mostra o total com a taxa ajustada, e o mínimo da loja ignora o cupom. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T9 — Pagamento com o total do cupom — tentativa 1
- Subagente: 01a21eac-acd6-7e51-8be3-bc38f8c5c85c
- Prova: `docker compose exec app php artisan test --filter CouponPaymentTest`
- Resultado: passou
- Arquivos: `src/app/Services/PaymentService.php`, `src/app/Services/PaymentAttempt.php`, `src/app/Services/OrderService.php`, `src/app/Http/Controllers/TenantPaymentController.php`, `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Coupons/CouponPaymentTest.php`, `src/tests/Feature/Coupons/CouponOrderTest.php`, `src/tests/Feature/Payments/Support/payments_child.php`, `src/app/Services/CLAUDE.md`, `src/app/Http/Controllers/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`

A prova deste chat: 7 testes, 87 asserções, Duration 2.72s. A chave guarda a ordem dos códigos. O JSON não muda o total. Total zero nasce pendente e pago, sem pagamento. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T10 — Telas de cupom — tentativa 1
- Subagente: 01a21ec1-2d52-7bd1-97c2-cb448d5b07bf
- Prova: `docker compose exec app php artisan test --filter 'CouponAdminTest|AdminNavigationTest|PoliciesMatrixTest|LivewireAdminAuthorizationAuditTest|RouteMiddlewareAuditTest'`
- Resultado: interrompida
- Arquivos: o que o subagente tiver gravado antes da pausa

A prova não rodou. O usuário pediu pausa com a T10 em andamento. Na volta, retome este subagente se ele tiver terminado; se não der, abra outro e mande olhar o que já mudou antes de editar. Não marque `feita` sem a prova.

## T10 — Telas de cupom — tentativa 2
- Subagente: 01a22d3d-7ab8-7263-90ed-4ba8a271dca0
- Prova: `docker compose exec app php artisan test --filter 'CouponAdminTest|AdminNavigationTest|PoliciesMatrixTest|LivewireAdminAuthorizationAuditTest|RouteMiddlewareAuditTest'`
- Resultado: passou
- Arquivos: `src/app/Livewire/Admin/Coupons/`, `src/resources/views/livewire/admin/coupons/`, `src/app/Policies/CouponPolicy.php`, `src/app/Policies/TenantPolicy.php`, `src/app/Support/AdminNavigation.php`, `src/routes/web.php`, `src/tests/Feature/Admin/CouponAdminTest.php`, `src/tests/Unit/Support/AdminNavigationTest.php`, `src/tests/Feature/Authorization/PoliciesMatrixTest.php`, `src/resources/views/components/form-field.blade.php`, `src/app/Livewire/Admin/CLAUDE.md`, `src/app/Policies/CLAUDE.md`

A prova deste chat: 54 testes, 659 asserções, Duration 1.63s. A lista e o formulário gravam e reabrem. Cupom usa `catalog.manage`, sem permissão nova. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T11 — Apagar cupom — tentativa 1
- Subagente: 01a22d46-b324-7011-ba9e-fb710079c7dc
- Prova: `docker compose exec app php artisan test --filter CouponDeleteTest`
- Resultado: passou
- Arquivos: `src/app/Livewire/Admin/Coupons/Index.php`, `src/app/Livewire/Admin/Coupons/Form.php`, `src/resources/views/livewire/admin/coupons/index.blade.php`, `src/resources/views/livewire/admin/coupons/form.blade.php`, `src/tests/Feature/Admin/CouponDeleteTest.php`, `src/app/Livewire/Admin/CLAUDE.md`

A prova deste chat: 5 testes, 48 asserções, Duration 0.69s. Lista e formulário têm `wire:confirm`. O pedido gravado reabre com o cupom apagado. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T12 — Ficha do pedido — tentativa 1
- Subagente: 01a22d52-7188-7aa1-bae7-a44828cc1c16
- Prova: `docker compose exec app php artisan test --filter OrderCouponSnapshotTest`
- Resultado: passou
- Arquivos: `src/app/Models/Order.php`, `src/app/Livewire/Admin/Orders/Show.php`, `src/resources/views/livewire/admin/orders/show.blade.php`, `src/tests/Feature/Admin/OrderCouponSnapshotTest.php`, `src/app/Livewire/Admin/CLAUDE.md`

A prova deste chat: 3 testes, 64 asserções, Duration 2.00s. A ficha lista código e desconto e a taxa da coluna. A descrição não aparece. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.

## T13 — E2E das telas — tentativa 1
- Subagente: 01a22d5b-8733-7900-80db-79260e776f6d
- Prova: `E2E_SPRINT=.sprint/09-cupons (cd src && npm run e2e -- sprint/09-cupons.spec.ts)`
- Resultado: passou
- Arquivos: `src/e2e/sprint/09-cupons.spec.ts`

A prova deste chat: 1 passed (5.8s). PNGs `lista.png`, `formulario.png`, `carrinho.png` e `checkout.png` em `.sprint/09-cupons/capturas/`, ignorados pelo git. HEAD permaneceu `5ab9e91f4acf5117aad6fd78b174ca659ad9edde`.
