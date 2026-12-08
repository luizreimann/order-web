# Plano — Interface do painel e da loja
Status: aceita
Spec: spec.md

A lista abaixo é a lista fechada da spec. Cada item diz a tela, a tarefa, o que atrapalha e o que a pessoa passa a ver. Item que não está aqui não entra. Nenhuma tela de configuração se funde com outra: cada `save()` continua dono do bloco que já grava.

A cor e a fonte da loja saem só de `TenantTheme`. Não nasce fonte nova nem cor de marca em hexadecimal. O Bootstrap continua por baixo, mas a casca deixa de parecer o accordion e o `btn-outline` de fábrica.

O miolo do painel e o fundo da loja usam `--bs-body-tertiary`. Os cards usam `--bs-body`, com borda de `--bs-border-color`, raio maior e sombra larga e baixa, iguais no painel e na loja. O item ativo e o botão primário continuam na cor da loja. Proibido neste diff: `bg-white`, `bg-black`, `bg-dark`, `text-dark` e `#0d6efd` (`ThemeClassesTest`). A sidebar escura sai de uma cor fixa em `admin.css`, não dessas classes.

A sidebar do painel é sempre escura, no tema claro e no escuro, com largura fixa e altura da tela. O meio rola; o topo e o pé ficam visíveis. O miolo é que acompanha `localStorage.theme`. No topo: o favicon da loja, o nome em branco e, em cinza claro, «Ver loja». Cada item do menu tem o ícone que já tem hoje. O nome do grupo é pequeno e discreto. O item ativo é uma pílula na cor da loja. No pé, numa linha só: o nome de quem entrou, o botão de tema e o Sair só com o ícone, sem a palavra. `Pausar` não fica na sidebar. Fica no título do Dashboard, à direita. Não há acordeão. Tela que está dentro de outra mostra o caminho acima do título.

O miolo do painel deixa o `container` central. Lista, ficha e pagamento usam a largura da coluna. Formulário de configuração fica numa coluna de leitura, cerca de 40rem. Cada página tem um botão primário. Os outros ficam quietos. Formulário mais alto que a tela gruda a barra de salvar no pé. Na loja, home e categoria viram grade de card (foto, nome, preço). A cor da loja fica no botão de comprar, não em todo preço e link. No celular, o checkout é uma coluna e o total fica junto de Enviar pedido.

## Onde

- `src/resources/css/admin.css` — casca do painel. A sidebar usa cor escura fixa, igual no tema claro e no escuro, sem `bg-black` nem `bg-dark`. Texto do nome em branco, «Ver loja» em cinza claro, item ativo em pílula na cor da loja. Não entra na loja. O `CLAUDE.md` de `resources/views` ganha a frase: a sidebar do painel é sempre escura; o miolo segue o tema.
- `src/resources/css/app.css` — o que as duas superfícies compartilham. O `.card` perde o sombra curta: borda, raio e sombra larga ficam aqui, para o painel e a loja. `.min-w-280` passa a `min-width: min(280px, 100%)`. Nenhuma cor de marca aqui.
- `src/resources/views/components/card.blade.php` — deixa de cravar `shadow-sm`. A sombra e a borda vêm do CSS compartilhado.
- `src/resources/views/components/admin-nav.blade.php` — no desktop e no drawer, grupo aberto, cada item com o ícone de hoje, uma linha entre um grupo e o próximo, sem acordeão. O último grupo não tem linha depois. Continua sem listar item. `AdminNavTest` e `AdminLayoutTest` deixam de exigir `collapse` e passam a exigir a linha, o ícone e o grupo visível.
- `src/resources/views/components/admin-store-actions.blade.php` — no topo da sidebar escura: favicon, nome em branco e «Ver loja» em cinza claro. Não desenha `Pausar`.
- `src/resources/views/components/admin-account.blade.php` — no pé, uma linha só: nome de quem entrou, botão de tema e `Sair` só com `fa-right-from-bracket`, sem a palavra. O botão de sair tem nome acessível. O POST e o id do tema não mudam.
- `src/resources/views/livewire/admin/dashboard.blade.php` — o título fica à esquerda e `Pausar` à direita, com `fa-lock-open` ou `fa-lock` e a palavra. Os ids `storeStatusBtn` e `storeStatusIcon` ficam nesse botão. Não há par `Mobile`: a página é a mesma no celular. O componente não consulta pedido nem catálogo.
- `src/resources/views/components/page-header.blade.php` — ganha o caminho acima do `h1` quando a tela é filha de outra. Abaixo de `lg`, título e ações empilham. Há um botão cheio, o primário, por último. Um `h1` só. Formulário mais alto que a janela gruda esse botão no pé e ele some quando não há mudança.
- `src/resources/views/layouts/tenant-admin.blade.php` — a `aside` e a barra do celular que abre o drawer são a mesma faixa escura. O `main` deixa de ser `container` e usa a largura da coluna, com respiro. O script inline de `localStorage.theme` não muda e não pinta a sidebar. Continua sem `tenant-meta` e sem `wire:navigate`. Formulário de configuração entra numa coluna de cerca de 40rem. Lista, ficha e pagamento não.
- `src/resources/views/layouts/app.blade.php` — o fundo da loja fica terciário. O header continua `--bs-body`. Cor e fonte não saem daqui.
- `src/resources/views/components/tenant-header.blade.php` — a linha identidade/ações ganha `flex-wrap`. Logo ou nome, Aberto/Fechado, prazo, taxa, mínimo, carrinho e conta continuam com as mesmas condições. O texto dos botões continua oculto abaixo de `md`.
- `src/resources/views/components/empty-state.blade.php` — já é o vazio. As telas da lista C7 passam a usá-lo. O componente não ganha regra de negócio.
- `src/app/Support/AdminNavigation.php` — reagrupa. Itens, rotas, ícones e `can` não mudam. O `CLAUDE.md` de Support troca o parágrafo do menu para os grupos novos. `AdminNavigationTest` trava a ordem nova.
- `src/resources/views/admin/auth/login.blade.php` — `x-card`, `x-form-field` com `named` e `x-btn`. Sem `.admin-shell`: tema, pausa e menu não são ligados aqui, como `admin/index.js` já faz.
- `src/resources/views/livewire/admin/products/index.blade.php`, `categories/index`, `customers/index`, `orders/index`, `coupons/index` — a linha abre a ficha ou a edição. Ativar, desativar e excluir continuam na linha, num controle só, não numa fileira de `btn-outline`. O botão cheio da página é o Novo, quando a tela já tem esse trabalho. Vitrines mantêm a alça de arraste; o nome abre a edição.
- `src/resources/views/livewire/tenant/home.blade.php` e `category-show.blade.php` — card em grade: foto, nome, preço. O carrossel só mostra card inteiro; o que não cabe vai no passo da seta, fora do texto. Esgotado aparece no card. O preço não usa a cor da loja. A seção Sobre continua entre o banner e as vitrines.
- `src/resources/views/livewire/tenant/product-show.blade.php` — foto grande, depois nome, preço, quantidade e Adicionar. A descrição vem abaixo. Quantidade inválida marca o input. O título é `x-page-header`, com caminho. Adicionar usa a cor da loja.
- `src/resources/views/livewire/tenant/checkout.blade.php` — os dois grupos de rádio entram em `x-form-field type="group"`. No celular, uma coluna, e uma barra fixa com o total e Enviar pedido. O WhatsApp não cobre método nem essa barra. O `<script>` do POST, os ids do Pix, o Brick e o `wire:ignore` do cartão não saem deste arquivo.
- `src/resources/views/livewire/admin/tenant/delivery-settings.blade.php` e `business-hours.blade.php` — erro de retirada no campo; no celular, o dia deixa de ser `col-2` fixo e passa a `col-12 col-md-*`.
- `src/resources/views/livewire/admin/showcases/index.blade.php` — a linha da vitrine quebra (`flex-wrap`). A alça de arraste e o `Sortable` continuam.
- `src/resources/views/livewire/tenant/cart.blade.php` — a linha do item quebra. Miniatura e quantidade continuam.
- `src/resources/views/livewire/admin/orders/show.blade.php` e `livewire/tenant/account/order-show.blade.php` — o bloco de totais deixa o `min-w-280` que estoura a largura e usa a classe corrigida em `app.css`.
- `src/resources/js/admin/store-status.js` — as duas frases do toast. O clique continua em `[data-store-status-toggle]`. Atualiza o botão do Dashboard e não exige o par `Mobile`. O `className` não apaga a palavra. O POST, o CSRF e `{ success, paused }` ficam. O `CLAUDE.md` de `resources/js` deixa de dizer que o toast fala em pedidos pausados e que o botão está na sidebar; passa a dizer as frases novas e que o botão é a ação do Dashboard. O PHP da pausa não muda.
- `src/resources/views/livewire/tenant/auth/login-popup.blade.php` — sai a linha «Salvar seus favoritos». O código continua argumento de `confirm()`, sem `wire:model`.
- `src/app/Livewire/Tenant/Home.php` e `livewire/tenant/home.blade.php` — a seção Sobre lê `settings.store` no render. Não vira propriedade pública. O `CLAUDE.md` de Livewire/Tenant ganha a frase.
- `src/resources/views/livewire/tenant/account/menu.blade.php` e os componentes `Index`, `Profile`, `Orders`, `OrderShow` — Sair entra no menu. Não nasce rota. O `CLAUDE.md` de Livewire/Tenant troca a frase que prende Sair ao `page-header` do Início.
- `src/resources/views/livewire/tenant/category-show.blade.php`, `account/orders.blade.php`, `account/profile.blade.php` — o título da página passa a ser `x-page-header`.
- `src/resources/views/platform/` — não editar.

Quem grava o `CLAUDE.md` da raiz é o orquestrador, só se uma frase atravessar pastas. Este plano não cria pasta nem comando. A frase da pausa mora no `CLAUDE.md` de `resources/js`, não na raiz.

## Dados

Nenhuma coluna, nenhum bloco novo de `settings` e nenhuma chave de sessão. `show_about` e `full_description` já estão em `settings.store`. A seção Sobre só lê. `localStorage.theme` continua `light` ou `dark`. O cookie de cliente continua emitido só por `CustomerAuthService`.

Invariantes que este diff não atravessa: isolamento por loja, dinheiro em centavos, `save()` que substitui o bloco inteiro, segredo de pagamento fora de propriedade pública, `isOpen()` sem recusar pedido.

## Fluxo

A ordem de execução é a ordem dos ids. O dono de cada regra continua o de hoje: menu em `AdminNavigation`, tema em `TenantTheme`, pausa no controller que já inverte `paused`, logout em `CustomerAuthService`, checkout no Blade que já faz o POST.

### C1 — Casca
- Tela: todas do painel e o fundo da loja.
- Tarefa: reconhecer em que superfície está.
- Atrapalha: a casca é o accordion, o botão outline e o card do Bootstrap, sem hierarquia própria.
- Passa a ver: a sidebar escura nos dois temas, e o miolo em `--bs-body-tertiary` quando o tema é claro. Cards em `--bs-body`, com borda e sombra larga. O miolo usa a largura da coluna, sem `container` no centro. Formulário de configuração fica numa coluna de cerca de 40rem. Lista, ficha e pagamento usam a largura. O script de `localStorage.theme` continua mudando só o miolo.

### C2 — Menu
- Tela: menu do painel.
- Tarefa: achar onde gravar uma configuração.
- Atrapalha: doze destinos no mesmo grupo Configurações. O grupo é um acordeão, e a única linha fica depois de Dashboard. `Pausar` e `Ver loja` são ícone sem palavra. `Sair` é palavra sem ícone.
- Passa a ver, nesta ordem, grupos abertos, cada item com o ícone de hoje: Dashboard; Operação (Pedidos, Clientes); Catálogo (Produtos, Categorias, Vitrines, Cupons); Loja (Informações, Aparência, Endereço, Horários, SEO, URL/Slug); Contato (Contato, WhatsApp, Redes Sociais); Entrega (Entrega, Agendamento); Pagamentos (Pagamentos). O nome do grupo é pequeno, em cinza claro, e uma linha separa o bloco do próximo. O último não tem linha depois. O item ativo é uma pílula na cor da loja. No topo, o favicon (sem favicon, a inicial do nome), o nome da loja em branco e «Ver loja» em cinza claro. No pé, numa linha só: o nome de quem entrou, o botão de tema (lua ou sol) e «Sair» só com `fa-right-from-bracket`, sem a palavra. `Pausar` não está nessa faixa. A faixa é a mesma no desktop e no drawer. Cada tela de configuração traz uma frase de uma linha no subtítulo, dizendo o que ela grava. Chaves: `Operacao`, `Catalogo`, `Loja`, `Contato`, `Entrega`, `Pagamentos`. `can` continua só em Cupons, Pagamentos e URL/Slug. Quem não pode, não vê. A rota de cada item é a mesma. O menu da conta separa «Sair» dos outros itens com uma linha, também com ícone.

### C3 — Início do painel
- Tela: Dashboard.
- Tarefa: abrir o painel.
- Atrapalha: dois cartões dizem «Em seguida: contadores reais» e «Em breve». O subtítulo diz «tenant».
- Passa a ver: à esquerda, o nome da loja e o endereço público (`/{slug}`). À direita, o botão `Pausar` (`fa-lock-open` com a loja aberta, `fa-lock` com ela pausada). Os dois cartões somem. Não aparece número. O subtítulo deixa de dizer «tenant».

### C4 — Login do painel
- Tela: login do admin.
- Tarefa: entrar.
- Atrapalha: card, campos e botão escritos à mão. Erro só no alerta, sem marcar o campo.
- Passa a ver: o mesmo card, o mesmo campo e o mesmo botão do resto do painel. E-mail ou senha inválidos marcam o campo. Os dois campos e o destino do POST continuam os mesmos.

### C5 — Cabeçalho de página no celular
- Tela: toda tela que usa `x-page-header` com ação (Novo produto, fatura, e as que C15 passar a usar).
- Tarefa: concluir o trabalho com a tela estreita.
- Atrapalha: título e botão na mesma linha, sem quebra, e a página cresce para o lado.
- Passa a ver: abaixo de `lg`, o título numa linha e as ações na seguinte. A página tem um botão cheio, o primário, por último. Os outros ficam quietos. A página não cresce para o lado. Formulário mais alto que a janela gruda no pé a mesma ação de salvar, e ela some quando não há mudança.

### C6 — Erro no campo
- Tela: Encomenda (recebimento e dia), produto (quantidade), login do painel (C4), Retirada e Entrega (retirada desligada junto com a entrega).
- Tarefa: corrigir um valor recusado.
- Atrapalha: a mensagem aparece e o controle não fica marcado.
- Passa a ver: o controle ou o grupo fica com `is-invalid` e a mensagem fica nele. Campo que já usa `x-form-field` continua assim. No checkout, o script do pagamento não muda de arquivo.

### C7 — Lista vazia
- Tela: prévia de Pagamentos, folgas de Agendamento, bairros de Entrega, produtos e categorias no cupom, produtos na vitrine, categorias no produto.
- Tarefa: abrir a lista sem itens.
- Atrapalha: uma linha cinza, diferente do vazio das outras listas, sem dizer o que fazer.
- Passa a ver: `x-empty-state` no lugar em que a lista apareceria, com a frase que já existe e o próximo passo que a própria tela já oferece (habilitar um método, escolher um dia no calendário, incluir um bairro, ir a produtos ou categorias, criar o primeiro cupom). Não nasce botão de um trabalho que a tela não tinha.

### C8 — Largura no celular
- Tela: Horário de Funcionamento, Vitrines, ficha do pedido no painel, ficha do pedido na conta, carrinho.
- Tarefa: ler ou editar sem rolar a página para o lado.
- Atrapalha: colunas `col-2` sem breakpoint, linha de ações sem quebra, totais com 280px de mínimo fora da área que rola, linha do carrinho sem quebra.
- Passa a ver: o dia empilha; a linha da vitrine quebra e o arraste continua; os totais cabem na largura; a linha do carrinho quebra. A tabela que já rola por dentro continua rolando por dentro.

### C9 — Cabeçalho da loja
- Tela: todas da loja.
- Tarefa: achar o carrinho e a conta no celular.
- Atrapalha: a linha do cabeçalho não quebra.
- Passa a ver: logo ou nome, Aberto/Fechado, o que a loja já mostra de entrega, carrinho e conta cabem na largura. Nada disso passa a aparecer quando a loja não mostra hoje.

### C10 — Escolha no checkout
- Tela: Encomenda.
- Tarefa: escolher retirada ou entrega, e a forma de pagamento.
- Atrapalha: o rádio não parece o campo do resto do formulário, e o erro do grupo não marca o grupo.
- Passa a ver: cada grupo é um `x-form-field type="group"`, com o mesmo raio dos cards. O erro marca o grupo. No celular os métodos ficam um por linha, e uma barra fixa mostra o total ao lado de Enviar pedido. O WhatsApp não cobre método nem essa barra. Pix, Brick, cartão do Pagar.me e o POST continuam nesta view, nos mesmos ids.

### C11 — Favoritos que não existem
- Tela: popup «Bem-vindo».
- Tarefa: entrar na conta da loja.
- Atrapalha: a lista promete «Salvar seus favoritos».
- Passa a ver: a lista fica com «Acompanhar seus pedidos» e «Comprar mais rápido». O telefone e o código continuam como hoje.

### C12 — Toast da pausa
- Tela: painel, ao pausar ou reabrir.
- Tarefa: marcar a loja como fechada ou aberta.
- Atrapalha: o toast diz «Pedidos pausados» e «Aceitando pedidos». O servidor só inverte `paused`, e a vitrine não recusa o pedido por isso.
- Passa a ver: «A loja aparece fechada.» e «A loja aparece aberta.» O botão, o POST e o efeito continuam os mesmos.

### C13 — Sobre
- Tela: vitrine, quando a loja ligou «Exibir seção Sobre» e gravou texto.
- Tarefa: ler a loja, e no painel conferir que o interruptor fez o que disse.
- Atrapalha: o interruptor grava e a home não mostra o texto.
- Passa a ver: uma seção «Sobre», `h2`, entre o banner e as vitrines, com o texto gravado (`pre-line`). Desligado, ou texto vazio, a seção não aparece. Outra loja não vê esse texto.

### C14 — Sair da conta
- Tela: Início, Meus Dados, Pedidos e a ficha do pedido na conta.
- Tarefa: sair.
- Atrapalha: Sair só existe no cabeçalho do Início. Nas outras três é preciso voltar.
- Passa a ver: Sair uma vez, no menu Minha Conta, nas quatro telas, separado dos outros itens por uma linha. O Início deixa de repetir o botão. O clique faz o que o Início já faz: o guard, `CustomerAuthService::logout` e a volta à home. Sem rota nova.

### C15 — Título de página na loja
- Tela: produto, categoria, Pedidos da conta e Meus Dados.
- Tarefa: saber em que página está.
- Atrapalha: `h1` solto ou título de card no lugar do título de página.
- Passa a ver: `x-page-header`, um `h1`, no mesmo jeito do painel. Acima do título, o caminho quando a tela é filha de outra: produto, categoria, vitrine, cupom e cliente (lista / Novo ou lista / nome); pedido do painel (Pedidos / número); conta (Conta / Meus Dados, Conta / Pedidos, Conta / Pedidos / número). Lista, início do painel, configuração, vitrine da loja, carrinho e checkout não ganham caminho. A ficha do produto abre com a foto grande, depois nome, preço, quantidade e Adicionar. A descrição vem abaixo. Adicionar usa a cor da loja. A home e a categoria mostram grade de card (foto, nome, preço em cor de texto). O carrossel só mostra card inteiro. Esgotado aparece no card. A home não ganha outro `h1`: o nome continua no cabeçalho, e as vitrines continuam `h2`. O popup continua `h5` de modal.

## Prova

- A lista fechada (aceite 1) e o celular do painel e da loja (aceites 6 e 10) não cabem no PHPUnit. A prova é a linha `E2E da sprint`: `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`. O spec abre, no desktop 1280×800 e no celular 390×844, o login do painel, o Dashboard, o menu com os grupos novos, uma lista, Horários, a vitrine (a loja do `E2eSeeder` já grava Sobre), um produto, o carrinho e o checkout. Cada tela grava PNG em `capturas/`. Afirma: Dashboard sem «Em breve» e sem «contadores reais»; a sidebar segue escura depois de alternar o tema; grupos Loja, Contato, Entrega e Pagamentos visíveis, com ícone; a linha de Produtos abre a edição; no celular, `documentElement.scrollWidth` igual à largura da janela e o total aparece junto de Enviar pedido; home com a seção Sobre e cards inteiros; popup sem «favoritos». Não abre `/`.
- Trabalhos do painel acháveis, inclusive quem não pode (aceites 2 e 3): `docker compose exec app php artisan test --filter AdminNavigationTest`. O teste passa a esperar os grupos e a ordem de C2, e os três `can` nos mesmos itens.
- Pausa, abrir a loja, claro/escuro e sair do painel (aceite 4): `docker compose exec app php artisan test --filter 'AdminLayoutTest|AdminNavTest'`. As frases do toast: `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js` não casa; `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js` casa. O efeito da pausa continua o teste de feature que já inverte `paused`.
- Listas, formulários, erro e vazio (aceite 5): `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ProductFormValidationMarkupTest|CategoryFormValidationMarkupTest|CustomerFormValidationMarkupTest|OrderShowValidationMarkupTest|ShowcaseAndSettingsValidationMarkupTest|StorefrontFormValidationMarkupTest'`. Os testes de markup que já exigem `is-invalid` ganham quantidade, recebimento, dia e o login do painel.
- Loja alcançável, cabeçalho e WhatsApp só quando a loja mostra (aceites 7 e 8): `docker compose exec app php artisan test --filter 'BrandingAndTitlesTest|CartMinimumAndHeaderTest|StorefrontMarkupContractTest'`.
- Cor e fonte (aceite 9): `docker compose exec app php artisan test --filter 'TenantThemeRenderTest|TenantThemeCssInjectionTest|ThemeClassesTest'`.
- Pedido, cobrança, cupom, estoque, mínimo, taxa, agendamento e entrega (aceite 11): nenhum arquivo de `src/app/Services/` entra neste plano. A prova é a suíte que já trava isso, sem filtro novo: `docker compose exec app php artisan test --filter 'StorefrontFormValidationMarkupTest|CheckoutOnlineFormMarkupTest|CheckoutPixModalMarkupTest'`.
- Lacuna: a página inicial da plataforma (aceite 12) não tem teste que falhe se alguém a editar. Nenhum arquivo deste plano é `src/resources/views/platform/` nem o controller dela. O QA confere o diff.

## Fora deste plano

Página inicial da plataforma e identidade visual da marca. Número, gráfico ou relatório no Dashboard. Paleta de comando no lugar do menu. Papel novo, entrar no lugar de outra pessoa, forma de pagamento nova, estado novo de pedido. Mudar o efeito de pausar, cobrar, baixar estoque, validar cupom ou calcular entrega e agendamento. Apagar cor ou fonte de Aparência. Fundir telas de configuração. Mover o POST do checkout para `app.js`. Aceitar `primary` ou `danger` no `status-badge`. Trocar o verde do botão de WhatsApp. Favoritos de verdade. Rota nova de logout. `wire:navigate`.
