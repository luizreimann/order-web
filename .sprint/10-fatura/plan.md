# Plano — Fatura do pedido
Status: aceita
Spec: spec.md

## Onde

A fatura lê o pedido gravado e a loja como está. Não recalcula preço, taxa, desconto nem estoque. Não grava pedido.

- `src/app/Support/CpfCnpj.php` — único validador de CPF e CNPJ. A rule e a tela delegam. O `CLAUDE.md` de Support ganha uma linha na tabela. A regex e o dígito verificador não se duplicam no componente nem no JavaScript.
- `src/app/Rules/ValidCpfCnpj.php` — formato do formulário. Delega a `CpfCnpj::isValid`. Vazio não chega aqui: `nullable` na tela. O `CLAUDE.md` de Rules ganha a linha, no mesmo formato de `PhoneNumber`.
- `src/resources/js/document-mask.js` — só formata o input `data-document-mask`. Importado por `admin.js`. Não entra em `app.js`: o campo é do painel. Não valida dígito verificador. O `CLAUDE.md` de JS ganha a frase, no mesmo tom da máscara de telefone.
- `src/app/Livewire/Admin/Tenant/StoreInfo.php` e a view — o campo Documento. `save()` continua `manageSettings` e continua substituindo o bloco `settings.store` inteiro. Documento entra nesse bloco. Validação que falha sai antes do `data_set`. O `CLAUDE.md` de Admin/Tenant ganha a chave no bloco `store`.
- `src/app/Livewire/Tenant/Account/Index.php` e `index.blade.php` — o cumprimento sai do cartão e vira o `x-page-header` do topo da coluna, com Sair em `x-btn variant="secondary" outline`, o mesmo do Continuar comprando. `logout()` chama `CustomerAuthService`. O `CLAUDE.md` de Tenant Livewire troca a frase que proíbe a rota de sair.
- `src/app/Livewire/Tenant/Account/Orders.php` e `OrderShow.php`, com as views — lista e ficha. As duas usam `AuthenticatesTenantCustomer` e o cliente que o guard devolve nesta request. A ficha não tem método de escrita. O mesmo `CLAUDE.md` descreve as duas telas.
- `src/resources/views/livewire/tenant/account/menu.blade.php` — o menu Minha Conta uma vez: Início, Meus Dados, Pedidos. Sem Sair. Início, perfil, lista e ficha incluem o partial. Perfil, lista e ficha não ganham o botão.
- `src/app/Services/CustomerAuthService.php` — `logout()` continua zerando `session_token` desta loja. Quem passa a chamar é a conta. `deleteCookie()` entra na resposta desse clique. Não nasce outro emissor de cookie. O `CLAUDE.md` de Services troca «não há tela de sair».
- `src/app/Services/OrderInvoice.php` — monta os dados e os bytes do PDF. A view `src/resources/views/invoices/order.blade.php` só imprime o que o serviço já decidiu mostrar. O `CLAUDE.md` de Services diz que os valores são as colunas do pedido.
- `src/app/Http/Controllers/OrderInvoiceController.php` — o download não é tela. Autoriza e devolve os bytes. Não lê total de request. O `CLAUDE.md` de Controllers ganha os dois GET. O da raiz, na tabela de localização, ganha a fatura na linha de Controllers: quem grava o da raiz é o orquestrador, na tarefa que cria o controller.
- `src/routes/web.php` — cinco rotas dentro de `{tenant:slug}`. Conta continua com `tenant.customer.auth`. A da loja continua com `tenant.auth`. Nomes estáveis. Nenhuma entra na allowlist do `RouteMiddlewareAuditTest`.
- `src/resources/views/livewire/admin/orders/show.blade.php` — Baixar fatura nas ações do cabeçalho que já existe. `updateStatus` e o WhatsApp não mudam. O `CLAUDE.md` de Admin ganha a frase.
- `docker/php/Dockerfile` e `.github/workflows/ci.yml` — a extensão `gd`, porque a logo é png, jpeg, webp ou gif e o gerador precisa decodificar. O CI hoje lista `pdo_pgsql, intl, mbstring, zip, bcmath`. Sem `gd` nos dois lugares, a prova da logo passa num e falha no outro.
- `src/composer.json` — `barryvdh/laravel-dompdf` em `require` (a linha que declarar Laravel 12) e `smalot/pdfparser` em `require-dev`, para a prova ler o texto do PDF. Não há biblioteca de PDF hoje.

`tenant-header.blade.php`, `OrderPolicy`, `OrderService::createFromCart`, `TenantCounter`, `AdminNavigation` e o Sair do admin não são editados.

## Dados

Sem migration. Sem model novo. Sem opt-out de tenant e sem SQL cru: `TenantIsolationAuditTest` não ganha linha.

`settings.store.document`: 11 ou 14 dígitos, ou null. É o canônico. A máscara não é gravada. `27776980000175` e `27.776.980/0001-75` são o mesmo valor. Vazio grava null. Chave irmã (`contact`, `address`, o resto) sobrevive. Chave extra dentro de `store` continua sendo descartada: o `save()` escreve `short_description`, `full_description`, `show_about` e `document`.

O PDF não é coluna, arquivo nem sessão. O número é `orders.number`. `TenantCounter` não entra.

Invariantes da raiz que a mudança atravessa:

- Isolamento. A lista e a ficha do cliente filtram `customer_id` do guard além do `tenant_id`. A policy do pedido não serve para o cliente: `OrderPolicy` exige `orders.manage` e um `User` da loja. O cliente não passa por ela.
- Dinheiro em centavos. A fatura formata `subtotal_cents`, `discount_cents`, `delivery_fee_cents`, `total_cents` e `order_items.total_cents`. Não soma de novo para «corrigir» o total.
- `settings` é o bloco inteiro. Documento mora em `store`. Plano e assinatura não entram nesse JSON.
- Cookie de cliente só por `CustomerAuthService`. Sair não chama `session()->invalidate()`: carrinho, admin e o cliente de outra loja continuam.
- Os três status não se misturam. A fatura não imprime `payment_status` nem `payments.status` e não os grava.
- PostgreSQL segue como está. Não há CHECK novo.

## Fluxo

`CpfCnpj::isValid` tira o que não é dígito. 11 dígitos passam no CPF; 14, no CNPJ. Sequência com todos os dígitos iguais não vale. Dígito verificador errado não vale. `canonical` devolve os dígitos ou null. `format` devolve `000.000.000-00` ou `00.000.000/0000-00`.

A máscara, no input: letra não entra, o 15º dígito não entra. Até 11, `000.000.000-00`. Do 12º ao 14º, `00.000.000/0000-00`. Colar só números cai na mesma conta. `morph.updated` reformata, como o telefone. O valor que o Livewire envia é o texto mascarado.

`StoreInfo` reabre com `format`. Salvar com inválido não chama `data_set`: descrição e documento anteriores ficam. Vazio grava null. Outra loja não lê esse bloco.

Na conta, `logout()` resolve o cliente pelo guard, chama `logout($tenant, $customer->session_token)` e enfileira `deleteCookie()`. Redireciona para a home desta loja. O header da loja e o partial do menu não têm o botão. Meus Dados, Pedidos e a ficha não têm o método.

`GET /{tenant}/conta/pedidos` (`tenant.account.orders`) lista `customer->orders()` do guard, `created_at` descendente e `number` descendente no empate. Sem `limit` e sem página. A linha leva a `tenant.account.orders.show`. Sem pedido, o texto é o de hoje: «Você ainda não fez nenhum pedido.» Início continua `limit(5)` com as colunas de hoje; a linha ganha o mesmo link.

`GET /{tenant}/conta/pedidos/{orderId}` busca `forTenant` e `customer_id` do guard. Qualquer falha é 404, inclusive pedido de outra pessoa, de outra loja, inexistente e pedido com `customer_id` null. A tela mostra número, data, status, itens (nome, observação do item se houver, quantidade, total da linha), subtotal, desconto se houver, a taxa quando a fatura também a mostra, total, tipo, endereço se for entrega, dia combinado se houver, método se houver e observação se houver. Não há propriedade pública de status, item ou total.

Os downloads:

- `GET /{tenant}/conta/pedidos/{orderId}/fatura` — `tenant.account.orders.invoice`, grupo da conta. A busca é a mesma da ficha. Sem cliente, o middleware de conta redireciona como as outras URLs `{tenant}/conta`.
- `GET /{tenant}/admin/pedidos/{orderId}/fatura` — `tenant.admin.orders.invoice`, grupo `admin`. `forTenant` e `authorize('view', $order)`, a mesma ordem da ficha. Quem não vê a ficha não recebe o arquivo.

Os dois chamam `OrderInvoice` e respondem `application/pdf`, `attachment`, nome `Fatura-{number}.pdf`, `Cache-Control: private, no-store`. O número do arquivo é o da coluna. A resposta não muda `TenantCounter`.

`OrderInvoice` usa `SchedulingService::timezone()` só para o dia do `created_at`. `scheduled_on` é o dia gravado, sem converter. Sem `scheduled_on` e com `scheduled_for`, o dia é esse instante no fuso da loja. O `label` de `meta.scheduling.option` entra na mesma linha quando for string.

O que a view recebe, já decidido:

- Logo: bytes do disco `public` em data URI, se `logo_path` existe no disco. Sem arquivo, sem imagem. Sem URL HTTP e sem `isRemoteEnabled`. Não usa a cor da loja.
- Nome da loja. Documento, se o canônico é válido, com o rótulo CPF ou CNPJ e `format`. Endereço da loja lido de `settings.address` (rua e número, complemento, bairro, cidade e estado), o que estiver preenchido. `TenantHelper::getFormattedAddress` não serve: ele devolve null quando `show_on_storefront` é falso, e a fatura não olha esse interruptor.
- Cliente: `customer_name`, `Phone::display` de `customer_phone`, e, na entrega, as colunas de endereço e o CEP. Linha vazia não vai. Retirada não leva endereço.
- Número, data `d/m/Y`, método. `PaymentMethod::tryFrom` usa `label()`. Texto que não é um caso do enum sai como foi gravado, até os 50 da ficha. Vazio omite a linha.
- Itens na ordem do pedido. Preço é `total_cents` da linha. Observação do item só se houver texto. A tabela repete o cabeçalho na página seguinte (`thead` de cabeçalho).
- Observações do pedido, título Observações, só se `notes` tiver texto.
- Subtotal. Desconto só se `discount_cents` > 0, com os códigos de `orderCoupons` cujo `discount_cents` > 0, na ordem de `position`. Entrega sempre que o tipo é entrega, inclusive taxa zero; `via` e `meta.fulfillment.region_name` quando o nome existe. Retirada só se o tipo é retirada e a taxa é maior que zero. Total por último. Tipo de entrega é `FulfillmentType::label()` (Entrega ou Retirada). Data de entrega ou Data de retirada só com dia combinado.
- Rodapé só com `contact.whatsapp` preenchido. A frase é «Em caso de dúvidas, entre em contato via WhatsApp» e `Phone::display`. Sem número, sem frase.

Papel A4, retrato. Fonte com glifo de acento (DejaVu Sans, a padrão do dompdf). Sem status de pagamento, sem Pix, sem e-mail, sem uuid.

## Prova

Cada critério da spec tem teste. A suíte é `docker compose exec app php artisan test` com o filtro da classe. Lista fechada não afrouxa: isolamento, rotas, middleware de `{tenant}/conta` e de `{tenant}/admin`.

| Critério | Prova |
| --- | --- |
| Cumprimento no topo, Sair à direita no mesmo botão do carrinho, ausente no header, no menu, em Meus Dados, em Pedidos e na ficha. Sair encerra esta loja, mantém pedido, outra loja e o admin, e entrar de novo lista | `Tests\Feature\Auth\CustomerLogoutTest` |
| Lista completa, ordem, número, data, status, total, linha abre a ficha, vazio sem fatura, pedido de outra pessoa oculto | `Tests\Feature\Auth\CustomerOrdersTest` |
| Início segue com no máximo cinco e as colunas de hoje; a linha abre a ficha | `CustomerOrdersTest` |
| Ficha só leitura, itens e valores, cancelado abre, 404 de outra pessoa, outra loja, inexistente e sem cliente; deslogado redireciona e não recebe PDF | `CustomerOrdersTest` e `Tests\Feature\Invoices\OrderInvoiceTest` |
| A loja baixa o mesmo texto. Quem não vê a ficha não baixa. Pedido sem cliente só na loja | `OrderInvoiceTest` |
| Nome `Fatura-{número}.pdf`, `application/pdf`, número do pedido, duas baixadas não mexem no `TenantCounter` | `OrderInvoiceTest` |
| Conteúdo, R$ 259,00 + R$ 22,00 = R$ 281,00, desconto de R$ 10,00 com taxa zero, logo, páginas | `OrderInvoiceTest`, lendo o PDF com o parser |
| 02:30 UTC em São Paulo cai no dia anterior; `scheduled_on` não muda de dia | `OrderInvoiceTest` |
| Nome, telefone e endereço são os do pedido; cadastro novo não troca; documento novo sai na próxima | `OrderInvoiceTest` |
| Máscara ao digitar | E2E, em Informações da Loja. PHPUnit não executa o script |
| Gravar, colar sem máscara, reabrir formatado, inválido não apaga, vazio apaga, outra loja não imprime | `Tests\Feature\Admin\StoreDocumentTest` e `Tests\Unit\Support\CpfCnpjTest` |

Frontend, última prova, com as telas já montadas. Comando da raiz:

```text
E2E_SPRINT=.sprint/10-fatura (cd src && npm run e2e -- sprint/10-fatura.spec.ts)
```

O spec é `src/e2e/sprint/10-fatura.spec.ts`. Login do cliente copiado de `src/e2e/specs/storefront-js.spec.ts` (o cliente do `E2eSeeder` já tem pedido). Login do admin copiado de `src/e2e/sprint/09-cupons.spec.ts`. Viewport do projeto desktop. Abre a conta, Pedidos, a ficha do cliente, a ficha do pedido na loja e Informações da Loja. Cada tela grava PNG de página inteira em `.sprint/10-fatura/capturas/`. Sem `E2E_CAPTURA`, falha. Não usa `toHaveScreenshot`.

Lacuna: nenhuma. A máscara enquanto a pessoa digita não roda no PHPUnit. O E2E preenche o documento e confere CPF até 11 dígitos e CNPJ a partir do 12º.

## Fora deste plano

Nota fiscal, NFC-e, imposto e consulta à Receita. Romaneio, duplicata e segundo modelo. Enviar o PDF por e-mail ou WhatsApp. Editor de modelo, cor, papel e logo exclusiva. Arquivo guardado, numeração própria e data de emissão diferente do pedido. Documento obrigatório, loja bloqueada, assinatura e documento único entre lojas. Observação nova no checkout. Baixar na lista, em massa ou no painel. Mudar o Sair do admin. Sair no header da loja ou no menu da conta.
