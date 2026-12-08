## T1 — Card e sombra — tentativa 1
- Subagente: 669b4418-b460-4194-9ee3-01e7072b154e
- Prova: `docker compose run --no-deps --rm app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest'`
- Resultado: passou
- Arquivos: `src/resources/css/app.css`, `src/resources/views/components/card.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`

17 testes, 104 asserções. O `docker compose exec` não rodou porque a porta 6379 já estava ocupada e o serviço `app` não subiu; a mesma prova rodou com `docker compose run --no-deps`. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O contrato de views não mudou.

## T2 — Menu aberto — tentativa 1
- Subagente: 46d9dde4-45ea-41d2-aeb8-3dd107b85284
- Prova: `docker compose run --no-deps --rm app php artisan test --filter 'AdminNavigationTest|AdminNavTest'`
- Resultado: passou
- Arquivos: `src/app/Support/AdminNavigation.php`, `src/resources/views/components/admin-nav.blade.php`, `src/resources/css/admin.css`, `src/tests/Unit/Support/AdminNavigationTest.php`, `src/tests/Feature/Components/AdminNavTest.php`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/app/Support/CLAUDE.md`

23 testes, 158 asserções. HEAD não mudou. O parágrafo do menu em Support cita os grupos abertos, sem acordeão, e a linha entre eles.

## T3 — Faixa escura e pausa no título — tentativa 1
- Subagente: a7e15727-8221-4648-9aa7-28eb79b673ad
- Prova: `docker compose run --no-deps --rm app php artisan test --filter AdminLayoutTest`
- Resultado: passou
- Arquivos: `src/resources/css/admin.css`, `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/views/components/admin-store-actions.blade.php`, `src/resources/views/components/admin-account.blade.php`, `src/resources/views/livewire/admin/dashboard.blade.php`, `src/resources/js/admin/store-status.js`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/tests/Feature/Components/AdminNavTest.php`, `src/resources/views/CLAUDE.md`, `src/resources/js/CLAUDE.md`

16 testes no `AdminLayoutTest`. O `AdminNavTest` também passou. HEAD não mudou. Views diz que a sidebar é sempre escura e o miolo segue o tema. JS diz que o toast é «A loja aparece fechada.» ou «A loja aparece aberta.» e que o botão é a ação do Dashboard.

## T4 — Cabeçalho de página — tentativa 1
- Subagente: ff84c3ec-7f3e-43e9-89ed-eac4aced8cab
- Prova: `docker compose run --no-deps --rm app php artisan test --filter LayoutComponentsTest`
- Resultado: passou
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`

15 testes, 144 asserções. O caminho só aparece quando a tela passa um. Abaixo de `lg` título e ações empilham. A barra no pé só sai com a marca. HEAD não mudou. O contrato de views não mudou.

## T5 — Caminho e frase das telas — tentativa 1
- Subagente: d23d59c1-294c-49ee-bcce-8cef210aeef2
- Prova: `docker compose run --no-deps --rm app php artisan test --filter ShowcaseAndSettingsValidationMarkupTest`
- Resultado: passou
- Arquivos: formulários de produto, categoria, vitrine, cupom e cliente; `orders/show`; as telas em `livewire/admin/tenant/`; conta `profile`, `orders`, `order-show`; `ShowcaseAndSettingsValidationMarkupTest.php`

36 testes, 724 asserções. HEAD não mudou. O contrato das pastas não mudou.

## T6 — Login do painel — tentativa 1
- Subagente: d1d1bec6-8c88-4b6d-b412-638e57245edd
- Prova: `docker compose run --no-deps --rm app php artisan test --filter AdminLoginMarkupTest`
- Resultado: passou
- Arquivos: `src/resources/views/admin/auth/login.blade.php`, `src/tests/Feature/Admin/AdminLoginMarkupTest.php`

6 testes, 79 asserções. Senha errada marca o campo. A tela não tem a faixa do painel. HEAD não mudou. O contrato não mudou.

## T7 — Linha que abre — tentativa 1
- Subagente: 59c9946e-63ae-4302-a294-5db558c97683
- Prova: `docker compose run --no-deps --rm app php artisan test --filter AdminIndexRowTest`
- Resultado: passou
- Arquivos: índices de produtos, categorias, clientes, pedidos, cupons e vitrines; `src/tests/Feature/Admin/AdminIndexRowTest.php`

6 testes, 149 asserções. A linha abre edição ou ficha. Ativar, desativar e excluir ficam num menu. HEAD não mudou. O contrato não mudou.

## T8 — Lista vazia — tentativa 1
- Subagente: 5ad3cd9a-8e33-47cb-b161-a4fa6d39d398
- Prova: `docker compose run --no-deps --rm app php artisan test --filter AdminEmptyStateTest`
- Resultado: passou
- Arquivos: `payment-settings`, `schedule-settings`, `delivery-settings`, `coupons/form`, `showcases/form`, `products/form`, `src/tests/Feature/Admin/AdminEmptyStateTest.php`

6 testes, 89 asserções. Cada vazio usa `x-empty-state` com a frase que já existia. HEAD não mudou. O contrato de views não mudou.

## T99 — Ajustes de interface depois da T8 — tentativa 1
- Subagente: nenhum (feito neste chat)
- Prova: `docker compose run --no-deps --rm app php artisan test --filter 'AdminLayoutTest|AdminIndexRowTest|AdminActionsAuthorizationTest|OrderInvoiceTest::test_the_store_order_page_and_the_list_link_the_invoice|LivewireAdminAuthorizationAuditTest|SchedulingOrderDisplayTest|CustomerOrdersTest|ShowcaseAndSettingsValidationMarkupTest|ConfirmActionTest'`
- Resultado: passou
- Arquivos: `src/resources/css/admin.css`, `src/resources/css/app.css`, `src/resources/js/livewire-ui.js`, `src/resources/js/admin/index.js`, `src/resources/js/admin/toast.js`, `src/resources/js/app.js`, `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/views/layouts/app.blade.php`, `src/resources/views/components/request-loader.blade.php`, `src/resources/views/components/confirm-modal.blade.php`, índices e formulários do admin, `src/app/Livewire/Admin/Orders/Index.php`, `src/app/Livewire/Admin/Concerns/FlashesToast.php`, `src/app/Providers/AppServiceProvider.php`, testes de layout, linha e fatura, `CLAUDE.md` de views, JS e admin

Pedido direto, fora da fila T1–T16. A linha da lista abre a ficha pela célula inteira; a coluna Ações fica por cima e cada item do menu tem ícone. Novo produto, Nova categoria, Nova vitrine e Novo cupom ganharam o sinal de mais; Novo cliente continua com o ícone de pessoa.

Pedidos: a coluna Ações cancela se pendente ou confirmado, confirma se pendente, conclui se confirmado e baixa a fatura. O método na tabela usa o rótulo do cliente (`PIX (Mercado Pago)`), não o código interno. O campo Método da ficha continua o código gravado. Voltar saiu das telas que já têm caminho. Baixar fatura tem ícone.

Horários: Pausar Pedidos ficou à direita do título. A barra fixa no pé saiu. O botão do Dashboard e o de Horários só aparecem com o controle de horário ligado e o fechamento automático marcado.

A faixa tem a altura da janela e o miolo da página rola dentro da coluna. O degradê do menu some no topo e no fim do scroll. Salvar, erro, ativar, desativar, excluir e mudar status do pedido saem em toast. O loader cobre a tela no POST de uma ação e também quando um link troca de página; some quando a resposta ou a página nova chega. Excluir, cancelar e remover credencial abrem o modal da plataforma em vez do alerta do navegador.

`CouponDeleteTest::test_recorded_order_keeps_code_discount_and_fee_and_reopens_with_the_coupon_deleted` falhou com «Informe um CPF válido.» em `OrderService::createFromCart`, antes do delete do cupom. Não entra nesta tarefa.

## T9 — Largura no celular — tentativa 1
- Subagente: 90d0e01c-f61e-40ff-9662-87ed122527ae
- Prova: `docker compose exec app php artisan test --filter ResponsiveMarkupTest`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/admin/tenant/business-hours.blade.php`, `src/resources/views/livewire/admin/showcases/index.blade.php`, `src/resources/views/livewire/tenant/cart.blade.php`, `src/tests/Feature/Admin/ResponsiveMarkupTest.php`, `src/resources/views/CLAUDE.md`

4 testes, 64 asserções. O dia de Horários empilha (`col-12 col-md-3` e `col-12 col-md-2`). A linha da vitrine quebra e a alça continua fora do link. A linha do carrinho quebra e guarda miniatura e quantidade. Os totais do pedido já usavam `.min-w-280` fora da tabela que rola. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase do celular.

## T10 — Cabeçalho da loja — tentativa 1
- Subagente: 0c53ee77-0b52-4381-910b-87c23cd128e4
- Prova: `docker compose exec app php artisan test --filter CartMinimumAndHeaderTest`
- Resultado: passou
- Arquivos: `src/resources/views/components/tenant-header.blade.php`, `src/tests/Feature/Storefront/CartMinimumAndHeaderTest.php`, `src/resources/views/CLAUDE.md`

10 testes, 75 asserções. A linha identidade/ações quebra (`flex-wrap`). Carrinho e conta continuam. Aberto/Fechado, prazo, taxa e mínimo só entram quando a loja já os mostra. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase da quebra.

## T11 — Grade e Sobre — tentativa 1
- Subagente: 58031a41-2106-4ac1-96db-ce0b856aafc9
- Prova: `docker compose exec app php artisan test --filter 'StorefrontCatalogMarkupTest|TenantThemeRenderTest|ThemeClassesTest'`
- Resultado: passou
- Arquivos: `src/app/Livewire/Tenant/Home.php`, `src/app/Livewire/Tenant/CategoryShow.php`, `src/resources/views/livewire/tenant/home.blade.php`, `src/resources/views/livewire/tenant/category-show.blade.php`, `src/resources/views/livewire/tenant/partials/catalog-card.blade.php`, `src/resources/js/carousel.js`, `src/resources/css/app.css`, `src/tests/Feature/Storefront/StorefrontCatalogMarkupTest.php`, `src/tests/Feature/Storefront/StorefrontMarkupContractTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/resources/js/CLAUDE.md`

22 testes, 212 asserções. «Sobre» fica entre o banner e as vitrines quando o interruptor está ligado e há texto; desligado ou vazio, não aparece; outra loja não vê o texto. Home e categoria são grade de foto, nome e preço em cor de texto. Esgotado aparece no card. O carrossel só avança card inteiro. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de Livewire/Tenant tem a frase da leitura no render.

## T12 — Ficha do produto — tentativa 1
- Subagente: c940c5ee-eae8-40a3-b97b-127f542e3b82
- Prova: não rodada
- Resultado: falhou
- Arquivos: nenhum

O plano pede caminho na ficha e não diz o texto dos passos. O Voltar de hoje aponta para a home. Pergunta: o primeiro passo é o nome da loja, «Início», «Vitrine» ou outro? O passo atual é o nome do produto? A categoria entra no meio quando o produto tem uma? HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

## T12 — Ficha do produto — tentativa 2
- Subagente: c940c5ee-eae8-40a3-b97b-127f542e3b82
- Prova: `docker compose exec app php artisan test --filter StorefrontFormValidationMarkupTest`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/tenant/product-show.blade.php`, `src/resources/views/livewire/tenant/category-show.blade.php`, `src/app/Livewire/Tenant/ProductShow.php`, `src/tests/Feature/Storefront/StorefrontFormValidationMarkupTest.php`, `src/tests/Feature/Storefront/StorefrontMarkupContractTest.php`, `src/resources/views/CLAUDE.md`, `src/app/Livewire/Tenant/CLAUDE.md`

12 testes, 187 asserções. A ficha abre com a foto, o caminho e um `h1`. Preço, quantidade e Adicionar vêm em seguida; a descrição fica abaixo. Quantidade inválida marca o campo. O caminho é o nome da loja e o nome do produto. A categoria só entra no meio quando o link da categoria manda a origem. Sem Voltar. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

## T13 — Checkout — tentativa 1
- Subagente: 6e220a11-7acb-42c1-9fae-a5dc4aced534
- Prova: `docker compose exec app php artisan test --filter 'CheckoutOnlineFormMarkupTest|StorefrontFormValidationMarkupTest|CheckoutPixModalMarkupTest'`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/tenant/checkout.blade.php`, `src/resources/views/CLAUDE.md`, `src/tests/Feature/Storefront/CheckoutOnlineFormMarkupTest.php`, `src/tests/Feature/Storefront/StorefrontFormValidationMarkupTest.php`, `src/tests/Feature/Storefront/CheckoutPixModalMarkupTest.php`

31 testes, 377 asserções. Recebimento e método são um grupo com o raio dos cards; o erro marca o grupo. Abaixo de `lg`, cada método ocupa uma linha e o total fica na barra fixa ao lado de Enviar pedido. O WhatsApp sobe acima da barra. Os ids do Pix, o Brick, o `wire:ignore` do cartão e o `<script>` do POST continuam na view. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase dos grupos e da barra.

## T14 — Popup sem favoritos — tentativa 1
- Subagente: 0c1c5bff-9f2f-4b05-bd1f-af201c54102f
- Prova: `docker compose exec app php artisan test --filter StorefrontMarkupContractTest`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/tenant/auth/login-popup.blade.php`, `src/tests/Feature/Storefront/StorefrontMarkupContractTest.php`

7 testes, 85 asserções. O popup lista «Acompanhar seus pedidos» e «Comprar mais rápido» e não lista favoritos. O código continua argumento de `confirm()`, sem `wire:model`. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O contrato das pastas não mudou: o código já não era propriedade pública.

## T15 — Sair da conta — tentativa 1
- Subagente: 8e67ac95-4f9c-47db-9451-a1c064f3a128
- Prova: `docker compose exec app php artisan test --filter AccountMenuTest`
- Resultado: passou
- Arquivos: `src/resources/views/livewire/tenant/account/menu.blade.php`, `src/resources/views/livewire/tenant/account/index.blade.php`, `src/app/Livewire/Tenant/Account/Index.php`, `src/app/Livewire/Tenant/Account/OrderShow.php`, `src/app/Livewire/Tenant/Concerns/AuthenticatesTenantCustomer.php`, `src/tests/Feature/Storefront/AccountMenuTest.php`, `src/tests/Feature/Auth/CustomerLogoutTest.php`, `src/tests/Feature/Auth/CustomerOrdersTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`, `src/app/Services/CLAUDE.md`

2 testes, 142 asserções. Sair aparece uma vez no menu Minha Conta, em Início, Meus Dados, Pedidos e na ficha, depois de uma linha. O Início não repete o botão. O clique resolve o cliente pelo guard, chama `CustomerAuthService::logout` e volta à home. Sem rota nova. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de Livewire/Tenant e o de Services descrevem o botão no menu.

## T16 — Telas da sprint — tentativa 1
- Subagente: ab331293-c0e3-42cf-a158-365f9a1eab12
- Prova: `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`
- Resultado: passou
- Arquivos: `src/e2e/sprint/12-interface.spec.ts`

6 testes. No desktop 1280×800 e no celular 390×844 abriram o login do painel, o Dashboard, o menu, a lista de produtos (a linha abre a edição), Horários, a vitrine, um produto, o carrinho e o checkout. O Dashboard não mostra «Em breve» nem «contadores reais». A sidebar segue escura depois do tema. Os grupos Loja, Contato, Entrega e Pagamentos aparecem com ícone. No celular a página não cresce para o lado e o total fica junto de Enviar pedido. A home mostra Sobre e cards inteiros. O popup não diz «favoritos». Não abre `/`. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. As PNG desta rodada ficam em `.sprint/12-interface/capturas/` e o ignore as deixa de fora do status: `admin-login.png`, `admin-dashboard.png`, `admin-menu.png`, `admin-dashboard-escuro.png`, `admin-produtos.png`, `admin-produto-editar.png`, `admin-horarios.png`, `loja-home.png`, `loja-produto.png`, `loja-carrinho.png`, `loja-checkout.png`, `loja-popup.png`, `m-admin-login.png`, `m-admin-dashboard.png`, `m-admin-menu.png`, `m-admin-menu-escuro.png`, `m-admin-produtos.png`, `m-admin-produto-editar.png`, `m-admin-horarios.png`, `m-loja-home.png`, `m-loja-produto.png`, `m-loja-carrinho.png`, `m-loja-checkout.png`, `m-loja-popup.png`.

## T17 — Miolo terciário — tentativa 1
- Subagente: 8addc595-3a71-42d0-abd1-c00d5802c344
- Prova: `docker compose exec app php artisan test --filter AdminLayoutTest`
- Resultado: passou
- Arquivos: `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/resources/views/CLAUDE.md`

17 testes, 197 asserções. No tema claro o `body` do painel é `bg-body-tertiary` e `.admin-main` usa `--bs-tertiary-bg`. O card do miolo fica em `--bs-body-bg`. A sidebar continua `#141414`. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase do miolo terciário.

## T18 — Coluna de configuração — tentativa 1
- Subagente: e7c33921-6fdc-4a97-a8ed-49f9d8a430d7
- Prova: `docker compose exec app php artisan test --filter 'ShowcaseAndSettingsValidationMarkupTest|AdminLayoutTest'`
- Resultado: passou
- Arquivos: `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/resources/views/CLAUDE.md`

55 testes, 980 asserções. Informações, aparência, endereço, horários, SEO, URL, contato, WhatsApp, redes, entrega, agendamento e pagamentos entram em `.admin-settings-column` com `max-width: 40rem`. Lista, ficha de pedido e pagamento de pedido continuam na largura do miolo. O fundo terciário e a faixa `#141414` ficaram. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase da coluna.

## T19 — Salvar no pé — tentativa 1
- Subagente: 722606ac-b055-48d3-8b08-ea6b8881b50f
- Prova: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Resultado: passou
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/resources/views/livewire/admin/tenant/schedule-settings.blade.php`, `src/resources/views/livewire/admin/tenant/delivery-settings.blade.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/resources/views/CLAUDE.md`

55 testes, 1057 asserções. Em Agendamento, Retirada e Entrega e Pagamentos o Salvar está na barra `sticky` e nasce oculto enquanto o formulário está igual ao que a página abriu. O toast de sucesso vira a nova base. Em Pagamentos cada aba de gravação tem a própria ação; a aba Histórico não tem barra. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase da barra.

## T20 — Mapa da pausa em Horários — tentativa 1
- Subagente: bbec2e08-817e-4cf8-aa37-dd5a351836ae
- Prova: `grep -F -n "A mesma condição mostra Pausar Pedidos à direita do título de Horários." src/resources/views/CLAUDE.md`
- Resultado: passou
- Arquivos: `src/resources/views/CLAUDE.md`

A frase está na linha 31. «esconde o botão de Horários» saiu. Com horário habilitado e fechamento automático ligados, o mapa diz que o Dashboard mostra Pausar à direita do título e que Horários mostra «Pausar Pedidos» no mesmo lugar. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

## T21 — Barra de salvar fora da sidebar — tentativa 1
- Subagente: 508fa1b1-7ef6-403a-a8a7-92beb686d3a6
- Prova: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Resultado: passou
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Components/LayoutComponentsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/resources/views/CLAUDE.md`

55 testes, 1077 asserções. A barra `admin-save-bar` continua `fixed-bottom` e, a partir de `lg`, o `left` é `16rem`, a largura da faixa. Limpa, segue oculta. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou. O `CLAUDE.md` de views tem a frase do recuo.

## T22 — Mensagem do nome no produto — tentativa 1
- Subagente: 5e80af4b-1fa5-445d-8fc3-65ce5ee0a7dc
- Prova: `docker compose exec app php artisan test --filter ProductFormValidationMarkupTest`
- Resultado: passou
- Arquivos: `src/tests/Feature/Admin/ProductFormValidationMarkupTest.php`

17 testes, 133 asserções. Nome vazio marca `#name` e o feedback compara com `validation.required` usando o atributo traduzido `validation.attributes.name`. A mensagem continua «O campo nome é obrigatório.». HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.
