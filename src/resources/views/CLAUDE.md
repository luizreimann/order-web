# Views

Gaveta de markup. Regra de negócio não nasce aqui. O que cada tela grava está em `src/app/Livewire`. Este arquivo é a casca: os dois layouts, os partials que eles incluem, a landing e os poucos componentes que têm contrato.

`livewire/**` só desenha. `btn`, `card`, `confirm-action`, `confirm-modal`, `data-table`, `empty-state`, `form-check`, `form-field`, `form-select`, `inline-loader`, `loader`, `page-header`, `request-loader`, `section-title`, `toast-container` não têm regra de domínio.

## Layouts

`layouts/app.blade.php` é a loja. Exige o middleware `tenant` (compartilha `currentTenant`). Sem tenant, o header, o modal e o popup de login não entram. O carrinho do header é `CartService::count` (linhas válidas, não a soma). Vite: `app.css` e `app.js`.

`layouts/tenant-admin.blade.php` é o painel. Também inclui `partials/tenant-theme` (a cor da loja vale no admin) e não inclui `tenant-meta` (sem Analytics). Menu: `src/app/Support/CLAUDE.md`. O único script inline é o que aplica `data-bs-theme` antes do paint, lendo `localStorage.theme` (`light` ou `dark`; senão o esquema do sistema). O resto do JS está em `resources/js/admin/`. Tema claro/escuro não é a cor da loja. A sidebar do painel é sempre escura, no tema claro e no escuro. O miolo segue o tema e usa a superfície terciária (`bg-body-tertiary` no `body` e `--bs-tertiary-bg` em `.admin-main`), a mesma da loja. O card do miolo fica em `--bs-body-bg`. A faixa tem a altura da tela e largura fixa: o meio rola, o topo e o pé ficam visíveis. O miolo usa a largura da coluna, sem `container`. Informações, aparência, endereço, horários, SEO, URL, contato, WhatsApp, redes, entrega, agendamento e pagamentos entram em `.admin-settings-column` (`max-width: 40rem`). Lista, ficha de pedido e pagamento de pedido não entram nessa coluna.

## Tema, SEO, rodapé

`partials/tenant-theme.blade.php` é o único lugar que escreve cor e fonte em CSS. Tudo passa por `TenantTheme`. Não interpolar coluna nem `settings` direto num `<style>`. Vale em `:root` e em `[data-bs-theme="light"]`, senão o preview da personalização perde a cor. `--bs-secondary-rgb` e `.badge.bg-secondary` não recebem a cor da loja (D8: status neutro).

`partials/tenant-meta.blade.php` usa `TenantHelper::getSeoData`. Título: o da página Livewire mais o nome da loja, ou o `meta_title`, ou o nome. Descrição: `meta_description` ou `store.short_description`. Imagem: og, senão banner, senão logo. Analytics só se `GoogleAnalyticsId::valid` devolve o id; no JS entra por `Js::from`, não por interpolação. Favicon sai de `theme.favicon_path`.

`partials/tenant-footer.blade.php` e `components/contact-modal.blade.php` só leem `TenantHelper` (contato, endereço, redes, horário). Telefone válido aparece com DDD (`displayPhone`); texto que não é telefone continua visível. O `href` do telefone continua discável. Endereço só aparece com `show_on_storefront`. Horário "aberto" no header é `isOpen` e não trava pedido.

`components/whatsapp-button.blade.php` só renderiza com `contact.show_whatsapp_button` e URL. `components/tenant-header.blade.php` mostra logo ou nome, badge aberto/fechado, taxa, mínimo, prazo, carrinho e conta. No celular, o logo e os três botões ficam na mesma linha (`flex-nowrap`); prazo, taxa e mínimo ficam na linha de baixo. Sem cliente, Conta é um botão (`data-open-login`) que abre o popup e não navega. O texto de Horário, Carrinho e Conta continua oculto abaixo de `md`. Aberto/Fechado, prazo, taxa e mínimo só entram quando a loja já os mostra.

`components/status-badge.blade.php` exige enum com `label()` e `variant()`, ou o bool `active`. Variantes aceitas: success, warning, info, secondary, light, dark. `primary` e `danger` caem em secondary. A cor do status mora no enum.

## Admin fora do menu

`components/admin-store-actions.blade.php`: topo da faixa. Favicon da loja, ou a inicial do nome. Nome em branco. «Ver loja» em cinza claro abre `/{slug}` em outra aba e não passa pelo gate. Não desenha Pausar.

`components/admin-account.blade.php`: pé da faixa, numa linha. Nome de `tenantAdmin`, botão de tema (`resources/js/admin/theme.js`, ids `themeToggleBtn` e `themeToggleBtnMobile`) e POST de logout só com ícone e nome acessível. Ids do offcanvas levam sufixo `Mobile`.

Pausar fica no Dashboard, à direita do título, só com `toggleStoreStatus`, e só quando o horário está habilitado e o fechamento automático ligado. A mesma condição mostra Pausar Pedidos à direita do título de Horários. Ids `storeStatusBtn` e `storeStatusIcon`. Não há par Mobile. O POST é `tenant.admin.toggle-store-status`. O JS é `resources/js/admin/store-status.js`, no seletor `[data-store-status-toggle]`.

## Landing

`GET /` (`platform.landing`) não tem tenant, não lê loja e não usa `layouts/app`. A view é `platform/landing.blade.php`. Conteúdo de marketing e planos não existem ainda.

## Como Usar

- Regra de negócio não nasce em Blade. A tela que grava está em `src/app/Livewire`. Esta pasta é a casca.
- As fichas do pedido (`livewire/admin/orders/show` e `livewire/tenant/account/order-show`) mostram `CpfCnpj::format` de `customer_document`. Sem CPF, a linha não aparece. Não editam o campo.
- Gaveta: componente sem contrato (`btn`, `card`, `form-field` e os demais citados no topo) não ganha seção aqui.
- Cor e fonte só em `partials/tenant-theme`, via `TenantTheme`. Não interpole coluna nem `settings` num `<style>`. `--bs-secondary-rgb` e `.badge.bg-secondary` não recebem a cor da loja.
- Analytics entra por `Js::from` depois de `GoogleAnalyticsId::valid`. Não concatene o id no script.
- Admin não usa `wire:navigate`. Link de offcanvas não leva `data-bs-dismiss`.
- Página de admin que já tem breadcrumb não leva botão Voltar. A linha da lista abre a ficha pela célula (`admin-cell-link`); o menu da coluna Ações fica por cima. Pausar pedidos fica à direita do título de Horários, sem barra fixa no pé.
- Agendamento, Retirada e Entrega e Pagamentos põem a ação de salvar na barra `sticky` do `x-page-header` (classe `admin-save-bar`). A barra gruda no pé do miolo: a partir de `lg` o `left` é `16rem`, a largura da faixa, e não começa na borda da janela por cima do nome, do tema e do Sair. A view esconde essa barra quando o formulário está igual ao estado de quando a página abriu; o toast de sucesso dessa gravação passa a ser a nova base. O componente não compara nada: só encaminha os atributos do slot `actions`. Na credencial, o segredo continua fora do Livewire e a barra também aparece quando esse campo local tem texto. Horários não usa essa barra.
- A ficha do produto da loja, no computador, põe a foto na coluna da esquerda e o caminho, o `h1`, o preço e Adicionar na da direita (`col-lg-6`). No celular continua uma coluna, a foto primeiro. Preço, quantidade e Adicionar (`btn-primary`) vêm em seguida; a descrição fica abaixo. O caminho começa em Início (home) e segue com o nome do produto. A categoria só entra no meio quando o link da página da categoria informou a origem. Com caminho, não há Voltar nem botão de carrinho ao lado do título. A página da categoria abre com o caminho Início / nome e um `h1`; a descrição fica no subtítulo. Sem Voltar. A view não calcula preço nem estoque.
- No celular, o dia de Horários empilha: o nome é `col-12 col-md-3` e cada hora é `col-12 col-md-2`. A linha da vitrine quebra (`flex-wrap`); a alça `.drag-handle` continua fora do link e o arraste segue nela. O total da ficha do pedido, no painel e na conta, usa `.min-w-280` fora da tabela que rola por dentro. A linha do carrinho quebra; miniatura e quantidade continuam.
- Landing não usa `layouts/app` e não lê tenant. Não "aproveite" o header da loja nela.
- O POST do checkout mora em `livewire/tenant/checkout.blade.php` porque fala com o Brick. O contrato desse POST está em `Livewire/Tenant` e em `Controllers`. Não o mova para `app.js` como organização.
- No checkout, recebimento e método são `x-form-field type="group"` (`.checkout-choice-group`, o mesmo raio do card). A linha sob o nome do método é a instrução gravada no admin; no Pix manual a chave entra nesse texto. O erro põe `is-invalid` nesse grupo. Abaixo de `lg`, cada método ocupa a linha e `#checkoutSubmitBar` fica fixa no pé, com o total ao lado da ação. O WhatsApp sobe acima da barra; o grupo do método não entra debaixo dele. Os ids do Pix, o Brick, o `wire:ignore` do cartão e o `<script>` do POST continuam neste arquivo.

## Exemplo Real

> Antes de implementar, leia:
> - `src/resources/views/layouts/app.blade.php` — a loja, o contador do carrinho, o Vite.
> - `src/resources/views/partials/tenant-theme.blade.php` — o único `<style>` de cor.
> - `src/resources/views/partials/tenant-meta.blade.php` — título, OG e Analytics.
> - `src/resources/views/components/status-badge.blade.php` — variante cai para secondary.
> - `src/resources/views/components/admin-nav.blade.php` — desenha; não lista item.

## Manutenção deste arquivo

> **Limite de 300 linhas.** Se passar, mova o excedente para `views-claude-pt1.md` no mesmo diretório e referencie-o aqui. Continuações `-pt2`, `-pt3` encadeadas. Regra válida para qualquer edição futura.
