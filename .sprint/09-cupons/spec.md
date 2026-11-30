# Spec — Cupons da loja
Status: aceita

## Por quê

A loja não consegue dar um desconto com regra. O pedido já reserva um valor de desconto, e esse valor nasce zerado. Quem vende sob encomenda não solta um código para um cliente, uma categoria ou um valor de carrinho, e não limita quantas vezes o código vale.

Com esta sprint, quem administra produtos e categorias cadastra o cupom. A pessoa aplica o código no carrinho e no checkout. O total que ela vê é o total que o pedido grava e que o pagamento cobra.

## Comportamento

Quem administra produtos e categorias vê Cupons no menu da loja, abre a lista e o formulário, cria, edita e apaga. Quem não administra não vê o menu, não abre a tela e não grava. Cupom de outra loja não aparece, não vale e não é apagado, mesmo com o código igual.

A lista começa vazia, com um caminho para criar. Ela mostra código, descrição, status, desconto, usos e validade, e acha pelo código sem distinguir maiúscula. Criar e editar usam o mesmo formulário. A lista e o formulário apagam o cupom aberto. A loja confirma antes. Não há lixeira: confirmou, sai da lista.

O formulário novo abre em rascunho. Salvar com dado inválido não grava nada daquele envio. Reabrir mostra o que foi gravado. Valor em reais segue o mesmo padrão do preço do produto: texto que não é valor não grava e não vira zero.

### Campos

- Código. Obrigatório. Só letras e números, de 1 a 32 caracteres, sem espaço. A loja não distingue maiúscula de minúscula: `verao` e `VERAO` são o mesmo cupom. O botão de gerar preenche 6 caracteres, entre letras de A a Z e dígitos de 0 a 9, em maiúsculas. Se esse código já existe na loja, o botão sorteia outro. O botão não salva sozinho.
- Descrição. Opcional, até 200 caracteres. Só a loja vê, na lista e no formulário. A pessoa que compra não vê.
- Status. Rascunho ou publicado.
- Tipo de desconto. Porcentagem ou fixo.
- Valor. Na porcentagem, maior que zero e no máximo 100, com até duas casas (10,5 vale). No fixo, um valor em reais maior que zero. Pode ficar vazio só quando o frete grátis está ligado: aí o cupom não dá desconto em produto.
- Frete grátis. Pode acompanhar os dois tipos.
- Data de expiração. Opcional. É um dia, sem horário. O cupom vale até o fim desse dia no fuso da loja. No dia seguinte, não vale. Sem data, não vence por tempo. Data no passado pode ser gravada: o cupom fica vencido para quem compra.
- Gasto mínimo e gasto máximo. Opcionais, em reais. Os dois olham o subtotal dos produtos do carrinho, antes do cupom e sem a taxa de entrega ou de retirada. Com os dois preenchidos, o mínimo não pode passar do máximo.
- Uso individual. Ligado, esse cupom não fica junto de outro.
- Excluir itens em oferta. Ligado, o cupom inteiro deixa de valer se o carrinho tiver algum item em oferta. Item em oferta é produto com preço riscado preenchido e maior que o preço de venda. Preço riscado vazio, igual ou menor não é oferta. A vitrine continua mostrando só o preço de venda.
- Produtos válidos e categorias válidas. Opcionais. Vazios, o cupom olha todos os itens. Preenchidos os dois, o item entra se estiver na lista de produtos ou em uma das categorias. Um produto em várias categorias entra com uma só. Produto ou categoria de outra loja não grava.
- Telefones válidos. Opcional. Cada número é um telefone brasileiro com DDD, na mesma máscara dos outros telefones da loja. Duas grafias do mesmo número são uma. Vazio não restringe.
- Limite de uso por cupom e limite de uso por cliente. Opcionais. Inteiro a partir de 1. Vazio não limita. Zero não grava.

Cupom publicado precisa de código e de ao menos um efeito: desconto ou frete grátis. Rascunho obedece as mesmas regras de campo.

### No carrinho e no checkout

A pessoa digita o código no carrinho e no checkout. É o mesmo conjunto de cupons daquela loja: aplicar num lado aparece no outro. Esvaziar o carrinho tira os cupons. Outra loja não leva esses cupons.

Aplicar código vazio pede o código. Código com espaço nas pontas usa o miolo. A pessoa pode tirar um cupom. Tirar não conta uso.

O carrinho mostra o subtotal dos produtos, o desconto e o valor dos produtos depois do desconto. Não passa a mostrar a taxa. Se algum cupom aplicado dá frete grátis, o carrinho avisa que a entrega fica grátis. O aviso de pedido mínimo da loja continua sobre o subtotal dos produtos, antes do cupom.

O checkout mostra subtotal, desconto, taxa e total. A taxa é a da retirada ou da entrega já escolhida. Frete grátis zera a taxa de entrega daquele pedido. Não zera taxa de retirada. Se a regra da loja já tinha zerado a entrega, ela continua zerada.

O total a pagar é o subtotal dos produtos, menos o desconto, mais a taxa que sobrou. Esse é o valor do pagamento manual e do pagamento online. Trocar o cupom, a quantidade, o produto ou o recebimento recalcula antes de cobrar. Um total antigo não é cobrado.

Se o total a pagar fica zero, o pedido fecha, não abre cobrança e nasce pendente, com pagamento pago. Não há o que cobrar.

Cupom que não muda nem o desconto nem a taxa, diante do que já está aplicado, não entra. A pessoa vê o motivo.

### Quanto desconta

O desconto olha o preço de venda atual, vezes a quantidade. Não olha a taxa.

Porcentagem incide sobre a soma dos itens a que o cupom se aplica. O resultado vai ao centavo mais próximo, e meio centavo sobe. 10% de R$ 1,99 é R$ 0,20.

Fixo tira o valor uma vez dessa mesma soma, não uma vez por unidade. Não tira mais do que essa soma.

Cada cupom calcula no preço original, sem descontar o cupom vizinho. A soma não passa do subtotal de todos os produtos. O que passar sai do cupom aplicado por último. A pessoa vê cada código e o desconto que ele deu depois desse limite. Os itens do pedido continuam no preço de venda. O desconto é do pedido.

Dois cupons de 10% num carrinho de R$ 50 dão R$ 5 cada, R$ 10 no pedido. Cupom fixo de R$ 100 nesse carrinho dá R$ 50. Cupom de 10% só num item de R$ 40, com outro item de R$ 10 no carrinho, dá R$ 4.

### Quando não entra

A pessoa vê o motivo. O cupom não entra quando:

- o código não existe na loja
- está em rascunho
- o dia de expiração já passou no fuso da loja
- o subtotal dos produtos é menor que o gasto mínimo, ou maior que o gasto máximo
- o uso individual impede combinar com um cupom que já está aplicado; o que já estava fica
- excluir itens em oferta está ligado e o carrinho tem item em oferta; nesse caso nem o frete grátis desse cupom vale
- há produtos ou categorias válidos e nenhum item do carrinho entra
- há telefones válidos e o telefone do pedido não é um deles
- há limite por cliente, ou telefones válidos, e o pedido está sem telefone válido
- os pedidos não cancelados que já usaram o cupom atingiram o limite do cupom
- os pedidos não cancelados daquele telefone, naquela loja, atingiram o limite por cliente

O telefone que vale é o informado no pedido, não o de uma sessão diferente. A mesma regra de telefone da loja trata `(11) 99999-9999` e `11999999999` como o mesmo número. Dá para comprar sem entrar na conta, como hoje.

Frete grátis sozinho, em retirada, não muda a taxa de retirada: o cupom não entra. Frete grátis sozinho, com a entrega já grátis pela regra da loja, também não entra.

### Uso

Um uso é um pedido não cancelado daquela loja que gravou aquele cupom. Pendente, confirmado e concluído contam. Cancelado não conta, inclusive o cancelado pelo pagamento. Cancelar de novo não devolve o uso duas vezes.

O limite é conferido de novo ao gravar. Duas pessoas no último uso: um pedido fica com o cupom e o outro não fecha com ele.

Reabrir um pedido cancelado que usou o cupom só acontece se o limite do cupom e o limite daquele telefone ainda comportarem esse pedido. Se não comportarem, o pedido continua cancelado. Reabrir não refaz vigência, rascunho, gasto, oferta, produto, categoria nem telefone: o desconto gravado permanece. Publicar de novo ou baixar o limite não altera o pedido que já existe. Cupom já apagado não entra nessa conta: o pedido reabre com o desconto que já estava gravado.

A lista mostra a contagem de usos não cancelados. Com limite do cupom, mostra também o limite.

### Pedido gravado

O pedido guarda os códigos, o desconto de cada um, o desconto total e a taxa cobrada. A tela do pedido, para a loja, mostra isso. Editar ou apagar o cupom depois não muda esses números. O código apagado pode ser cadastrado de novo. O pedido antigo continua mostrando o código e os valores da compra, mesmo que o código novo tenha outra regra. O total na conta de quem comprou é o total gravado.

No carrinho e no checkout, o cupom apagado deixa de valer na hora em que a tela recalcula. A pessoa vê que o código não existe. Fechar o pedido não grava com ele.

Fechar o pedido recalcula no servidor. Se um cupom aplicado deixou de valer, o pedido não grava, a pessoa vê o motivo e esse cupom sai do resumo.

### O que permanece

O pedido mínimo da loja continua sobre o subtotal dos produtos, antes do cupom, para retirada e entrega. A entrega grátis da loja, acima de um valor, continua sobre esse mesmo subtotal e só na entrega. O preço riscado não aparece na vitrine. Quem compra não ganha uma lista pública de cupons: só usa o código que digitar.

## Aceite

- [ ] Quem administra produtos e categorias vê Cupons, abre a lista vazia e o formulário, grava e reabre o que gravou. Quem não administra não vê o menu, não grava e não apaga. Cupom de outra loja não aparece, não é aceito e não é apagado.
- [ ] A lista e o formulário apagam o cupom depois da confirmação. Ele sai da lista, o código pode ser cadastrado de novo e deixa de ser aceito no carrinho. Cancelar a confirmação mantém o cupom. Pedido já gravado continua com o código, o desconto e a taxa da compra, e reabre mesmo com o cupom apagado.
- [ ] O código é obrigatório, só letras e números, até 32 caracteres, único na loja sem distinguir maiúscula. O botão preenche 6 caracteres entre A–Z e 0–9 e não salva sozinho. Código repetido, inclusive só pela maiúscula, não grava.
- [ ] A descrição fica na lista e no formulário e não aparece para quem compra. O formulário novo abre em rascunho. Rascunho não é aceito no carrinho.
- [ ] Porcentagem acima de 100, zero, ou com mais de duas casas não grava. Fixo usa a mesma regra de valor do preço: inválido não vira zero e não grava. Sem desconto e sem frete grátis, não grava. Com frete grátis, o valor pode ficar vazio.
- [ ] Gasto mínimo maior que o gasto máximo não grava. Limite zero não grava. Telefone inválido não grava. Produto ou categoria de outra loja não grava. Data de expiração reabre como o dia gravado.
- [ ] 10% de um carrinho de R$ 50 dá R$ 5. 10% de R$ 1,99 dá R$ 0,20. Fixo de R$ 15 num elegível de R$ 50 dá R$ 15 uma vez, com várias unidades. Fixo maior que o elegível para no elegível.
- [ ] Cupom só de um produto, ou só de uma categoria, não desconta o resto. Com produtos e categorias preenchidos, entra item que seja um dos produtos ou de uma das categorias.
- [ ] Dois cupons sem uso individual somam o desconto de cada um sobre o preço original. A soma não passa do subtotal dos produtos, e o excedente sai do último aplicado. Uso individual recusa o segundo e mantém o primeiro.
- [ ] Frete grátis zera a taxa de entrega e não zera a taxa de retirada. O total cobrado no manual e no online é subtotal menos desconto mais a taxa que sobrou. Total zero fecha o pedido sem cobrança, pendente e pago.
- [ ] Gasto mínimo e máximo olham o subtotal dos produtos, sem taxa e antes do cupom. Abaixo do mínimo ou acima do máximo, o cupom não entra.
- [ ] Com excluir itens em oferta, um item com preço riscado maior que o preço de venda impede o cupom inteiro, inclusive o frete grátis. Preço riscado vazio, igual ou menor não impede. A vitrine segue sem o preço riscado.
- [ ] Telefone da lista, em qualquer grafia já aceita pela loja, deixa usar. Outro telefone, ou telefone vazio quando há lista ou limite por cliente, não deixa. Sem essas duas restrições, o pedido sem telefone continua podendo usar o cupom.
- [ ] O limite do cupom e o limite do telefone contam pedidos não cancelados. No último uso simultâneo, só um pedido fica com o cupom. Cancelar, também pelo pagamento, libera o uso uma vez. Reabrir acima do limite não reabre o pedido.
- [ ] O pedido da loja mostra os códigos, o desconto de cada um e a taxa cobrada. Mudar o cupom depois não muda o pedido. Cupom que vence ou estoura o limite entre aplicar e fechar impede a gravação e sai do resumo.
- [ ] O pedido mínimo da loja e a entrega grátis acima de um valor continuam sobre o subtotal dos produtos, antes do cupom. O carrinho avisa frete grátis sem passar a exibir a taxa.

## Fora de escopo

- Apagar vários cupons de uma vez, lixeira e importar planilha.
- Lista negativa de produto ou de categoria, e um terceiro tipo que desconta por unidade.
- Limite de quantas unidades o cupom cobre, brinde, produto de graça e cupom sem código.
- Data de início, hora de expiração e página pública listando cupons.
- Aplicar, trocar ou tirar cupom num pedido já gravado, pela tela da loja.
- Mostrar o preço riscado na vitrine, ou mudar o que é item em oferta.
- Mudar o pedido mínimo da loja ou a entrega grátis acima de um valor.
- Zerar taxa de retirada.
- Mandar o código por WhatsApp, e-mail ou campanha.
- Cupom na página da plataforma, fora de uma loja.
- Relatório de campanha além da contagem de usos na lista e dos códigos no pedido.

## Dispensado
