# Tarefas — Cupons da loja
Status: aceita

Ordem: T1, T2, T3, T4, T5, T6, T7, T8, T9, T10, T11, T12, T13.

| Id | Depende de |
| --- | --- |
| T1 | nenhuma |
| T2 | T1 |
| T3 | T1, T2 |
| T4 | T3 |
| T5 | T4 |
| T6 | T5 |
| T7 | T6 |
| T8 | T6, T7 |
| T9 | T8 |
| T10 | T1, T2 |
| T11 | T7, T8, T10 |
| T12 | T6 |
| T13 | T8, T9, T10, T11, T12 |

Critérios da spec: 1 em T8, T10 e T11. 2 em T11 e T13. 3 em T2 e T10. 4 em T8 e T10. 5 em T10. 6 em T10. 7 em T3. 8 em T3. 9 em T3. 10 em T3, T6 e T9. 11 em T4. 12 em T4 e T8. 13 em T4 e T8. 14 em T7. 15 em T6, T7 e T12. 16 em T8.

Lacuna: nenhuma. O PHPUnit não abre o diálogo do navegador; quem cancela e confirma o apagar é a T13.

## T1 — Cupom no banco
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/database/migrations/`, `src/app/Models/Coupon.php`, `src/app/Models/OrderCoupon.php`, `src/app/Enums/CouponStatus.php`, `src/app/Enums/CouponDiscountType.php`, `src/database/factories/CouponFactory.php`, `src/tests/Feature/Coupons/CouponSchemaTest.php`, `src/tests/Feature/Database/MonetaryColumnsTest.php`, `src/tests/Feature/Tenancy/TenantIsolationAuditTest.php`, `src/app/Models/CLAUDE.md`, `src/app/Enums/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CouponSchemaTest|TenantIsolationAuditTest|MonetaryColumnsTest'`
- Feito quando: cupom e uso são de loja e estão no audit; código minúsculo, status inválido e pivô de outra loja não gravam; as colunas novas de centavos entram no teste de dinheiro e nenhuma linha antiga sai.

Migration nova, sem `deleted_at`. Unique `(tenant_id, code)` com o código em maiúsculas. Pivôs no formato de `category_product`. `order_coupons.coupon_id` é `nullOnDelete`. O `CLAUDE.md` de Models diz que o uso conta por `coupon_id`. Uma linha em Enums: esses dois enums não são status de pedido nem de pagamento. Não criar tela.

## T2 — Código e porcentagem
- Estado: feita
- Depende de: T1
- Arquivos: `src/app/Rules/ValidPercent.php`, `src/app/Support/Percent.php`, `src/app/Services/CouponService.php`, `src/tests/Unit/Services/CouponCodeTest.php`, `src/tests/Unit/Rules/ValidPercentTest.php`, `src/app/Rules/CLAUDE.md`, `src/app/Support/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CouponCodeTest|ValidPercentTest'`
- Feito quando: `10`, `10,5` e `10.5` viram 1050 ou 1000 pontos-base; acima de 100, zero, mais de duas casas e texto não passam; o sorteio devolve 6 caracteres de `A–Z` e `0–9` e, se o primeiro já existe na loja, devolve o seguinte; o sorteio não grava.

O parser não é `Money`. O sorteio aceita o gerador injetado no teste. A cotação fica na T3.

## T3 — Desconto, elegibilidade e teto
- Estado: feita
- Depende de: T1, T2
- Arquivos: `src/app/Services/CouponService.php`, `src/tests/Unit/Services/CouponQuoteTest.php`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponQuoteTest`
- Feito quando: 10% de R$ 50 dá R$ 5; 10% de R$ 1,99 dá R$ 0,20; fixo de R$ 15 num elegível de R$ 50 dá R$ 15 uma vez, com várias unidades; fixo maior que o elegível para no elegível; produto ou categoria não desconta o resto; os dois preenchidos entram em ou; dois cupons somam no preço original e o excedente sai do último; uso individual recusa o segundo e mantém o primeiro; frete grátis zera entrega e não zera retirada.

A conta é `intdiv(elegível * percent_bps + 5000, 10000)`. `CartService::totalCents()` não muda. O `CLAUDE.md` de Services ganha o serviço e permanece abaixo de 300 linhas. Restrição, sessão e pedido ficam nas tarefas seguintes.

## T4 — Restrições da cotação
- Estado: feita
- Depende de: T3
- Arquivos: `src/app/Services/CouponService.php`, `src/app/Services/SchedulingService.php`, `src/tests/Unit/Services/CouponRestrictionsTest.php`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponRestrictionsTest`
- Feito quando: mínimo e máximo olham o subtotal dos produtos, sem taxa e antes do cupom; item em oferta impede o cupom inteiro, inclusive o frete grátis; preço riscado vazio, igual ou menor não impede; rascunho, vencido, telefone fora da lista e telefone vazio quando há lista ou limite por cliente não entram; sem essas duas restrições, pedido sem telefone entra; cupom que não muda desconto nem taxa não entra.

`timezone()` de `SchedulingService` fica público e a regra do fuso não muda. O dia de expiração vale até o fim desse dia. As contagens de uso chegam prontas: quem trava e conta é a T7. Mensagens: não encontrado, não está disponível, vencido, não atingiu o gasto mínimo, passou do gasto máximo, não pode combinar, não vale com item em oferta, não vale para estes itens, não é para este telefone, informe o telefone, esgotado, você já usou, não altera este pedido.

## T5 — Códigos na sessão
- Estado: feita
- Depende de: T4
- Arquivos: `src/app/Services/CartService.php`, `src/tests/Feature/Coupons/CouponCartSessionTest.php`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponCartSessionTest`
- Feito quando: aplicar e tirar mudam `cart.coupons.{tenant_id}` na ordem, o carrinho e o checkout leem a mesma chave, e `clear()` esquece linhas e códigos.

A lista de produtos continua `{product_id, qty}`. Código que a cotação recusa não fica na sessão. Não criar a tela ainda.

## T6 — Pedido grava o cupom
- Estado: feita
- Depende de: T5
- Arquivos: `src/app/Services/OrderService.php`, `src/app/Exceptions/CouponException.php`, `src/tests/Feature/Coupons/CouponOrderTest.php`, `src/app/Services/CLAUDE.md`, `src/app/Exceptions/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CouponOrderTest|OrderServiceTest'`
- Feito quando: o pedido manual guarda códigos, desconto de cada um, desconto total e a taxa cobrada; editar o cupom depois não muda esses números; cupom que vence entre aplicar e fechar não grava o pedido e sai da sessão; pedido sem cupom continua nascendo não pago.

A exceção nasce dentro de `createFromCart` e desfaz a transação. O chamador lê os códigos em `CartService`, não no pedido do cliente. Total zero e pagamento online ficam na T9. Não gravar o `CLAUDE.md` da raiz: o orquestrador acrescenta o cupom na frase do servidor que recalcula.

## T7 — Limite, cancelamento e reabertura
- Estado: feita
- Depende de: T6
- Arquivos: `src/app/Services/OrderService.php`, `src/app/Services/CouponService.php`, `src/tests/Feature/Coupons/CouponUsageTest.php`, `src/tests/Feature/Coupons/Support/`, `src/app/Services/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponUsageTest`
- Feito quando: o limite do cupom e o do telefone contam só pedidos não cancelados; no último uso simultâneo só um pedido fica com o cupom; cancelar, também pelo pagamento, libera o uso uma vez; reabrir acima do limite não reabre; cupom que estoura o limite entre aplicar e fechar não grava o pedido e sai da sessão.

A trava é `lockForUpdate()` em ordem de id, dentro da transação, antes do estoque. O filho fica em `Support/`, no padrão do estoque. Duas chamadas no mesmo processo não provam o lock.

## T8 — Carrinho e checkout
- Estado: feita
- Depende de: T6, T7
- Arquivos: `src/app/Livewire/Tenant/Cart.php`, `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/cart.blade.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Coupons/CouponCheckoutTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponCheckoutTest`
- Feito quando: a pessoa vê subtotal, desconto e total dos produtos no carrinho, e subtotal, desconto, taxa e total no checkout; o carrinho avisa frete grátis e não mostra taxa; o pedido mínimo e a entrega grátis da loja continuam sobre o subtotal antes do cupom; a descrição não aparece; a vitrine segue sem preço riscado; cupom de outra loja e rascunho não entram; o telefone que vale é o do pedido.

O código digitado é propriedade pública. Desconto e códigos aplicados são recalculados. Trocar cupom, quantidade ou recebimento reenvia `checkout-mp-init` pelo caminho da troca de bairro. O valor do Brick fica na T9.

## T9 — Pagamento com o total do cupom
- Estado: feita
- Depende de: T8
- Arquivos: `src/app/Services/PaymentService.php`, `src/app/Http/Controllers/TenantPaymentController.php`, `src/app/Livewire/Tenant/Checkout.php`, `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Coupons/CouponPaymentTest.php`, `src/app/Services/CLAUDE.md`, `src/app/Http/Controllers/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponPaymentTest`
- Feito quando: o manual e o online cobram subtotal menos desconto mais a taxa que sobrou; outro código muda a chave da tentativa; total zero fecha pendente e pago, sem linha em `payments` e sem `charge()`; o POST com total zero responde `free: true` e o script não abre Pix; a retentativa devolve os códigos.

Campo de cupom no JSON não muda o total. `checkoutKey` inclui os códigos na ordem da sessão. Método e cliente continuam de fora.

## T10 — Telas de cupom
- Estado: feita
- Depende de: T1, T2
- Arquivos: `src/app/Livewire/Admin/Coupons/`, `src/resources/views/livewire/admin/coupons/`, `src/app/Policies/CouponPolicy.php`, `src/app/Policies/TenantPolicy.php`, `src/app/Providers/AppServiceProvider.php`, `src/app/Support/AdminNavigation.php`, `src/routes/web.php`, `src/tests/Feature/Admin/CouponAdminTest.php`, `src/tests/Unit/Support/AdminNavigationTest.php`, `src/tests/Feature/Authorization/PoliciesMatrixTest.php`, `src/app/Livewire/Admin/CLAUDE.md`, `src/app/Policies/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'CouponAdminTest|AdminNavigationTest|PoliciesMatrixTest|LivewireAdminAuthorizationAuditTest|RouteMiddlewareAuditTest'`
- Feito quando: quem administra vê Cupons, a lista vazia e o formulário, grava e reabre; o formulário novo abre em rascunho; descrição fica na lista e no formulário; código repetido só pela maiúscula não grava; o botão preenche e não salva; porcentagem, fixo, frete grátis sem valor, mínimo maior que o máximo, limite zero, telefone inválido, produto ou categoria de outra loja e a data que reabre seguem a spec; quem não administra não vê o menu e não grava; cupom de outra loja não aparece.

Item na seção Catálogo, depois de Vitrines, `can` `manageCatalog`. Os totais do teste de menu passam a 19 e 17. A asserção não afrouxa. Cupom entra na matriz com `catalog.manage`, e `manageCatalog` entra na matriz do tenant. Rotas `tenant.admin.coupons.index|create|edit` dentro de `tenant.auth`. Apagar fica na T11.

## T11 — Apagar cupom
- Estado: feita
- Depende de: T7, T8, T10
- Arquivos: `src/app/Livewire/Admin/Coupons/Index.php`, `src/app/Livewire/Admin/Coupons/Form.php`, `src/resources/views/livewire/admin/coupons/`, `src/tests/Feature/Admin/CouponDeleteTest.php`, `src/app/Livewire/Admin/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter CouponDeleteTest`
- Feito quando: lista e formulário têm `wire:confirm`; `delete()` tira o cupom da lista; o código pode ser cadastrado de novo e não entra no carrinho; quem não administra e a outra loja não apagam; o pedido já gravado continua com código, desconto e taxa, e reabre com o cupom apagado.

Não há lixeira. O diálogo do navegador, cancelar e confirmar, é a T13.

## T12 — Ficha do pedido
- Estado: feita
- Depende de: T6
- Arquivos: `src/resources/views/livewire/admin/orders/show.blade.php`, `src/app/Livewire/Admin/Orders/Show.php`, `src/tests/Feature/Admin/OrderCouponSnapshotTest.php`, `src/app/Livewire/Admin/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter OrderCouponSnapshotTest`
- Feito quando: a ficha mostra cada código, o desconto de cada um e a taxa cobrada, e não mostra a descrição; `updateStatus` não altera esses números.

As colunas de total continuam sendo a fonte. A descrição não entra.

## T13 — E2E das telas
- Estado: feita
- Depende de: T8, T9, T10, T11, T12
- Arquivos: `src/e2e/sprint/09-cupons.spec.ts`
- Prova: `E2E_SPRINT=.sprint/09-cupons (cd src && npm run e2e -- sprint/09-cupons.spec.ts)`
- Feito quando: a lista, o formulário, o carrinho com desconto e o checkout com desconto e taxa abrem no desktop; cancelar a confirmação mantém o cupom; confirmar tira ele da lista; cada tela grava PNG de página inteira em `.sprint/09-cupons/capturas/`.

O spec afirma o que a tela mostra. Sem `E2E_CAPTURA`, falha. Não usa `toHaveScreenshot` nem `e2e:update`. Copie login, seed e bloqueio de rede do spec vizinho. A loja é a do `E2eSeeder`.
