# Relatório — Cupons da loja
Data: 2026-11-30

## Veredito

A sprint fecha. Os 16 critérios da spec passaram nesta medição.

## Critérios

| Critério | Resultado | Prova |
| --- | --- | --- |
| Quem administra vê Cupons, grava e reabre. Quem não administra não vê o menu, não grava e não apaga. Cupom de outra loja não aparece, não é aceito e não é apagado. | cumprido | `CouponAdminTest` 24 testes no conjunto de 54 passed (663 assertions): lista vazia, formulário em rascunho, grava e reabre, menu omitido. `CouponDeleteTest` 5 passed: outra loja e quem não administra não apagam. `CouponQuoteTest` e `CouponCheckoutTest`: código de outra loja não entra. |
| Apagar depois da confirmação, código reutilizável, pedido antigo reabre. Cancelar a confirmação mantém o cupom. | cumprido | `CouponDeleteTest` 5 passed (48 assertions): `wire:confirm`, delete, código novo, pedido reabre. E2E 1 passed (2,7s): dismiss mantém o cupom e accept tira da lista. |
| Código obrigatório, só letras e números, até 32, único sem distinguir maiúscula. O botão preenche 6 caracteres e não salva. | cumprido | `CouponAdminTest`: código vazio, símbolo, 33 caracteres e `verao` sobre `VERAO` não gravam; o botão não grava. `CouponCodeTest` 3 testes no conjunto de 33 passed: sorteio de 6 caracteres, não grava, pula código existente. |
| Descrição só no admin. Formulário novo em rascunho. Rascunho não entra no carrinho. | cumprido | `CouponAdminTest`: descrição na lista e no formulário, abre em rascunho. `CouponCheckoutTest` 17 passed: descrição ausente, rascunho não entra. |
| Porcentagem inválida não grava. Fixo inválido não vira zero. Sem desconto e sem frete grátis não grava. Frete grátis permite valor vazio. | cumprido | `CouponAdminTest`: percent acima de 100, zero e casa extra; fixo `abc`, `1.250` e zero; frete grátis sem valor grava. `ValidPercentTest` no conjunto de 33 passed. |
| Mínimo maior que o máximo, limite zero, telefone inválido e produto ou categoria de outra loja não gravam. A data reabre como o dia gravado. | cumprido | `CouponAdminTest`, os casos `minimum above maximum`, `usage limit zero`, `invalid phone`, `product or category from another store`, no conjunto de 54 passed. |
| 10% de R$ 50 dá R$ 5. 10% de R$ 1,99 dá R$ 0,20. Fixo de R$ 15 sai uma vez. Fixo maior que o elegível para no elegível. | cumprido | `CouponQuoteTest` 20 passed (66 assertions): `ten percent of fifty reais is five`, `ten percent of one real and ninety nine cents is twenty cents`, `fixed amount is taken once`, `fixed amount stops at the eligible sum`. |
| Produto ou categoria não desconta o resto. Os dois juntos entram em ou. | cumprido | `CouponQuoteTest`: `product limit`, `category limit`, `product and category together match either`. |
| Dois cupons somam no preço original. O excedente sai do último. Uso individual recusa o segundo. | cumprido | `CouponQuoteTest`: `two percent coupons each use the original price`, `excess over the subtotal comes off the last coupon`, `individual use`. `CouponCheckoutTest`: `individual use keeps the first and the last absorbs the excess`. |
| Frete grátis zera a entrega e não zera a retirada. Manual e online cobram o total com desconto. Total zero fica pendente e pago, sem cobrança. | cumprido | `CouponQuoteTest` e `CouponCheckoutTest`: frete grátis na entrega e não na retirada. `CouponPaymentTest` 7 passed (87 assertions): manual e online, total zero sem linha de pagamento e sem `charge()`. `CouponOrderTest`: total zero pendente e pago. |
| Gasto mínimo e máximo olham o subtotal dos produtos, sem taxa e antes do cupom. | cumprido | `CouponRestrictionsTest` 29 passed (115 assertions): abaixo do mínimo, acima do máximo, a taxa não entra na conta. |
| Item em oferta impede o cupom inteiro, inclusive o frete grátis. Preço riscado vazio, igual ou menor não impede. A vitrine não mostra o riscado. | cumprido | `CouponRestrictionsTest`: `sale item refuses the whole coupon including free shipping`, `blank equal or lower compare at does not block`. `CouponCheckoutTest`: a página do produto não mostra o preço riscado. |
| Telefone da lista entra em qualquer grafia. Outro telefone ou telefone vazio, quando há lista ou limite por cliente, não entra. Sem essas restrições, pedido sem telefone entra. | cumprido | `CouponRestrictionsTest`: grafias, telefone de fora, telefone vazio, pedido sem telefone. `CouponCheckoutTest`: a grafia no checkout e o telefone do formulário, não o de outra sessão. |
| Limites contam pedidos não cancelados. No último uso simultâneo só um pedido fica com o cupom. Cancelar libera o uso uma vez. Reabrir acima do limite não reabre. | cumprido | `CouponUsageTest` 7 passed (80 assertions): limites, `payment cancellation frees the use once`, `reopening above the limit keeps the order cancelled`, `two closes on the last use let exactly one order through`. |
| A ficha mostra códigos, desconto de cada um e a taxa. Mudar o cupom depois não muda o pedido. Cupom que vence ou estoura entre aplicar e fechar não grava e sai do resumo. | cumprido | `OrderCouponSnapshotTest` 3 passed (64 assertions). `CouponOrderTest`: editar a porcentagem não muda o pedido; cupom que vence não grava. `CouponUsageTest`: cupom esgotado entre aplicar e fechar sai da sessão. |
| Pedido mínimo e entrega grátis da loja continuam sobre o subtotal antes do cupom. O carrinho avisa frete grátis e não mostra taxa. | cumprido | `CouponCheckoutTest`: `the store minimum ignores the discount`, `store free delivery stays on the subtotal before the coupon`, `the cart warns that delivery becomes free and does not show a fee`. |

## O que isto não prova

Os critérios da spec foram medidos. O diálogo de apagar no navegador está no E2E; o PHPUnit só afirma o `wire:confirm`.

## Dispensado

Nada foi dispensado.
