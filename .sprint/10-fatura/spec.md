# Spec — Fatura do pedido
Status: aceita

## Por quê

Quem compra não reabre o pedido e não consegue sair da conta. Quem vende não tem um documento do pedido para guardar ou enviar. A loja também não tem onde gravar CPF ou CNPJ, e a assinatura da plataforma vai precisar desse documento.

Com esta sprint, a pessoa vê os pedidos na conta, abre um e baixa a fatura. A loja baixa a mesma fatura na ficha do pedido. A pessoa sai da conta. A loja grava um CPF ou um CNPJ, e a fatura mostra esse documento quando ele existe.

## Comportamento

### Sair da conta

Na página da conta, o cumprimento e o subtítulo saem do cartão e sobem para o topo do conteúdo, no mesmo arranjo do cabeçalho do carrinho: título à esquerda, subtítulo embaixo, ação à direita. O título continua «Olá, {nome}!». O subtítulo continua «Bem-vindo à sua área do cliente.». No lugar em que o carrinho mostra Continuar comprando, esta página mostra Sair, no mesmo tipo de botão.

Sair não entra no header da loja nem no menu Minha Conta. Meus Dados, Pedidos e a ficha não mostram esse botão.

Sair encerra a sessão do cliente nesta loja. Abrir a conta de novo não mostra dados nem pedidos: a pessoa volta a ser visitante, como hoje. Os pedidos continuam gravados. Entrar outra vez, pelo código, mostra os mesmos pedidos.

Sair nesta loja não encerra a sessão de outra loja nem a sessão de quem administra. Visitante não vê Sair.

### Pedidos na conta

O menu Minha Conta ganha Pedidos.

Pedidos lista todos os pedidos desta pessoa nesta loja, do mais recente ao mais antigo. Não para nos cinco do Início. Cada linha mostra o número, quando o pedido foi feito, o status e o total, e abre a ficha. Sem pedido, a lista diz que ainda não há pedido e não oferece fatura.

Início continua mostrando no máximo cinco pedidos recentes, com os mesmos dados de hoje. Cada linha abre a mesma ficha. Sem pedido, o aviso de vazio continua.

A ficha é só leitura. Mostra o número, quando o pedido foi feito, o status, os itens com nome, quantidade e preço da linha, o subtotal, o desconto quando houver, a taxa quando a fatura também a mostrar, o total, o tipo de recebimento, o endereço quando for entrega, o dia combinado quando houver, o método de pagamento quando houver e as observações quando o pedido tiver. Dali se baixa a fatura. A pessoa não muda status, item, total nem pagamento.

Pedido de outra pessoa, de outra loja, ou número que não existe, não abre e não baixa fatura. Quem não está logado não abre a lista nem a ficha. Pedido cancelado continua na lista, abre e baixa. Pedido sem cliente não entra na conta de ninguém; a loja é quem baixa a fatura dele.

Nome, telefone e endereço da ficha e da fatura são os gravados no pedido. Mudar o cadastro depois não reescreve o pedido.

### Documento da loja

Em Informações da Loja, quem já salva essa tela preenche Documento. O campo é opcional. Vazio salva e apaga o documento que estava gravado.

Preenchido, é um CPF ou um CNPJ. Enquanto a pessoa digita, o campo aplica a máscara e não aceita letra. Até 11 dígitos, a máscara é a de CPF, `000.000.000-00`. Do 12º ao 14º dígito, passa à de CNPJ, `00.000.000/0000-00`. Dígito além de 14 não entra. Colar só os números também cai nessa máscara.

Salvar valida o documento. CPF tem 11 dígitos e dígitos verificadores válidos. CNPJ tem 14 dígitos e dígitos verificadores válidos. Número com todos os dígitos iguais não vale. Documento inválido não grava e não apaga o valor anterior. O campo continua mostrando a máscara e o erro.

Reabrir mostra o documento na máscara: `390.533.447-05` ou `27.776.980/0001-75`. Duas grafias do mesmo número são o mesmo documento. `27776980000175` reabre como `27.776.980/0001-75`. A fatura escreve o rótulo CPF ou CNPJ diante do número formatado.

O documento é da loja. Outra loja não o vê e não o imprime. Não precisa ser único entre lojas. Quem não salva Informações da Loja não grava.

### A fatura

Na ficha do cliente e na ficha do pedido da loja há Baixar fatura. As duas entregam o mesmo PDF para o mesmo pedido. O arquivo se chama `Fatura-{número}.pdf`. O número é o número do pedido. Baixar de novo não cria outro número.

A fatura é montada na hora, com a loja como está e com o pedido gravado. Não fica um arquivo antigo. Trocar o documento, a logo, o endereço, o WhatsApp ou o texto do método de pagamento muda a próxima fatura. Não muda um PDF que a pessoa já guardou no próprio computador.

Quem não abre a ficha não recebe o PDF.

O arranjo segue o exemplo combinado, em página retrato.

No topo, a logo quando a loja tem logo, o nome da loja, a linha do documento quando há documento e o endereço da loja quando há endereço. O documento sai com o rótulo CPF ou CNPJ e o número formatado. O endereço usa o que estiver preenchido: rua e número, complemento, bairro, cidade e estado. Sem logo, o nome permanece. Sem documento ou sem endereço, essa parte não aparece.

O título é Fatura.

À esquerda, quem recebe: nome e telefone do pedido. Na entrega, também as linhas de endereço, a cidade, o estado e o CEP gravados no pedido. Linha vazia não aparece. Na retirada, não aparece endereço de entrega.

À direita: Número do pedido, Data do Pedido e Método de pagamento. A data é o dia em que o pedido foi feito, no fuso da loja, em dia/mês/ano. O método usa o mesmo nome que a loja já mostra no checkout. Se a loja gravou um texto que não é um desses métodos, a fatura mostra esse texto. Sem método, a linha não aparece.

A tabela tem Produto, Quantidade e Preço. O preço é o total da linha, em reais, o valor gravado no item. Abaixo do nome entra a observação do item, quando o pedido a tiver. Se os itens passarem de uma página, a página seguinte continua a lista e repete o cabeçalho da tabela.

Quando o pedido tem observação, ela aparece com o título Observações.

Os valores são os gravados no pedido e fecham a conta: subtotal, menos o desconto, mais a taxa que ficou, é o total.

- Subtotal.
- Desconto, só quando o desconto é maior que zero. Mostra o valor e, quando houver, os códigos que deram esse desconto.
- Entrega, quando o pedido é entrega, inclusive se a taxa ficou zero. Se o pedido tem nome de região, a linha traz «via» e esse nome.
- Retirada, quando o pedido é retirada e a taxa é maior que zero.
- Total, em destaque.

Tipo de entrega é Entrega ou Retirada. Quando há dia combinado, a linha é Data de entrega ou Data de retirada, com esse dia em dia/mês/ano, o mesmo dia gravado. Se houver horário ou faixa combinada, o texto entra na mesma linha. Sem dia, a linha não aparece.

Quando a loja tem WhatsApp, o rodapé diz: Em caso de dúvidas, entre em contato via WhatsApp, seguido do número. Sem WhatsApp, a frase não aparece.

A fatura não traz status de pagamento, código Pix, dado de cartão, e-mail nem identificador interno.

## Aceite

- [ ] Na página da conta, «Olá, {nome}!» e «Bem-vindo à sua área do cliente.» ficam no topo do conteúdo, e Sair fica à direita, no mesmo arranjo e no mesmo tipo de botão de Continuar comprando no carrinho. Sair não está no header da loja nem no menu Minha Conta, e não aparece em Meus Dados, Pedidos ou na ficha. Sair encerra a sessão do cliente nesta loja. A conta deixa de mostrar dados e pedidos. Os pedidos continuam, e entrar de novo os lista. A sessão de outra loja e a de quem administra continuam.
- [ ] Pedidos lista todos os pedidos da pessoa nesta loja, do mais novo ao mais antigo, com número, quando foi feito, status e total. A linha abre a ficha. Sem pedido, avisa e não oferece fatura. Pedido de outra pessoa não aparece.
- [ ] Início continua com no máximo cinco recentes e os dados de hoje. A linha abre a mesma ficha.
- [ ] A ficha do cliente é só leitura e mostra itens, valores, recebimento e Baixar fatura. Não grava status, item, total nem pagamento. Pedido cancelado abre e baixa. Pedido de outra pessoa, de outra loja, inexistente, ou com a pessoa deslogada, não abre e não devolve PDF.
- [ ] Quem abre a ficha do pedido na loja baixa a mesma fatura. Quem não abre essa ficha não baixa. Pedido sem cliente sai na ficha da loja e em nenhuma conta.
- [ ] O arquivo se chama `Fatura-{número do pedido}.pdf` e é um PDF. O número é o do pedido. Duas baixadas não criam outro número.
- [ ] A fatura traz título Fatura, nome da loja, logo se houver, documento se houver, endereço da loja se houver, cliente, número, data no fuso da loja, método, itens, observação do pedido se houver, subtotal, desconto se houver, taxa, total, tipo de recebimento, dia combinado se houver e WhatsApp se houver. Subtotal de R$ 259,00 e entrega de R$ 22,00 fecham em R$ 281,00. Com desconto de R$ 10,00 e taxa zero, o total é R$ 10,00 a menos que o subtotal.
- [ ] Com a loja no fuso de São Paulo, pedido gravado às 02:30 UTC sai na fatura com o dia anterior. O dia combinado aparece como o dia gravado.
- [ ] Nome, telefone e endereço da fatura são os do pedido. Mudar o cadastro não os troca. Trocar o documento da loja muda a próxima fatura.
- [ ] Em Informações da Loja, digitar o documento aplica a máscara de CPF até 11 dígitos e a de CNPJ do 12º ao 14º. Letra e dígito extra não entram. `390.533.447-05` e `27.776.980/0001-75` gravam, também colados sem máscara, e reabrem formatados. `111.111.111-11`, `00.000.000/0000-00` e texto que não é documento não gravam e não apagam o anterior. Vazio apaga. Outra loja não imprime esse documento.

## Fora de escopo

- Nota fiscal, NFC-e, imposto e consulta à Receita.
- Romaneio, duplicata e segundo modelo de PDF.
- Mandar a fatura por e-mail ou WhatsApp. O rodapé só escreve o número.
- Editor de modelo, cor, papel e logo exclusiva da fatura.
- Guardar o PDF, numerar fatura fora do número do pedido, ou datar a emissão num dia diferente do pedido.
- Tornar o documento obrigatório, bloquear a loja sem ele, cobrar assinatura ou exigir documento único entre lojas.
- Campo novo de observação no checkout.
- Baixar na lista, em massa ou no painel, sem abrir o pedido.
- Mudar o Sair de quem administra.
- Sair no header da loja ou no menu que se repete nas outras telas da conta.

## Dispensado

Vazio até o usuário tirar um critério.
