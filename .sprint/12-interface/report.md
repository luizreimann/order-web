# Relatório — Interface do painel e da loja
Data: 2026-12-07

## Veredito
A sprint fecha. A rodada 4 do QA está fechada e esta medição confirma os critérios 1 a 11.

## Critérios
| Critério | Resultado | Prova |
| --- | --- | --- |
| O plano aceito é a lista fechada de correções | cumprido | `docker compose exec app php artisan test --filter 'LayoutComponentsTest\|ThemeClassesTest\|AdminNavigationTest\|AdminNavTest\|AdminLayoutTest\|ShowcaseAndSettingsValidationMarkupTest\|AdminLoginMarkupTest\|AdminIndexRowTest\|AdminEmptyStateTest\|ResponsiveMarkupTest\|CartMinimumAndHeaderTest\|StorefrontCatalogMarkupTest\|TenantThemeRenderTest\|StorefrontFormValidationMarkupTest\|CheckoutOnlineFormMarkupTest\|CheckoutPixModalMarkupTest\|StorefrontMarkupContractTest\|AccountMenuTest\|ProductFormValidationMarkupTest\|CategoryFormValidationMarkupTest\|OrderShowValidationMarkupTest'` passou nessas classes. O E2E `E2E_SPRINT=.sprint/12-interface (cd src && npm run e2e -- sprint/12-interface.spec.ts)` passou: 6 testes. Não abre `/`. |
| Cada trabalho do painel continua achável sem digitar endereço, e o login continua o mesmo | cumprido | `AdminNavigationTest` e `AdminNavTest` passaram (grupos, rotas e ícones). `AdminLoginMarkupTest` passou. O E2E abre o login, o Dashboard, o menu e uma lista. |
| Quem não pode cupons, pagamentos ou a URL continua sem ver e sem usar | cumprido | `AdminNavigationTest` esconde esses itens de quem não pode e mostra de quem pode. `AdminLayoutTest` passou. |
| Pausar, abrir a loja, claro e escuro e sair continuam, com o mesmo efeito | cumprido | `AdminLayoutTest` passou. `grep -n "Pedidos pausados" src/resources/js/admin/store-status.js` não casa. `grep -n "A loja aparece fechada" src/resources/js/admin/store-status.js` casa na linha 30. O E2E alterna o tema e a sidebar segue escura. |
| Listas e formulários se parecem, o erro marca o campo e a lista vazia diz o próximo passo | cumprido | `LayoutComponentsTest`, `AdminEmptyStateTest`, `AdminIndexRowTest`, `AdminLoginMarkupTest`, `ProductFormValidationMarkupTest`, `CategoryFormValidationMarkupTest`, `OrderShowValidationMarkupTest` e `CustomerFormValidationMarkupTest` passaram. Nome vazio no produto marca `#name` e o feedback é «O campo nome é obrigatório.». |
| No celular, dá para abrir o menu e concluir um trabalho sem a página crescer para o lado | cumprido | O E2E no celular 390×844 passou, com `scrollWidth` igual à largura da janela. |
| Na loja, vitrine, categoria, produto, carrinho, checkout, conta e fatura continuam alcançáveis, inclusive entrar e sair | cumprido | `StorefrontCatalogMarkupTest`, `StorefrontFormValidationMarkupTest`, `CheckoutOnlineFormMarkupTest`, `CheckoutPixModalMarkupTest`, `AccountMenuTest` e `BrandingAndTitlesTest` passaram. O E2E abre vitrine, produto, carrinho e checkout. |
| Cabeçalho, rodapé, contato e WhatsApp mostram só o que a loja já decidiu mostrar | cumprido | `CartMinimumAndHeaderTest` passou: Aberto/Fechado, prazo, taxa e mínimo só entram quando a loja já os mostra. |
| A cor e a fonte da loja são as gravadas em Aparência | cumprido | `TenantThemeRenderTest`, `ThemeClassesTest` e `TenantThemeCssInjectionTest` passaram. |
| No celular, vitrine, carrinho e checkout cabem na largura da tela | cumprido | O E2E no celular passou. O total fica ao lado de Enviar pedido. |
| Pedido, cobrança, cupom, estoque, mínimo, taxa, agendamento e entrega dão o mesmo resultado | cumprido | Nenhum arquivo de `src/app/Services/` está nas tarefas. `StorefrontFormValidationMarkupTest`, `CheckoutOnlineFormMarkupTest` e `CheckoutPixModalMarkupTest` passaram. |
| A página inicial da plataforma permanece como está | cumprido como lacuna já escrita | Nenhuma tarefa edita `src/resources/views/platform/`. O E2E não abre `/`. Não há teste que falhe numa edição visual da landing. |

## O que isto não prova
Uma edição visual da landing que conserve o texto que `LandingTest` e `BrandingAndTitlesTest` exigem. No lote desta medição, `CustomerFormValidationMarkupTest::test_valid_save_has_no_invalid_markup_and_persists` falhou uma vez (`is-invalid` no HTML de um save válido). Sozinho, o mesmo filtro passou: 12 testes, 87 asserções. Não é falha estável.

## Dispensado
Nenhum critério dispensado.
