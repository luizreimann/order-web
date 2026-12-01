# Spec — Gateway Pagar.me
Status: aceita

## Por quê

Quem administra a loja só consegue cobrar online pelo Mercado Pago. Quem quer receber por outro gateway não tem essa opção, e o cliente não vê outro caminho de Pix ou cartão.

Com esta sprint, a loja configura o Pagar.me ao lado do Mercado Pago. Os dois podem ficar ativos juntos. O cliente escolhe um ou outro no mesmo checkout. O checkout online continua uma página só: esta sprint soma um gateway, e o próximo não pede uma página nova.

Na tela de pagamentos, os métodos ficam numa lista só. A forma de um gateway só entra nessa lista quando a integração dele está ativa, com uma badge ao lado do nome. A badge da integração deixa de ficar em «Não verificado».

O checkout passa a pedir o CPF de quem paga, em qualquer forma, porque a cobrança e o registro fiscal precisam desse documento.

## Comportamento

### A loja configura o Pagar.me

Em Pagamentos, na mesma lista de métodos, entram duas formas do Pagar.me: PIX (Pagar.me) e Cartão de crédito (Pagar.me). Nascem desligadas, também numa loja que já existia. A loja liga, desliga, renomeia, reordena e escreve a instrução com as mesmas regras dos métodos que já estão lá. O nome inicial traz o gateway, para não se confundir com PIX (Mercado Pago) nem com Cartão de crédito (Mercado Pago). Renomear não junta as linhas.

Quem já liga métodos liga estas duas. Quem não liga métodos não grava.

Na aba Métodos de pagamento há uma lista só. Não há bloco separado para manual, Mercado Pago ou Pagar.me. Cada forma traz uma badge ao lado do nome: Manual, Mercado Pago ou Pagar.me. A ordem dessa lista é a ordem do checkout. Reordenar muda a prévia e o que o cliente vê.

Os métodos manuais continuam sempre nessa lista. Uma forma de gateway só entra quando a integração dele está ativa, isto é, quando a credencial que cobra está gravada. Não depende de a pessoa ter testado a conexão. Sem essa credencial, a forma não aparece e a aba também não avisa que o gateway está faltando. Vale para o Mercado Pago e para o Pagar.me.

Sumir da lista não apaga o que a loja já ligou, renomeou ou ordenou. Quando a credencial volta, a forma volta no lugar em que estava. Quem abre a aba de métodos vê a forma se a loja tem a integração, mesmo sem ver o segredo.

Abaixo da lista, o título Prévia da encomenda passa a ser Prévia. A prévia mostra só as formas ligadas, na mesma ordem da lista.

Na integração, ao lado do Mercado Pago, a loja grava a credencial do Pagar.me. Quem já vê a credencial do Mercado Pago vê esta. Quem só liga métodos não vê segredo.

O segredo de cobrança não volta inteiro para a tela. A tela mostra máscara. Salvar com o campo vazio preserva o que já está gravado. Há como apagar. O que o checkout transparente precisa no navegador pode aparecer, no mesmo espírito da chave pública do Mercado Pago. Gravar um gateway não apaga a credencial do outro. Gravar métodos não apaga credencial.

A loja testa a conexão sem criar pedido e sem cobrar ninguém. O teste não revela o segredo. Falha do teste não mostra o segredo.

Na aba Integrações, ao lado do Mercado Pago e do Pagar.me, não existe a badge «Não verificado». Sem credencial, a badge diz «Não configurado». Com a credencial gravada, não há aviso de pendência. Um teste que passa mostra «Conectado». Um teste que falha mostra «Falha na conexão». Abrir a tela de novo, com a mesma credencial, não recoloca «Não verificado». Trocar ou apagar a credencial tira «Conectado» e «Falha na conexão».

Quando o endereço da loja é https público, a integração mostra o endereço que a loja cadastra no painel do Pagar.me para avisar um pagamento. Fora isso, não mostra. A cobrança não depende de a pessoa colar esse endereço.

Sem a credencial que cobra, PIX (Pagar.me) e Cartão de crédito (Pagar.me) não aparecem no checkout, mesmo ligados. Com a credencial e a forma desligada, também não aparecem. Mercado Pago no checkout segue a mesma regra: ligado sem credencial não aparece.

### CPF de quem paga

O checkout pede CPF em todo pedido, com método manual, Mercado Pago ou Pagar.me. O campo é obrigatório. Enquanto a pessoa digita, a máscara é a de CPF, `000.000.000-00`. Letra não entra. O 12º dígito não entra. Colar só os números cai na mesma máscara.

Concluir o pedido valida o CPF. São 11 dígitos e dígitos verificadores válidos. Número com todos os dígitos iguais não vale. CNPJ não vale. CPF inválido não cria pedido. O campo continua mostrando a máscara e o erro.

O pedido guarda os 11 dígitos. A ficha do pedido na loja e a ficha na conta mostram o CPF formatado. Duas grafias do mesmo número são o mesmo CPF. O documento da loja não entra no lugar e não muda por causa deste campo.

Pedido que já existia continua sem CPF. A pessoa que entra na conta e já deixou um CPF num pedido desta loja vê o campo preenchido. Ela pode trocar antes de concluir. O pedido novo guarda o que foi enviado. O pedido antigo não muda. Outra loja não vê esse CPF.

O Pix do Pagar.me envia esse CPF, com o nome, o e-mail e o telefone do pedido. Sem ele, o Pix não é cobrado.

### Os dois no checkout

O checkout online é uma página só, para este gateway e para o Mercado Pago. Escolher a forma, ver o Pix e digitar o cartão acontecem nessa página. Não há página só do Pagar.me, nem envio da pessoa para uma página do Pagar.me para concluir.

Com os dois configurados e ligados, o cliente vê as formas de cada um como opções separadas, mais as manuais que já estavam ligadas. Pagar com uma não cobra a outra. Desligar ou tirar a credencial de um não esconde o outro.

O cartão de débito continua só no Mercado Pago. Esta sprint não cria débito nem boleto no Pagar.me.

Pix do Pagar.me usa a mesma apresentação de código e QR do Pix online que a loja já tem. A pessoa copia ou lê o código sem sair do checkout. Cartão do Pagar.me é digitado nessa mesma página. O número do cartão não fica gravado na loja, não volta na tela e não entra em registro. O valor cobrado é o total do pedido, recalculado pela loja. Número vindo do navegador não muda esse total. O cartão é à vista, como o cartão online já é hoje.

E-mail, estoque, mínimo, taxa e o restante do checkout online valem igual para as duas formas do Pagar.me. O CPF vale para todas as formas, não só para estas duas. Recusa não marca o pedido como pago, e a pessoa pode tentar de novo. Tentar de novo uma cobrança já aceita não abre outro pedido nem cobra de novo.

O pedido grava a forma escolhida. A ficha da loja e o histórico de pagamentos mostram que foi Pagar.me, não Mercado Pago.

Pix do Pagar.me vale pelo mesmo prazo do Pix online que a loja já usa. Vencido e ainda não pago, deixa de ser pagável. O pedido só muda quando o gateway confirma o estado. Pagamento já pago não é desfeito por essa regra. Cartão não vence por essa regra.

Um aviso de pagamento só muda o pedido depois que a loja reconhece que o aviso é daquele gateway e daquela loja, e então lê o estado no gateway. O texto do aviso não é o estado. Aviso de uma loja não muda pedido de outra. Gateway que a loja não tem responde como aviso inexistente, como hoje.

Loja sem Pagar.me configurado segue só com o que já tinha: manuais e, se integrado, Mercado Pago, inclusive o débito.

## Aceite

- [ ] PIX (Pagar.me) e Cartão de crédito (Pagar.me) entram na lista de métodos, desligados, também em loja que já existia. Ligar, desligar, renomear, reordenar e instrução seguem as regras dos outros métodos. Quem não liga métodos não grava. Gravar a lista não apaga credencial do Pagar.me nem do Mercado Pago.
- [ ] Na aba Métodos de pagamento há uma lista só, sem bloco separado por gateway. Cada forma tem uma badge ao lado do nome: Manual, Mercado Pago ou Pagar.me. A ordem da lista é a ordem do checkout e da Prévia. O título deixa de ser Prévia da encomenda.
- [ ] Uma forma do Mercado Pago ou do Pagar.me só entra nessa lista com a credencial que cobra gravada. Não depende do teste de conexão. Sem essa credencial, a forma não aparece e a aba não avisa que o gateway falta. Os métodos manuais continuam. Quem não vê o segredo ainda vê a forma, se a loja tem a integração. Apagar a credencial tira a forma da lista e não apaga o que estava ligado, renomeado ou ordenado: a credencial voltando, a forma volta no lugar em que estava.
- [ ] Quem já vê a credencial do Mercado Pago grava a do Pagar.me ao lado, sem apagar a do Mercado Pago. O segredo não volta inteiro: a tela mascara, vazio preserva, e há como apagar. Quem só liga métodos não vê esse segredo. O teste de conexão não cria pedido, não cobra e não revela o segredo.
- [ ] Na aba Integrações, a badge ao lado do Mercado Pago e do Pagar.me não diz «Não verificado». Sem credencial, diz «Não configurado». Com credencial gravada, não há aviso de pendência. Teste que passa mostra «Conectado»; teste que falha mostra «Falha na conexão». Reabrir a tela com a mesma credencial não recoloca «Não verificado». Trocar ou apagar a credencial tira «Conectado» e «Falha na conexão».
- [ ] O checkout pede CPF em todo pedido, inclusive método manual e Mercado Pago. A máscara é `000.000.000-00`. Letra e o 12º dígito não entram. `390.533.447-05` conclui, também colado sem máscara, e a ficha mostra `390.533.447-05`. `111.111.111-11`, CNPJ e vazio não criam pedido. O documento da loja não preenche o campo e não muda. Pedido antigo continua sem CPF. Quem entra na conta e já deixou um CPF nesta loja vê o campo preenchido, pode trocar, e o pedido antigo não muda. Outra loja não vê esse CPF.
- [ ] Com credencial e as duas formas ligadas, o checkout mostra PIX (Pagar.me) e Cartão de crédito (Pagar.me). Sem credencial, ou com a forma desligada, não mostra. Mercado Pago ligado e configurado continua na mesma página, inclusive o débito. Desligar um não esconde o outro. O Pix do Pagar.me usa o CPF do pedido.
- [ ] Com os dois ativos, mais uma forma manual ligada, o cliente vê as cinco escolhas separadas. Pagar uma não cobra a outra. O pedido e o histórico dizem qual gateway foi.
- [ ] Pix do Pagar.me aparece na mesma apresentação de código e QR do Pix online, na mesma página. Cartão do Pagar.me é digitado nessa página, à vista. A pessoa não vai a uma página do Pagar.me para concluir. O número do cartão não fica gravado, não volta na tela e não entra em registro. O valor cobrado é o total do pedido recalculado pela loja.
- [ ] Recusa não marca o pedido como pago, e a pessoa pode tentar de novo. Cobrança já aceita, repetida, não abre outro pedido nem cobra de novo.
- [ ] Pix do Pagar.me vencido e não pago deixa de ser pagável. O pedido só muda quando o gateway confirma o estado. Pago não é desfeito. Cartão não vence por essa regra. O prazo é o mesmo do Pix online que a loja já usa.
- [ ] Aviso de pagamento de outra loja, ou de gateway que a loja não tem, não muda o pedido. O estado aplicado é o lido no gateway, não o texto do aviso.
- [ ] Loja sem Pagar.me segue com manuais e, se o Mercado Pago estiver integrado, com as formas dele no checkout, inclusive o débito. O checkout online continua uma página só.

## Fora de escopo

- Boleto, cartão de débito, voucher e parcelamento no Pagar.me.
- Página hospedada do Pagar.me, ou mandar a pessoa sair da loja para concluir.
- Outro gateway além do Pagar.me. O checkout fica uma página só para o próximo caber; esta sprint não o entrega.
- Mudar a cobrança do Mercado Pago. O débito dele continua. A tela de pagamentos muda na lista única de métodos, na Prévia e na badge da integração.
- Tirar os avisos de gateway que ainda não existe na aba Integrações.
- Mudar o pagamento manual para passar por gateway, a ficha que marca pago sem gateway, ou o documento da loja na fatura. O CPF de quem paga não entra na fatura.
- Campo de CPF na ficha do cliente no admin, ou aceitar CNPJ de quem paga.
- Split, assinatura, marketplace e painel de antifraude.
- Taxa do gateway na tela, ou repasse dessa taxa no total do pedido.

## Dispensado

Vazio até o usuário tirar um critério.
