# QA — Cupons da loja

## Rodada 1
- Veredito: fechada
- Provas reexecutadas: as doze de PHPUnit abaixo, juntas, deram 241 testes e 1585 asserções em 6,30s. O E2E deu 1 passed (2,7s). Os PNG `lista.png`, `formulario.png`, `carrinho.png` e `checkout.png` estão em `capturas/` e o git os ignora.

```text
docker compose exec app php artisan test --filter 'CouponSchemaTest|TenantIsolationAuditTest|MonetaryColumnsTest'
docker compose exec app php artisan test --filter 'CouponCodeTest|ValidPercentTest'
docker compose exec app php artisan test --filter CouponQuoteTest
docker compose exec app php artisan test --filter CouponRestrictionsTest
docker compose exec app php artisan test --filter CouponCartSessionTest
docker compose exec app php artisan test --filter 'CouponOrderTest|OrderServiceTest'
docker compose exec app php artisan test --filter CouponUsageTest
docker compose exec app php artisan test --filter CouponCheckoutTest
docker compose exec app php artisan test --filter CouponPaymentTest
docker compose exec app php artisan test --filter 'CouponAdminTest|AdminNavigationTest|PoliciesMatrixTest|LivewireAdminAuthorizationAuditTest|RouteMiddlewareAuditTest'
docker compose exec app php artisan test --filter CouponDeleteTest
docker compose exec app php artisan test --filter OrderCouponSnapshotTest
E2E_SPRINT=.sprint/09-cupons bash -c 'cd src && npm run e2e -- sprint/09-cupons.spec.ts'
```

Os 16 critérios da spec foram cumpridos nessa medição: cadastro, apagar, código, descrição e rascunho, valor, limites do formulário, desconto, produto ou categoria, empilhar, frete e total, gasto mínimo e máximo, oferta, telefone, uso e reabertura, ficha do pedido, pedido mínimo da loja.

### Achados
- Código: nenhum.
- Spec: nenhuma.
- Dispensa: nenhuma.
