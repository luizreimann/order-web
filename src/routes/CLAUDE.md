# routes/

Mapa de URL. A rota aponta para um Livewire ou para um controller. Validação, preço, estoque e autorização não nascem aqui.

## Estrutura

| Arquivo | Papel |
| --- | --- |
| `web.php` | Tudo que o navegador chama. Landing e webhooks ficam fora do grupo `{tenant:slug}`. Loja, checkout, conta e admin ficam dentro. |
| `console.php` | `payments:reconcile --pix-only` todo minuto, `withoutOverlapping(10)`. O comando em si está em `app/Console/Commands/ReconcilePayments.php`; o efeito está em `src/app/Services/CLAUDE.md`. |

Não há `api.php`. Saúde é `GET /up`, registrado em `bootstrap/app.php`.

## Como Usar

- **Loja nova entra no grupo `prefix('{tenant:slug}')->middleware(['tenant', 'tenant.customer'])`.** Admin autenticado acrescenta `tenant.auth`. Conta (`/conta`) acrescenta `tenant.customer.auth`. Login do admin fica dentro de `tenant` e fora de `tenant.auth`.
- A lista de pedidos do cliente é `GET /{tenant}/conta/pedidos`, nome `tenant.account.orders`, no mesmo grupo `tenant.customer.auth`. A ficha é `GET /{tenant}/conta/pedidos/{orderId}`, nome `tenant.account.orders.show`, no mesmo grupo; o parâmetro é o id e a lista continua registrada antes. A fatura do cliente é `GET /{tenant}/conta/pedidos/{orderId}/fatura`, nome `tenant.account.orders.invoice`, no mesmo grupo, sem tomar o lugar da lista nem da ficha. A da loja é `GET /{tenant}/admin/pedidos/{orderId}/fatura`, nome `tenant.admin.orders.invoice`, no grupo `admin`. O parâmetro é o id.
- **Webhook fica antes desse grupo.** `{tenant:slug}` casaria `webhooks/{x}` como slug. A variante de pagamento com `{tenantId}` (UUID) é a do painel; a sem tenant é compatibilidade. `POST /webhooks/zaptria` antes do grupo da loja, assinatura no corpo cru, 401 sem efeito, entrega repetida não reaplica. A rota `webhooks/zaptria` entra antes de `webhooks/{gateway}`, senão `zaptria` cai no pagamento.
- **CSRF:** `webhooks/*` já está na exceção em `bootstrap/app.php`. Não abra outra exceção para rota de navegador.
- **Rota sem tenant** (landing, webhook) entra na allowlist de `RouteMiddlewareAuditTest`, com o motivo no código. O teste é que impede a rota nova de nascer solta.
- **Tela é classe Livewire na rota**, não closure com regra. HTTP que não é componente (login, pausa, `process_payment`, status, webhook, landing, fatura) aponta para controller.
- **Nome estável:** `tenant.*` na vitrine, `tenant.admin.*` no painel. O menu (`AdminNavigation`) e os testes de navegação dependem desses nomes.
- **Throttle nomeado** (`checkout-status`) é registrado no `AppServiceProvider` e aplicado na rota. Não espalhe número mágico no `web.php`.

## Exemplo Real

> Antes de implementar, leia:
> - `src/routes/web.php` — landing, webhooks de pagamento e do Zaptria, o grupo da loja e o grupo `admin`.
> - `src/routes/console.php` — o agendamento do Pix.
> - `src/bootstrap/app.php` — aliases e a exceção CSRF.
> - `src/tests/Feature/Tenancy/RouteMiddlewareAuditTest.php` — a lista do que pode ficar sem `tenant`.

## Manutenção deste arquivo

> **Limite de 300 linhas.** Se passar, mova o excedente para `routes-claude-pt1.md` no mesmo diretório e referencie-o aqui. Continuações `-pt2`, `-pt3` encadeadas. Regra válida para qualquer edição futura.
