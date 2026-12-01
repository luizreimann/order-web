# Relatório — Fatura do pedido
Data: 2026-11-30

## Veredito
A sprint fecha. Os dez critérios foram medidos de novo nesta sessão e passaram.

## Critérios
| Critério | Resultado | Prova |
| --- | --- | --- |
| Cumprimento e subtítulo no topo da conta, Sair à direita no mesmo botão do carrinho, ausente no header, no menu, em Meus Dados, em Pedidos e na ficha. Sair encerra só esta loja; pedidos continuam; outra loja e o admin seguem. | cumprido | `CustomerLogoutTest`: 3 passed (116 assertions). O cumprimento fica no topo, Sair encerra só esta loja e a conta volta a listar os pedidos. `CustomerOrdersTest`: o menu não mostra Sair. E2E: 1 passed, `conta.png` e `depois-de-sair.png`. |
| Pedidos lista todos desta pessoa nesta loja, do mais novo ao mais antigo, com número, data, status e total. A linha abre a ficha. Sem pedido, não oferece fatura. Pedido de outra pessoa não aparece. | cumprido | `CustomerOrdersTest` dentro de 26 passed (242 assertions): a lista traz todos, o vazio não oferece fatura. E2E: `pedidos.png`. |
| Início continua com no máximo cinco recentes e os dados de hoje. A linha abre a mesma ficha. | cumprido | O mesmo filtro: `the list shows every order of this customer and the home keeps five`. |
| A ficha do cliente é só leitura, mostra itens, valores, recebimento e Baixar fatura. Cancelado abre. Pedido de outra pessoa, de outra loja, inexistente ou com a pessoa deslogada não abre e não devolve PDF. | cumprido | `CustomerOrdersTest` e `OrderInvoiceTest` (16 passed, 289 assertions): a ficha não grava, o cancelado abre, e quem não abre não recebe PDF. E2E: `pedido.png`. |
| Quem abre a ficha na loja baixa a mesma fatura. Quem não abre não baixa. Pedido sem cliente só sai na loja. | cumprido | `OrderInvoiceTest`: cliente e loja baixam o mesmo texto; pedido sem cliente só na loja. O filtro da T8 repetiu isso em 42 passed (531 assertions). E2E: `admin-pedido.png`. |
| O arquivo se chama `Fatura-{número do pedido}.pdf` e é um PDF. Duas baixadas não criam outro número. | cumprido | `OrderInvoiceTest`: `customer and store download the same text without advancing the counter`. |
| A fatura traz os dados da loja e do pedido, com subtotal de R$ 259,00 e entrega de R$ 22,00 fechando em R$ 281,00. Desconto de R$ 10,00 com taxa zero deixa o total R$ 10,00 abaixo do subtotal. Com logo, os dados da loja ficam à direita dela. | cumprido | `OrderInvoiceTest`: `prints the stored columns…`, `discount with zero fee…` e `store details sit in the right cell of the logo header`. |
| Com a loja em São Paulo, pedido gravado às 02:30 UTC sai no dia anterior. O dia combinado não muda. | cumprido | `OrderInvoiceTest`: `created at in sao paulo falls on the previous day and scheduled on does not`. |
| Nome, telefone e endereço são os do pedido. Mudar o cadastro não os troca. Trocar o documento da loja muda a próxima fatura. | cumprido | `OrderInvoiceTest`: `customer snapshot stays and the next invoice follows the store document`. |
| A máscara é CPF até 11 dígitos e CNPJ a partir do 12º. Documento válido grava e reabre formatado. Inválido não apaga o anterior. Vazio apaga. Outra loja não imprime esse documento. | cumprido | `CpfCnpjTest`: 25 passed (112 assertions). `StoreDocumentTest`: 14 passed (171 assertions). E2E: 1 passed, `documento.png`. |

## O que isto não prova
Os critérios da spec foram medidos.

## Dispensado
Nenhum. A spec não teve critério retirado.
