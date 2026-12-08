# Tarefas — Interface do painel e da loja
Status: aceita

Ordem: T1, T2, T3, T4, T5, T6, T7, T8, T9, T10, T11, T12, T13, T14, T15, T16, T17, T18, T19, T20, T21, T22.

| Id | Depende de |
| --- | --- |
| T1 | nenhuma |
| T2 | nenhuma |
| T3 | T2 |
| T4 | nenhuma |
| T5 | T4 |
| T6 | T1 |
| T7 | nenhuma |
| T8 | nenhuma |
| T9 | T1 |
| T10 | nenhuma |
| T11 | nenhuma |
| T12 | T4 |
| T13 | nenhuma |
| T14 | nenhuma |
| T15 | T4 |
| T16 | T2, T3, T5, T6, T7, T8, T9, T10, T11, T12, T13, T14, T15 |
| T17 | nenhuma |
| T18 | nenhuma |
| T19 | T4 |
| T20 | nenhuma |
| T21 | T19 |
| T22 | nenhuma |

Critérios da spec: 1 em todas, e a tela fecha na T16. 2 em T2 e T3. 3 em T2. 4 em T3. 5 em T1, T6, T7, T8 e T13. 6 em T9 e T16. 7 em T10, T11, T12, T13, T14, T15 e T16. 8 em T10. 9 em T1 e T11. 10 em T9, T10, T13 e T16. 11 em T13. 12 é lacuna.

Lacuna: a página inicial da plataforma. Nenhuma tarefa edita `src/resources/views/platform/` nem o controller dela. A T16 não abre `/`.

## T1 — Card e sombra
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/css/app.css`, `src/resources/views/components/card.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`, `src/tests/Unit/Architecture/ThemeClassesTest.php`
- Prova: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest'`
- Feito quando: o card não usa `shadow-sm`; borda, raio e sombra larga vêm do CSS compartilhado; `.min-w-280` cabe na largura; o diff não introduz `bg-white`, `bg-black`, `bg-dark`, `text-dark` nem `#0d6efd`.

Não pintar a sidebar e não mudar `TenantTheme`. A cor da loja continua saindo de `partials/tenant-theme`.

## T2 — Menu aberto
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Support/AdminNavigation.php`, `src/resources/views/components/admin-nav.blade.php`, `src/resources/css/admin.css`, `src/tests/Unit/Support/AdminNavigationTest.php`, `src/tests/Feature/Components/AdminNavTest.php`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/app/Support/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'AdminNavigationTest|AdminNavTest'`
- Feito quando: a ordem é Dashboard, Operação, Catálogo, Loja, Contato, Entrega, Pagamentos; cada item mantém rota, ícone e `can`; quem não pode cupons, pagamentos ou a URL não vê o item; não há acordeão; uma linha separa cada grupo do próximo e o último não tem linha depois.

Não mover Pausar, não escurecer a faixa e não criar tela. O `CLAUDE.md` de Support troca o parágrafo do menu. `AdminLayoutTest` deixa de exigir `collapse` só o bastante para a suíte não quebrar; o resto da faixa é a T3.

## T3 — Faixa escura e pausa no título
- Estado: feita
- Depende de: T2
- Arquivos: `src/resources/css/admin.css`, `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/views/components/admin-store-actions.blade.php`, `src/resources/views/components/admin-account.blade.php`, `src/resources/views/livewire/admin/dashboard.blade.php`, `src/resources/js/admin/store-status.js`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/resources/views/CLAUDE.md`, `src/resources/js/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter AdminLayoutTest`
- Feito quando: a sidebar e a barra do celular continuam escuras com o tema claro e com o escuro; no topo estão o favicon (ou a inicial), o nome em branco e «Ver loja»; no pé, numa linha, o nome de quem entrou, o tema e o Sair só com ícone; Pausar está à direita do título do Dashboard, some da sidebar, e o toast diz «A loja aparece fechada.» ou «A loja aparece aberta.»; o POST da pausa não muda.

O `main` deixa de ser `container`. Não consultar pedido nem catálogo. Não há par `Mobile` do botão de pausa. O `CLAUDE.md` de views ganha a frase da sidebar escura. O de JS troca a frase do toast e do lugar do botão.

## T4 — Cabeçalho de página
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`
- Prova: `docker compose exec app php artisan test --filter LayoutComponentsTest`
- Feito quando: o caminho sai acima do `h1` quando a tela passa um; abaixo de `lg` o título e as ações empilham; há um botão cheio; formulário mais alto que a janela gruda esse botão no pé.

Não aplicar o caminho nas telas ainda. Não criar ação nova.

## T5 — Caminho e frase das telas
- Estado: feita
- Depende de: T4
- Arquivos: `src/resources/views/livewire/admin/products/form.blade.php`, `src/resources/views/livewire/admin/categories/form.blade.php`, `src/resources/views/livewire/admin/showcases/form.blade.php`, `src/resources/views/livewire/admin/coupons/form.blade.php`, `src/resources/views/livewire/admin/customers/form.blade.php`, `src/resources/views/livewire/admin/orders/show.blade.php`, `src/resources/views/livewire/admin/tenant/`, `src/resources/views/livewire/tenant/account/orders.blade.php`, `src/resources/views/livewire/tenant/account/profile.blade.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter ShowcaseAndSettingsValidationMarkupTest`
- Feito quando: produto, categoria, vitrine, cupom e cliente mostram lista / Novo ou lista / nome; o pedido do painel mostra Pedidos / número; a conta mostra Conta / Meus Dados, Conta / Pedidos e Conta / Pedidos / número; cada tela de configuração tem uma frase de uma linha. Lista, início, vitrine da loja, carrinho e checkout não ganham caminho.

Não desenhar a ficha do produto da loja. Não mover o Sair da conta.

## T6 — Login do painel
- Estado: feita
- Depende de: T1
- Arquivos: `src/resources/views/admin/auth/login.blade.php`, `src/tests/Feature/Admin/AdminLoginMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter AdminLoginMarkupTest`
- Feito quando: e-mail e senha usam o mesmo campo do painel; credencial inválida marca o campo; o destino do POST é o mesmo. A tela não tem a faixa do painel.

## T7 — Linha que abre
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/livewire/admin/products/index.blade.php`, `src/resources/views/livewire/admin/categories/index.blade.php`, `src/resources/views/livewire/admin/customers/index.blade.php`, `src/resources/views/livewire/admin/orders/index.blade.php`, `src/resources/views/livewire/admin/coupons/index.blade.php`, `src/resources/views/livewire/admin/showcases/index.blade.php`, `src/tests/Feature/Admin/AdminIndexRowTest.php`
- Prova: `docker compose exec app php artisan test --filter AdminIndexRowTest`
- Feito quando: a linha de produtos, categorias, clientes, pedidos e cupons abre a ficha ou a edição; ativar, desativar e excluir continuam na linha, num controle só; o botão cheio da página é o Novo, quando a tela já tem esse trabalho; na vitrine a alça de arraste continua e o nome abre a edição.

Não mudar o que ativar ou excluir grava.

## T8 — Lista vazia
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/resources/views/livewire/admin/tenant/schedule-settings.blade.php`, `src/resources/views/livewire/admin/tenant/delivery-settings.blade.php`, `src/resources/views/livewire/admin/coupons/form.blade.php`, `src/resources/views/livewire/admin/showcases/form.blade.php`, `src/resources/views/livewire/admin/products/form.blade.php`, `src/tests/Feature/Admin/AdminEmptyStateTest.php`
- Prova: `docker compose exec app php artisan test --filter AdminEmptyStateTest`
- Feito quando: prévia sem método, folga nenhuma, bairro nenhum, produto ou categoria nenhum no cupom, produto nenhum na vitrine e categoria nenhuma no produto usam `x-empty-state`, com a frase que já existe e o próximo passo que a tela já oferece.

Não criar botão de um trabalho que a tela não tinha.

## T9 — Largura no celular
- Estado: feita
- Depende de: T1
- Arquivos: `src/resources/views/livewire/admin/tenant/business-hours.blade.php`, `src/resources/views/livewire/admin/showcases/index.blade.php`, `src/resources/views/livewire/admin/orders/show.blade.php`, `src/resources/views/livewire/tenant/account/order-show.blade.php`, `src/resources/views/livewire/tenant/cart.blade.php`, `src/tests/Feature/Admin/ResponsiveMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter ResponsiveMarkupTest`
- Feito quando: o dia do horário empilha; a linha da vitrine quebra e o arraste continua; o total do pedido e a linha do carrinho cabem na largura. A tabela que já rola por dentro continua rolando por dentro.

## T10 — Cabeçalho da loja
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/components/tenant-header.blade.php`, `src/tests/Feature/Storefront/CartMinimumAndHeaderTest.php`
- Prova: `docker compose exec app php artisan test --filter CartMinimumAndHeaderTest`
- Feito quando: a linha do cabeçalho quebra e carrinho e conta continuam visíveis; Aberto/Fechado, prazo, taxa e mínimo só aparecem quando a loja já os mostra.

Não mudar o rodapé, o contato nem a regra do botão de WhatsApp.

## T11 — Grade e Sobre
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/app/Livewire/Tenant/Home.php`, `src/resources/views/livewire/tenant/home.blade.php`, `src/resources/views/livewire/tenant/category-show.blade.php`, `src/tests/Feature/Storefront/StorefrontCatalogMarkupTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'StorefrontCatalogMarkupTest|TenantThemeRenderTest|ThemeClassesTest'`
- Feito quando: com o interruptor ligado e texto gravado, a home mostra «Sobre» entre o banner e as vitrines; desligado ou vazio, a seção não aparece; outra loja não vê esse texto; home e categoria são grade de foto, nome e preço em cor de texto; o carrossel só mostra card inteiro; esgotado aparece no card. A cor da loja não muda.

O texto é lido no render, sem propriedade pública. A home não ganha outro `h1`.

## T12 — Ficha do produto
- Estado: feita
- Depende de: T4
- Arquivos: `src/resources/views/livewire/tenant/product-show.blade.php`, `src/tests/Feature/Storefront/StorefrontFormValidationMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter StorefrontFormValidationMarkupTest`
- Feito quando: a ficha tem caminho, um `h1`, foto, nome, preço, quantidade e Adicionar na cor da loja; a descrição vem abaixo; quantidade inválida marca o campo.

Não calcular preço nem estoque na view.

## T13 — Checkout
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/livewire/tenant/checkout.blade.php`, `src/tests/Feature/Storefront/CheckoutOnlineFormMarkupTest.php`, `src/tests/Feature/Storefront/StorefrontFormValidationMarkupTest.php`, `src/tests/Feature/Storefront/CheckoutPixModalMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter 'CheckoutOnlineFormMarkupTest|StorefrontFormValidationMarkupTest|CheckoutPixModalMarkupTest'`
- Feito quando: recebimento e método são um grupo com o mesmo raio dos cards; o erro marca o grupo; no celular os métodos ficam um por linha e o total aparece junto de Enviar pedido; o WhatsApp não cobre método nem essa barra. Os ids do Pix, o Brick, o `wire:ignore` do cartão e o `<script>` do POST continuam nesta view.

Não editar serviço de pedido, pagamento, cupom, estoque, entrega nem agendamento.

## T14 — Popup sem favoritos
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/livewire/tenant/auth/login-popup.blade.php`, `src/tests/Feature/Storefront/StorefrontMarkupContractTest.php`
- Prova: `docker compose exec app php artisan test --filter StorefrontMarkupContractTest`
- Feito quando: o popup lista «Acompanhar seus pedidos» e «Comprar mais rápido» e não lista favoritos. O código continua argumento de `confirm()`, sem `wire:model`.

## T15 — Sair da conta
- Estado: feita
- Depende de: T4
- Arquivos: `src/resources/views/livewire/tenant/account/menu.blade.php`, `src/app/Livewire/Tenant/Account/Index.php`, `src/app/Livewire/Tenant/Account/Profile.php`, `src/app/Livewire/Tenant/Account/Orders.php`, `src/app/Livewire/Tenant/Account/OrderShow.php`, `src/tests/Feature/Storefront/AccountMenuTest.php`, `src/app/Livewire/Tenant/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter AccountMenuTest`
- Feito quando: Sair aparece uma vez no menu Minha Conta, em Início, Meus Dados, Pedidos e na ficha, separado por uma linha; o Início não repete o botão; o clique resolve o cliente pelo guard, chama `CustomerAuthService::logout` e volta à home. Sem rota nova.

## T16 — Telas da sprint
- Estado: feita
- Depende de: T2, T3, T5, T6, T7, T8, T9, T10, T11, T12, T13, T14, T15
- Arquivos: `src/e2e/sprint/12-interface.spec.ts`
- Prova: `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`
- Feito quando: no desktop 1280×800 e no celular 390×844, o login do painel, o Dashboard, o menu, uma lista, Horários, a vitrine, um produto, o carrinho e o checkout abrem; cada tela grava PNG em `capturas/`; o Dashboard não diz «Em breve» nem «contadores reais»; a sidebar segue escura depois de alternar o tema; os grupos Loja, Contato, Entrega e Pagamentos aparecem com ícone; a linha de Produtos abre a edição; no celular a página não cresce para o lado e o total aparece junto de Enviar pedido; a home mostra Sobre e cards inteiros; o popup não diz «favoritos». Não abre `/`.

A prova é a linha `E2E da sprint` do `CLAUDE.md` da raiz. Sem `E2E_CAPTURA` o spec falha. Não usar `toHaveScreenshot` nem `e2e:update`. Não colocar o Playwright no CI.

## T17 — Miolo terciário
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Admin/AdminLayoutTest.php`, `src/resources/views/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter AdminLayoutTest`
- Feito quando: no tema claro o miolo do painel usa `--bs-body-tertiary` e o card continua em `--bs-body`. A sidebar escura não muda. Lista, ficha e pagamento continuam na largura da coluna.

O aceite 1 pede a casca do plano. O `body` do painel está `bg-body` e `.admin-main` não pinta fundo, então o miolo fica branco.

## T18 — Coluna de configuração
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/layouts/tenant-admin.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/resources/views/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter ShowcaseAndSettingsValidationMarkupTest`
- Feito quando: o formulário de configuração fica numa coluna de cerca de 40rem. Lista, ficha de pedido e pagamentos de pedido continuam na largura da coluna.

Não há `40rem` no painel. Em 1280×800 o card de Horários ocupa a coluna inteira.

## T19 — Salvar no pé
- Estado: feita
- Depende de: T4
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/resources/views/livewire/admin/tenant/schedule-settings.blade.php`, `src/resources/views/livewire/admin/tenant/delivery-settings.blade.php`, `src/resources/views/livewire/admin/tenant/payment-settings.blade.php`, `src/tests/Feature/Components/LayoutComponentsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Feito quando: em Agendamento, Retirada e Entrega e Pagamentos, a ação de salvar gruda no pé quando o formulário passa da janela e some quando não há mudança.

Essas três telas marcam `sticky` num `x-page-header` sem ações. O Salvar continua dentro do formulário.

## T20 — Mapa da pausa em Horários
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/resources/views/CLAUDE.md`
- Prova: `grep -F -n "A mesma condição mostra Pausar Pedidos à direita do título de Horários." src/resources/views/CLAUDE.md`
- Feito quando: o mapa deixa de dizer que a condição do Dashboard esconde o botão de Horários. A frase nova diz que a mesma condição mostra Pausar Pedidos à direita do título de Horários.

A linha 31 diz que a condição esconde o botão. A tela e a linha 45 mostram o botão ao lado do título.

## T21 — Barra de salvar fora da sidebar
- Estado: feita
- Depende de: T19
- Arquivos: `src/resources/views/components/page-header.blade.php`, `src/resources/css/admin.css`, `src/tests/Feature/Components/LayoutComponentsTest.php`, `src/tests/Feature/Admin/ShowcaseAndSettingsValidationMarkupTest.php`, `src/resources/views/CLAUDE.md`
- Prova: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ShowcaseAndSettingsValidationMarkupTest'`
- Feito quando: com o formulário sujo, a barra de salvar fica no pé do miolo e o nome, o tema e o Sair da sidebar continuam visíveis. Limpa, a barra continua oculta.

`fixed-bottom` ocupa a largura da janela com `z-index` acima do pé da sidebar. A barra cobre esse pé.

## T22 — Mensagem do nome no produto
- Estado: feita
- Depende de: nenhuma
- Arquivos: `src/tests/Feature/Admin/ProductFormValidationMarkupTest.php`
- Prova: `docker compose exec app php artisan test --filter ProductFormValidationMarkupTest`
- Feito quando: nome vazio marca `#name` e o `invalid-feedback` irmão diz «O campo nome é obrigatório.». A tela não passa a dizer «name».

O teste compara com `trans('validation.required', ['attribute' => 'name'])`, que não usa o atributo traduzido. A tela já mostra «nome».
