# Livewire da loja

Checkout, vitrine, carrinho e conta do cliente. O HTTP do pagamento online continua em `src/app/Http/Controllers/CLAUDE.md`. Login e cookie estão em `CustomerAuthService` (`src/app/Services/CLAUDE.md`) e nos middlewares `tenant`, `tenant.customer`, `tenant.customer.auth`.

`Checkout` não grava pagamento online com total acima de zero. `payOnline()` valida e dispara `checkout-mp-pay`, salvo quando o total a pagar é zero: aí não dispara o evento, grava o pedido, limpa o carrinho e volta à home, como o manual. O script em `resources/views/livewire/tenant/checkout.blade.php` escuta esse evento e faz `POST /{tenant}/process_payment` (`TenantPaymentController`). Pix segue sem Brick (`flow: direct`, `formData` vazio). Cartão do Mercado Pago pede `cardBrick.getFormData()` e manda o token em `formData`. Cartão do Pagar.me é digitado nesta mesma página: o `tokenizecard.js` devolve o token e o POST manda `card_token`. O servidor monta o corpo da cobrança. Total zero no POST responde `free`: o script trata como cobrança aceita e não abre Pix nem Brick.

Os nomes `checkout-mp-init`, `checkout-mp-reset` e `checkout-mp-pay` são históricos e o payload vale para os dois gateways (`provider` + `flow`). `checkout-mp-init` remonta o formulário do método com esse payload, `checkout-mp-reset` desmonta no método manual, `checkout-retry` tenta de novo depois de cancelado. O Brick fica no ramo `mercadopago`. O script do Mercado Pago carrega quando o método escolhido é dele. O `tokenizecard.js` carrega só quando o método escolhido é o cartão do Pagar.me. Os dois não abrem outra página.

## O que é estado e o que é conta

Públicos e editáveis pelo cliente: nome, telefone, e-mail, CPF (`customer_document`), método, tipo de recebimento, bairro, endereço, dia, opção de agendamento e o código do cupom. Total, linhas, taxa, mínimo, desconto e códigos aplicados são `#[Computed]`, relidos de `CartService`, `FulfillmentService` e `CouponService` a cada request. O desconto não é propriedade pública. O payload do calendário também é `#[Computed]`, relido de `SchedulingService`. O valor passado ao Brick é `totalCents` (subtotal − desconto + taxa já ajustada). `createFromCart` refaz a conta.

Métodos vêm de `settings.payment.methods` com `enabled`, na ordem do array, sem reordenar. Online só entra se `forMethod()->isConfigured()`. O primeiro habilitado começa selecionado. Trocar método, bairro, tipo, cupom, quantidade, produto ou e-mail reenvia `checkout-mp-init` com `payerEmail` só se o e-mail passa em `PaymentMethod::EMAIL_RULES`.

Cidade e UF nascem de `settings.address.city` / `address.state`. Cliente logado no guard `customer` preenche nome, telefone, e-mail e o CPF do pedido mais recente desse `customer_id` nesta loja com `customer_document`, mostrado com `CpfCnpj::format`. Visitante abre vazio. `settings.store` não preenche o campo. Trocar o campo não altera o pedido antigo.

`placeOrderManual()` chama `OrderService::createFromCart` com `provider: manual` e o snapshot das instruções (no Pix manual, a chave entra no texto). Os códigos saem de `CartService`. `CouponException` tira o código recusado da sessão, mostra a mensagem no campo `coupon` e não grava o pedido. E-mail obrigatório (`email`, max 180). Telefone opcional (`PhoneNumber`). CPF obrigatório (`required` e `ValidCpf`). O array leva a chave `document`. `ValidationException` em `customer_document` volta para esse campo e não vira 500. Método tem de ser manual. Sucesso limpa o carrinho e volta para a home. Estoque curto devolve erro e mantém o carrinho. Não grava `checkout.order.*`.

Dia e opção públicos são revalidados; o payload do calendário é computado; `TenantHelper::isOpen()` continua sem recusar o pedido. `scheduled_on` é o dia `Y-m-d`. `schedule_option` é `kind|start|end`, com `end` vazio no horário simples. `placeOrderManual` manda isso para `createFromCart`; desligado, manda `[]`. O payload é `SchedulingService::calendar` em `#[Computed]`, não propriedade pública. `updatedScheduledOn` limpa a opção que não existe no dia novo. Data desabilitada não troca a que já estava marcada. Pausa e expediente não tiram o dia nem recusam o pedido.

`payOnline()` exige e-mail com `PaymentMethod::EMAIL_RULES` e a mensagem do método. Telefone opcional. CPF obrigatório, a mesma `ValidCpf` com `required`. O evento `checkout-mp-pay` leva `document` dentro de `customer`. Com total acima de zero, não cria pedido. `payOnline` com total zero não dispara `checkout-mp-pay`. Com total acima de zero, manda `schedule` no evento `checkout-mp-pay`, irmão de `fulfillment`; o script do POST encaminha. Desligado, manda vazio.

## Sessão, por tenant

| Chave | Quem escreve | Para quê |
|---|---|---|
| `checkout.nonce.{id}` | `mount` do checkout, ou o controller se faltar | idempotência; some quando a cobrança é aceita |
| `checkout.order.{id}` | `finishCheckout` no controller | polling e a tela de espera |
| `checkout.retry_cart.{id}` | o mesmo | itens para repor no carrinho |
| `checkout.retry_coupons.{id}` | o mesmo, antes do `clear()` | códigos para repor se o pagamento cancelar |

`awaitingPayment` só com o carrinho já vazio (recarga depois da cobrança). Pix em aberto vale até `pix_expires_at` + 10 min. Em aberto sem essa data (cartão, Pix antigo) vale `PixExpiration` + 5 min. Pago ou cancelado: 30 min; depois a tela volta a ser carrinho vazio.

`retryAfterCancellation` só repõe linhas e códigos se o pedido da sessão está `cancelled` e não `paid`. Estoque que voltou pode já ter acabado: `add()` que falha é ignorado. Em seguida esquece order, retry cart e retry coupons e redireciona ao checkout.

## Vitrine

Rotas no grupo `{tenant:slug}` com `tenant` + `tenant.customer`: `/` home, `/p/{productSlug}`, `/categoria/{categorySlug}`, `/carrinho`. Loja com `is_active` falso é 404 no middleware, antes do componente.

Home lista vitrines ativas da loja, `sort_order`, e descarta as que `getProducts()` devolve vazias. Card de produto: id, nome, slug, `price_cents`, imagem `Storage::url(meta.image_path)`, `out_of_stock` (`Product::isOutOfStock()`). A view não calcula estoque. Banner: `settings.theme.banner_path`. A seção Sobre lê `settings.store` no render (`show_about`, padrão verdadeiro, e `full_description`) e não vira propriedade pública. Com o interruptor ligado e texto não vazio, a home mostra «Sobre» (`h2`, `pre-line`) entre o banner e as vitrines. Desligado, ou texto vazio, a seção não aparece. Categoria: slug ativo, senão 404; produtos ativos daquela categoria, `sort_order` e nome, no mesmo card. A página abre com o caminho Início / nome, sem Voltar. O link do card da categoria leva à ficha com a query `categoria` (o slug dessa categoria). O card da home não leva essa query. Produto: slug ativo da loja, senão 404. A ficha lê `categoria` no `mount` e tranca (`#[Locked]`). No `render`, a categoria só entra no caminho se estiver ativa e o produto pertencer a ela. Endereço direto, home e query que não é essa categoria ficam em Início / nome do produto. Não usa Referer. A view recebe foto, preço e estoque prontos e não os recalcula.

`TenantHelper::isOpen()` é texto de header e home. Não trava carrinho nem checkout. Sem `business_hours.enabled` (padrão falso) a loja aparece aberta. `paused` fecha. `auto_close` falso deixa aberta. Com auto close, o dia é o nome inglês em minúsculas (`monday`), fuso `America/Sao_Paulo` se não houver outro, e `open`/`close` em `H:i`. Dia `closed`, ou fora da janela, aparece fechada. Falta `open` ou `close`: aberta.

`getDeliveryInfo()` só exibe: mínimo em reais, se entrega, menor taxa entre bairros ativos (ou a padrão), se essa taxa varia, prazo e frete grátis. A cobrança continua sendo `FulfillmentService::quote()`.

## Carrinho na tela

`Cart` e `ProductShow` não têm regra própria. `lines` e `subtotalCents` são computadas de `CartService`. `shortfallCents` é o mínimo da loja menos o subtotal, sem taxa e sem desconto. O carrinho mostra subtotal, desconto e o valor dos produtos depois do desconto, e não mostra taxa. Cupom de frete grátis avisa que a entrega fica grátis. A descrição do cupom não aparece.

`ProductShow.qty` é público. `add()` faz `max(1, qty)`, recusa estourar o estoque (`CartStockLimitException` no campo `qty`) e, se o produto deixou de estar ativo, o `firstOrFail` do serviço responde 404. Sucesso grava o flash e vai para `/carrinho`. `increment` / `decrement` / `remove` / `clear` são o serviço; estoque no incremento vira erro `stock`.

## Conta do cliente

`/conta`, `/conta/perfil`, `/conta/pedidos`, `/conta/pedidos/{orderId}` e `/conta/pedidos/{orderId}/fatura` exigem `tenant.customer.auth`. Sem cliente: página redireciona à home com flash; `POST /livewire/update` é 403. A fatura não é componente: deslogado redireciona e não recebe PDF.

Os quatro usam `AuthenticatesTenantCustomer`. O snapshot do Livewire reidrata `Customer` sem o scope e sobrevive a logout. Escrever ou ler dados da conta usa a instância que o guard devolve nesta request, nunca `$this->customer` do snapshot. Cliente da sessão diferente do snapshot, ou de outra loja: 403.

`Index` lista 5 pedidos do cliente re-resolvido, mais recentes primeiro, e repete a checagem no `render`. O cumprimento e o subtítulo ficam no topo da coluna de conteúdo, fora do cartão. Sair não fica nesse cabeçalho. Na conta, com snapshot, a linha mostra o dia `d/m/Y` e o `label` (`meta.scheduling.option.label`). Sem snapshot, a coluna Data segue `created_at`. A linha abre a ficha. `Profile::save()` grava nome, e-mail e telefone nessa instância. Telefone aqui é obrigatório, canônico e único na loja (`UniqueCustomerPhone`, ignora o próprio). No checkout o telefone é opcional: quem edita cadastro já preenchido é o perfil (e o admin), não o checkout.

`Orders` (`tenant.account.orders`) lista todos os pedidos desse cliente, `created_at` descendente e `number` descendente no empate, sem `limit` e sem página. A linha traz número, o mesmo `created_at` (`d/m/Y H:i`, sem converter fuso), status e total, e abre a ficha. Não copia o agendamento. Sem pedido, o texto é o do Início: «Você ainda não fez nenhum pedido.», sem fatura. Pedido de outra pessoa não entra. O menu Minha Conta é o partial `menu`: Início, Meus Dados, Pedidos e, depois de uma linha, Sair. O botão aparece uma vez nesse menu, nas quatro telas. O Início não repete Sair no `x-page-header`.

`OrderShow` (`tenant.account.orders.show`) é a ficha, `GET /{tenant}/conta/pedidos/{orderId}`. O parâmetro é o id. A busca é `Order::query()->forTenant` do tenant desta request (`TenantContext`, não o model do snapshot), `where('id', $orderId)`, `where('customer_id', $customer->id)` e `firstOrFail()`, com `items` e `orderCoupons`. O cliente é o que o guard devolve nesta request. Não usa `OrderPolicy`. Não há propriedade pública de status, item, total ou pagamento, nem método que grave o pedido. O único método público a mais é `logout()`, o da trait. Mostra o número, o mesmo `created_at`, o status, os itens (nome, quantidade, preço da linha e a observação do item quando houver), o subtotal, o desconto quando `discount_cents` é maior que zero (códigos de `orderCoupons` com desconto maior que zero, na ordem de `position`), a taxa no critério da fatura (entrega sempre, inclusive zero, com `via` e `meta.fulfillment.region_name` quando o nome é string; retirada só se a taxa é maior que zero), o total, `FulfillmentType::label()`, o endereço só na entrega, o dia combinado quando houver, o método quando houver e as observações quando houver. Nome, telefone e endereço são os gravados no pedido. O CPF gravado aparece com `CpfCnpj::format` na view; sem CPF, a linha não aparece. A ficha não edita o documento. Método conhecido usa `PaymentMethod::tryFrom()` e `label()`; outro texto sai como gravado; sem método, a linha não aparece. O dia é `scheduled_on` em `d/m/Y` sem converter fuso; sem `scheduled_on` e com `scheduled_for`, é o dia desse instante no fuso de `SchedulingService::timezone()`. `meta.scheduling.option.label` string entra na mesma linha (Data de entrega ou Data de retirada). Pedido cancelado abre. Pedido de outra pessoa, de outra loja, inexistente ou com `customer_id` null é 404. Deslogado não abre. O menu destaca Pedidos. Sair está no menu da ficha, uma vez, e não no cabeçalho da ficha. Baixar fatura aponta para `tenant.account.orders.invoice`. O Início e a lista não têm esse link.

`LoginPopup` fica disponível sem o guard `customer`. Abre sozinho se não há cookie `login_popup_dismissed_{tenantId}`. O botão Conta do header, sem cliente, dispara `open-login` e o popup aparece na hora, mesmo depois de dispensado. O popup tem o segundo passo, o código digitado não é propriedade pública, e fechar no primeiro passo continua sem sessão. Pedir o código não cria cliente; acertar, ou entrar sem remetente, enfileira o cookie de 90 dias. `dismiss` enfileira o cookie de 1 dia. Sair é `logout()` na trait `AuthenticatesTenantCustomer`, nos quatro componentes da conta. Resolve o cliente pelo guard, chama `CustomerAuthService::logout()` com o `session_token` e enfileira `deleteCookie()`, e volta à home da loja. Não há rota de logout; o serviço continua o único emissor do cookie.

## Como Usar

- Propriedade pública é o que o cliente pode alterar, inclusive o código do cupom. Total, linhas, taxa, mínimo, desconto e códigos aplicados são `#[Computed]`, relidos de `CartService`, `FulfillmentService` e `CouponService`.
- Dia e opção públicos são revalidados; o payload do calendário é computado; `TenantHelper::isOpen()` continua sem recusar o pedido.
- Pagamento online com total acima de zero não nasce no componente. `payOnline()` com total zero não dispara `checkout-mp-pay`: grava o pedido e volta à home. Com total acima de zero, valida o dia junto do recebimento e dispara `checkout-mp-pay` com `schedule` irmão de `fulfillment`. Desligado, manda vazio. O POST está em `resources/views/livewire/tenant/checkout.blade.php` e encaminha esse campo. Não mova esse script para `app.js` como limpeza. Os nomes `checkout-mp-*` são históricos e o payload vale para os dois gateways (`provider` + `flow`). O Brick fica no ramo `mercadopago`. O `tokenizecard.js` só entra no cartão do Pagar.me.
- Pedido manual chama `OrderService::createFromCart`. Não grave `Order` no componente.
- Conta usa `AuthenticatesTenantCustomer`. Leia e grave o `Customer` que o guard devolveu nesta request. `$this->customer` do snapshot sobrevive a logout e vem sem scope.
- `TenantHelper::isOpen()` é texto de header. Não trave carrinho nem checkout com ele.
- Telefone do checkout é opcional. Telefone do perfil é obrigatório. Reabrir mostra a máscara e o gravado é o canônico. Não unifique os dois sem decisão de produto.
- O CPF do checkout é obrigatório no manual e no online. A propriedade é `customer_document`. `createFromCart` lê `document`. O input tem `data-cpf-mask`. A máscara só formata.
- A ficha do pedido não grava status, item, total nem pagamento. A busca repete `forTenant` e o `customer_id` do guard. Não use `OrderPolicy`.
- Sair é `logout()` na trait `AuthenticatesTenantCustomer`. Não crie rota: o cookie sai só de `CustomerAuthService`. O botão fica uma vez no menu Minha Conta, separado por uma linha, em Início, Meus Dados, Pedidos e na ficha. O header da loja e o `x-page-header` do Início não mostram o botão.
- A seção Sobre lê `settings.store` no `render`. Não é propriedade pública. A view não calcula estoque: o card recebe `out_of_stock`.
- A query `categoria` da ficha é `#[Locked]`, lida no `mount`. Não é campo do cliente e não sai do Referer. A view da ficha não calcula preço nem estoque.

## Exemplo Real

> Antes de implementar, leia:
> - `src/app/Livewire/Tenant/Checkout.php` — estado público, `payOnline`, `placeOrderManual`.
> - `src/resources/views/livewire/tenant/checkout.blade.php` — o POST e os eventos do Brick.
> - `src/app/Livewire/Tenant/Concerns/AuthenticatesTenantCustomer.php` — a conta que não usa o snapshot.
> - `src/app/Livewire/Tenant/ProductShow.php` — `add()` delega ao `CartService`.
> - `src/app/Livewire/Tenant/Account/OrderShow.php` — ficha só leitura; a busca não usa o snapshot.

## Manutenção deste arquivo

> **Limite de 300 linhas.** Se passar, mova o excedente para `tenant-livewire-claude-pt1.md` no mesmo diretório e referencie-o aqui. Continuações `-pt2`, `-pt3` encadeadas. Regra válida para qualquer edição futura.
