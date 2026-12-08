# Spec — Interface do painel e da loja
Status: aceita

## Por quê

Quem administra a loja passa o dia no painel. A cara das telas e o caminho até a ação parecem de outro tempo: custa reconhecer o que fazer, o erro não marca o campo, e duas telas do mesmo tipo não se parecem. Quem compra atravessa a vitrine, o carrinho, o checkout e a conta com a mesma defasagem.

Esta sprint atualiza o painel e a loja. O plano olha as telas reais e escreve o que atrapalha. A execução corrige essa lista. A página inicial da plataforma fica como está: a identidade visual da marca ainda não chegou.

## Comportamento

### A lista que a sprint cumpre

O plano registra cada problema de apresentação ou de uso no painel e na loja. Cada item diz a tela, a tarefa, o que atrapalha hoje e o que a pessoa passa a ver ou a conseguir fazer. A execução corrige os itens do plano aceito. O que não está nessa lista não entra. Item que cria um trabalho novo não entra na lista.

O painel vem primeiro. A loja entra para ficar no mesmo tempo e para corrigir o uso de quem compra. As duas superfícies seguem um jeito só de título, ação principal, lista, formulário, vazio e erro. A loja continua com a cor e a fonte dela por cima desse jeito.

### O painel

Quem entra no painel continua conseguindo, por um caminho visível, sem digitar endereço:

- abrir o início do painel, que continua mostrando a loja
- pausar e reabrir a loja, com o mesmo efeito de hoje
- abrir a loja
- alternar claro e escuro
- sair
- ver pedidos, abrir um pedido e abrir a fatura
- ver, criar e editar clientes
- ver, criar e editar produtos, categorias, vitrines e cupons
- gravar informações, aparência, contato, WhatsApp, endereço, horários, redes sociais, entrega, agendamento, pagamentos, SEO e a URL da loja

Entrar no painel continua pedindo o mesmo login de hoje.

O menu pode mudar de ordem e de grupo. Duas telas podem virar uma, e uma tela pode se dividir, se cada trabalho continua na tela que ficou. O caminho pode encurtar. Trabalho que sai do menu e só existe para quem sabe o endereço não conta como achável.

Quem não pode cupons, pagamentos ou a URL da loja continua sem ver e sem usar. Quem pode, continua podendo.

No celular, a pessoa abre o menu e conclui um trabalho dessa lista sem a página crescer para o lado.

Listas se parecem entre si. Formulários se parecem entre si. A ação principal de cada tela é reconhecível como a das outras. Campo com erro fica marcado, e a mensagem fica nesse campo. Lista vazia diz o que falta e qual é o próximo passo.

### A loja

Quem compra continua conseguindo, por um caminho visível:

- ver a vitrine, uma categoria e um produto
- montar o carrinho, concluir o checkout e acompanhar o pagamento que ficou pendente
- entrar e sair da conta
- ver e editar o perfil, ver os pedidos, abrir um pedido e abrir a fatura

O cabeçalho continua mostrando a loja, se ela está aberta ou fechada, o que ela já mostra de entrega, o carrinho e a conta. Rodapé, contato e o botão de WhatsApp continuam aparecendo quando a loja já os mostra.

A cor e a fonte são as gravadas em Aparência. Mudar lá muda o que o cliente vê. Outra loja, com outra cor e outra fonte, continua parecendo ela mesma. A sprint não troca a marca da loja pela marca da plataforma.

No celular, vitrine, carrinho e checkout cabem na largura da tela.

### O que o trabalho continua devolvendo

Concluir um pedido, cobrar, aplicar cupom, baixar estoque, respeitar mínimo, taxa, agendamento e entrega devolvem o mesmo resultado de hoje. A sprint muda o que a pessoa vê e o caminho até a ação.

A página inicial da plataforma, a que não é uma loja, permanece como está.

## Aceite

- [ ] O plano aceito é a lista fechada de correções. Cada item tem tela, tarefa, o que atrapalha e o resultado que a pessoa observa. A sprint entrega essa lista. Item de fora dela não é feito, e item que cria trabalho novo não entra nela.
- [ ] Cada trabalho do painel citado acima continua achável sem digitar endereço. Menu, grupo e quantidade de telas podem mudar. O login do painel continua o mesmo.
- [ ] Quem não pode cupons, pagamentos ou a URL da loja continua sem ver e sem usar. Quem pode, continua podendo.
- [ ] Pausar e reabrir a loja, abrir a loja, alternar claro e escuro e sair continuam no painel, com o mesmo efeito de hoje.
- [ ] No painel, listas se parecem entre si, formulários se parecem entre si, e a ação principal de cada tela é reconhecível como as outras. Erro marca o campo e a mensagem fica nele. Lista vazia diz o que falta e o próximo passo.
- [ ] No celular, dá para abrir o menu do painel e concluir um trabalho da lista sem a página crescer para o lado.
- [ ] Na loja, vitrine, categoria, produto, carrinho, checkout, pagamento pendente, conta, perfil, pedidos, ficha do pedido e fatura continuam alcançáveis. Entrar e sair da conta também.
- [ ] Cabeçalho, rodapé, contato e WhatsApp continuam mostrando só o que a loja já decidiu mostrar.
- [ ] A cor e a fonte da loja são as gravadas em Aparência. Alterar lá altera o que o cliente vê. Duas lojas com aparências diferentes continuam diferentes.
- [ ] No celular, vitrine, carrinho e checkout cabem na largura da tela.
- [ ] Concluir um pedido, cobrar, aplicar cupom, baixar estoque e respeitar mínimo, taxa, agendamento e entrega dão o mesmo resultado de antes.
- [ ] A página inicial da plataforma permanece como está.

## Fora de escopo

- A página inicial da plataforma e a identidade visual da marca.
- Trabalho que a loja não tem hoje: relatório, número no início do painel, papel novo, entrar no lugar de outra pessoa, forma de pagamento nova, estado novo de pedido.
- Mudar o efeito de pausar, de cobrar, de baixar estoque, de validar cupom ou de calcular entrega e agendamento.
- Apagar cor ou fonte já gravadas em Aparência, ou fazer duas lojas diferentes ficarem com a mesma cara.
- Preço de plano, texto institucional e conteúdo de marketing.

## Dispensado

Nenhum critério dispensado.
