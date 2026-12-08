# QA — Interface do painel e da loja

## Rodada 1
- Veredito: aberta
- Provas reexecutadas: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest|AdminNavigationTest|AdminNavTest|AdminLayoutTest|ShowcaseAndSettingsValidationMarkupTest|AdminLoginMarkupTest|AdminIndexRowTest|AdminEmptyStateTest|ResponsiveMarkupTest|CartMinimumAndHeaderTest|StorefrontCatalogMarkupTest|TenantThemeRenderTest|StorefrontFormValidationMarkupTest|CheckoutOnlineFormMarkupTest|CheckoutPixModalMarkupTest|StorefrontMarkupContractTest|AccountMenuTest'`; `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js`; `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js`; `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`

187 testes PHP, 2565 asserções, passaram. O grep de «Pedidos pausados» não casa. O de «A loja aparece fechada» casa na linha 30. O E2E passou: 6 testes. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

Critérios 2 a 12 cumpridos. O 12 permanece a lacuna já escrita no plano: a landing não foi alterada e não há teste que falhe numa edição visual que conserve o texto. O critério 1 está ausente nos três pontos abaixo.

### Achados
- Código: no tema claro o miolo do painel continua branco (`body` `bg-body`, `.admin-main` sem fundo). O plano pede `--bs-body-tertiary` no miolo e `--bs-body` no card. Vira a T17.
- Código: o formulário de configuração ocupa a largura da coluna. O plano pede cerca de 40rem. Lista, ficha e pagamento de pedido continuam largos. Vira a T18.
- Código: Agendamento, Retirada e Entrega e Pagamentos marcam `sticky` num cabeçalho sem a ação. O Salvar fica no formulário e não some quando não há mudança. Vira a T19.
- Spec: nenhuma.
- Dispensa: nenhuma.

## Rodada 2
- Veredito: aberta
- Provas reexecutadas: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest|AdminNavigationTest|AdminNavTest|AdminLayoutTest|ShowcaseAndSettingsValidationMarkupTest|AdminLoginMarkupTest|AdminIndexRowTest|AdminEmptyStateTest|ResponsiveMarkupTest|CartMinimumAndHeaderTest|StorefrontCatalogMarkupTest|TenantThemeRenderTest|StorefrontFormValidationMarkupTest|CheckoutOnlineFormMarkupTest|CheckoutPixModalMarkupTest|StorefrontMarkupContractTest|AccountMenuTest'`; `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js`; `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js`; `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`

190 testes PHP, 2762 asserções, passaram. O grep de «Pedidos pausados» não casa. O de «A loja aparece fechada» casa na linha 30. O E2E passou: 6 testes. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

Os três achados da rodada 1 sumiram. O miolo claro é terciário, a configuração fica em 40rem, e Salvar gruda no pé e nasce oculto. Critérios 1 a 11 cumpridos. O 12 continua a lacuna da landing.

### Achados
- Código: `src/resources/views/CLAUDE.md` diz que a condição do Dashboard esconde o botão de Horários. A tela mostra Pausar Pedidos à direita desse título quando a mesma condição é verdadeira. Vira a T20.
- Código: a barra de salvar usa `fixed-bottom` na largura da janela e cobre o nome, o tema e o Sair no pé da sidebar quando o formulário está sujo. Vira a T21.
- Spec: nenhuma.
- Dispensa: nenhuma.

## Rodada 3
- Veredito: aberta
- Provas reexecutadas: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest|AdminNavigationTest|AdminNavTest|AdminLayoutTest|ShowcaseAndSettingsValidationMarkupTest|AdminLoginMarkupTest|AdminIndexRowTest|AdminEmptyStateTest|ResponsiveMarkupTest|CartMinimumAndHeaderTest|StorefrontCatalogMarkupTest|TenantThemeRenderTest|StorefrontFormValidationMarkupTest|CheckoutOnlineFormMarkupTest|CheckoutPixModalMarkupTest|StorefrontMarkupContractTest|AccountMenuTest'`; `grep -F -n "A mesma condição mostra Pausar Pedidos à direita do título de Horários." src/resources/views/CLAUDE.md`; `grep -F -n "esconde o botão de Horários" src/resources/views/CLAUDE.md`; `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js`; `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js`; `docker compose exec app php artisan test --filter 'ProductFormValidationMarkupTest|CategoryFormValidationMarkupTest|CustomerFormValidationMarkupTest|OrderShowValidationMarkupTest|BrandingAndTitlesTest|TenantThemeCssInjectionTest'`; `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`

190 testes PHP das tarefas, 2782 asserções, passaram. A frase de Horários está na linha 31. «esconde o botão de Horários» não casa. «Pedidos pausados» não casa. «A loja aparece fechada» casa na linha 30. O E2E passou: 6 testes. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

Os achados da rodada 2 sumiram. Critérios 1 a 4 e 6 a 11 cumpridos. O 12 continua a lacuna da landing. O critério 5 marca o campo e a mensagem fica nele, em português. A prova que o plano nomeia ainda falha num teste.

### Achados
- Código: `ProductFormValidationMarkupTest::test_the_feedback_message_is_the_validation_message` espera «O campo name é obrigatório.» e a tela mostra «O campo nome é obrigatório.» no feedback de `#name`. Vira a T22.
- Spec: nenhuma.
- Dispensa: nenhuma.

## Rodada 4
- Veredito: fechada
- Provas reexecutadas: `docker compose exec app php artisan test --filter 'LayoutComponentsTest|ThemeClassesTest|AdminNavigationTest|AdminNavTest|AdminLayoutTest|ShowcaseAndSettingsValidationMarkupTest|AdminLoginMarkupTest|AdminIndexRowTest|AdminEmptyStateTest|ResponsiveMarkupTest|CartMinimumAndHeaderTest|StorefrontCatalogMarkupTest|TenantThemeRenderTest|StorefrontFormValidationMarkupTest|CheckoutOnlineFormMarkupTest|CheckoutPixModalMarkupTest|StorefrontMarkupContractTest|AccountMenuTest|ProductFormValidationMarkupTest|CategoryFormValidationMarkupTest|CustomerFormValidationMarkupTest|OrderShowValidationMarkupTest'`; `grep -F -n "A mesma condição mostra Pausar Pedidos à direita do título de Horários." src/resources/views/CLAUDE.md`; `grep -F -n "esconde o botão de Horários" src/resources/views/CLAUDE.md`; `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js`; `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js`; `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)`

237 testes PHP, 3142 asserções, passaram, inclusive `ProductFormValidationMarkupTest`. Nome vazio marca `#name` e o feedback é «O campo nome é obrigatório.». A frase de Horários está na linha 31. «esconde o botão de Horários» não casa. «Pedidos pausados» não casa. «A loja aparece fechada» casa na linha 30. O E2E passou: 6 testes. HEAD `daa435778bcb31fbbc8abd3c69aba241ebaecefa` não mudou.

Critérios 1 a 11 cumpridos. O 12 continua a lacuna já escrita no plano: a landing não tem teste que falhe numa edição visual. Não é achado novo.

### Achados
- Código: nenhum.
- Spec: nenhuma.
- Dispensa: nenhuma.
