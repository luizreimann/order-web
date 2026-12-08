# Custos de um checkout próprio da quitanda

Notas de pesquisa para a unit economics de um checkout da plataforma (quitanda.app) que fica com um spread em cima do recebimento. Data da coleta: 2 de dezembro de 2026. Figuras em reais. O que não tem URL fica em Gaps e não entra na conta como fato.

Premissa que organiza o resto: o preço que o lojista vê no site de um PSP (Asaas, InfinitePay) não é a pilha de intercâmbio, bandeira e Pix. É o preço de varejo. O atacado que a quitanda pagaria a um subadquirente white-label não apareceu em lista pública nesta coleta. A margem só existe na diferença entre esse varejo e esse atacado, menos fraude, chargeback e o custo de carregar o float.

## Qual é a pilha de custo do cartão não presente em 2025–2026?

### Takeaway

A tabela vigente de intercâmbio Visa, Mastercard e Elo para cartão não presente, e o teto do débito do Banco Central, não foram recuperados nesta coleta. O que está publicado e fechado é o preço de varejo online (Asaas, página lida em 2/12/2026) e o custo agregado de intercâmbio + bandeira + processamento que o PagBank desembolsou no 3T26 sobre o TPV inteiro, mistura de presença, não presença e Pix: 1,27% do TPV, sem abertura por componente.

### Cited Findings

- Asaas, página de preços lida em 2/12/2026, cobrança online (não é o Asaas Tap). A página mostra dois números no crédito e no Pix; o texto diz que há promoção de 3 meses para cliente novo e que, depois, valem as taxas da página. A coluna mais alta é tratada aqui como preço padrão e a mais baixa como promoção. Pix recebido: R$ 1,59 por transação no padrão e R$ 0,79 na promoção. Boleto: os mesmos R$ 1,59 e R$ 0,79. Débito: um único preço, R$ 0,35 + 1,89%. Crédito à vista: R$ 0,49 + 2,99% padrão e R$ 0,49 + 1,99% promoção. De 2 a 6 parcelas: R$ 0,49 + 3,49% e R$ 0,49 + 2,49%. De 7 a 12: R$ 0,49 + 3,99% e R$ 0,49 + 2,99%. De 13 a 21: R$ 0,49 + 4,29% e R$ 0,49 + 3,29%. O percentual incide sobre o valor total da venda. A página diz que a promoção, se a conta for criada na data da leitura, vale até 02/03/2027. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- A mesma página, no FAQ, afirma que o crédito custa R$ 0,49 mais 1,99% sobre o total, e o exemplo de R$ 200 em 5 vezes fecha essa conta: líquido R$ 195,53, que é 200 − 0,49 − 1,99% × 200. Esse 1,99% não bate com a coluna de 2 a 6 parcelas da tabela (2,49% promoção ou 3,49% padrão). A página se contradiz. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- Asaas separa a antecipação do MDR. FAQ: antecipar à vista custa 1,25% ao mês; a prazo, 1,70% ao mês. O recebimento antecipado é em até 2 dias úteis, sujeito a análise de crédito. O mesmo FAQ diz que, sem antecipar, o à vista entraria em D+32. Outro bloco da página escreve 1,25% ao mês tanto para à vista quanto para parcelado, sem o 1,70%. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- Asaas Tap é outro produto (presencial no celular): débito 1,25% sem o R$ 0,35; crédito a partir de 2,99% sem o R$ 0,49; antecipação à vista 0% e parcelado a partir de 1,25%. O simulador avisa que os valores da página de link não valem para o Tap. Não usar o Tap como preço de checkout. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- InfinitePay, página de taxas lida em 2/12/2026, manchete: Pix 0,0%, débito a partir de 0,75%, crédito à vista a partir de 2,69%, crédito em 12 vezes a partir de 8,99%. O texto diz que as taxas caem com o faturamento do mês anterior e que o faturamento que define o plano inclui maquininha, InfiniteTap e link de pagamento. Pix não entra nessa meta porque é gratuito. Há a frase: taxas do plano não antecipado são débito em 1 dia útil e crédito a partir de 30 dias, com antecipação sob demanda no app. — [InfinitePay, Taxas](https://www.infinitepay.io/taxas)
- A mesma página de InfinitePay repete blocos de “Link de pagamento” com números bem mais altos do que a manchete. Um bloco legível mostra débito 2,58% e crédito à vista 4,91%, e outro mostra crédito à vista 4,20% com Pix na casa de 0%. O HTML não rotula de forma confiável qual faixa de faturamento e qual canal (maquininha versus link) pertence a cada célula. A manchete “a partir de 0,75% / 2,69%” não pode ser lida como o preço de checkout online de uma doceria pequena. — [InfinitePay, Taxas](https://www.infinitepay.io/taxas)
- PagBank, release do 3T26 (6-K de 16/11/2026, trimestre encerrado em 30/09/2026). TPV R$ 131,4 bilhões. Receita GAAP R$ 5.087 milhões. Receita excluindo intercâmbio, taxa de bandeira e outros custos de processamento (ex-ITC) R$ 3.424 milhões. Custos de transação R$ 1.663 milhões, queda explicada por menor intercâmbio e taxa de bandeira ligados à mudança de mix. A diferença 5.087 − 3.424 é exatamente 1.663: o intercâmbio e a bandeira entram na receita bruta e saem no custo, e não são margem. Receita de Payments (MDR + antecipação de recebíveis + mensalidade de POS) R$ 2.533 milhões. Lucro bruto de Payments R$ 1.369 milhões, margem 54,0% sobre a receita de Payments (1.369 / 2.533). — [PagBank, 6-K de 16/11/2026](https://www.sec.gov/Archives/edgar/data/1712807/000155485526002394/MainDocument.htm)
- Stone, release do 3T26 (6-K, exhibit de 12/11/2026). TPV total R$ 147,4 bilhões, dos quais CTPV (só cartão) R$ 114,3 bilhões e Pix QR Code R$ 33,1 bilhões. Receita líquida de atividades de transação R$ 425,3 milhões, queda de 32,1% no ano, atribuída em parte à realocação de preço entre MDR de cartão e receita de antecipação (esta vai para a receita financeira) e ao mix com Pix crescendo mais que cartão. A companhia não publica neste release uma take rate única de pagamentos. CDI médio citado no texto: 14,90% no 3T25 e 13,96% no 3T26. — [StoneCo, earnings release 3T26](https://www.sec.gov/Archives/edgar/data/1745431/000207097926000294/stonecoearningsrelease3q26.htm)
- Mercado Pago (`/custos` inexistente; artigo de ajuda de tarifas sem tabela no HTML), Pagar.me (`/precos` redireciona para a home; `/taxas` voltou vazio), Stone (`/taxas` redireciona para a home) e PagBank (URL de taxas de venda online retornou 404) não entregaram, nesta coleta, uma tabela numérica de checkout online. — [Mercado Pago custos](https://www.mercadopago.com.br/custos); [Pagar.me](https://www.pagar.me/); [Stone](https://www.stone.com.br/); [PagBank](https://pagbank.com.br/)

### Inferences

- Custo agregado PagBank de intercâmbio + bandeira + processamento sobre o TPV do trimestre: 1.663 / 131.400 = 1,266% do TPV. Isso é o livro inteiro (maquininha, link, Pix, débito e crédito). Pix e débito puxam a média para baixo. Não é o intercâmbio de crédito não presente nem de parcelado loja. É um teto frouxo para “quanto a bandeira e o emissor levam num adquirente grande e misturado”, não um piso de checkout de encomenda.
- Receita de Payments do PagBank sobre o TPV: 2.533 / 131.400 = 1,93%. Lucro bruto de Payments sobre o TPV: 1.369 / 131.400 = 1,04%. Essa receita já inclui antecipação e aluguel de maquininha, e o lucro bruto já descontou custo financeiro e perdas na proporção que o release atribui a Payments. Não é o spread que sobra para uma plataforma que só revende checkout.
- No varejo online do Asaas, o parcelado loja encarece o MDR em degraus de cerca de 50 pb a cada faixa (2,99% à vista, 3,49% em 2–6, 3,99% em 7–12, 4,29% em 13–21), mais R$ 0,49, e a antecipação é cobrada à parte (1,25% ou 1,70% ao mês). Na InfinitePay a manchete de 12 vezes “a partir de 8,99%” já embute a antecipação de todas as parcelas no plano antecipado. Comparar 3,99% do Asaas com 8,99% da InfinitePay sem dizer se a antecipação está dentro é comparar coisas diferentes.
- Preço competitivo de referência para o modelo, só com o Asaas padrão (coluna alta), ticket suposto de R$ 120 (premissa, não fonte). A tarifa fixa vira percentual assim: R$ 0,49 / 120 = 0,408 ponto percentual, R$ 0,35 / 120 = 0,292 ponto percentual, R$ 1,59 / 120 = 1,325%:
  - Pix: 1,325%
  - Débito: 1,89 + 0,292 = 2,182%
  - Crédito à vista: 2,99 + 0,408 = 3,398%
  - Crédito 2–6: 3,49 + 0,408 = 3,898%
  - Crédito 7–12: 3,99 + 0,408 = 4,398%
- Mix pedido na pergunta (40% Pix, 45% crédito, 15% débito), com o crédito inteiro à vista: 0,40 × 1,325 + 0,45 × 3,398 + 0,15 × 2,182 = 0,530 + 1,529 + 0,327 = 2,386% do GMV.
- O mesmo mix com metade do crédito à vista e metade em 2–6 parcelas (premissa, porque a página não diz o mix de parcelas de doceria): crédito médio 3,648%; blend 0,40 × 1,325 + 0,45 × 3,648 + 0,15 × 2,182 = 2,499% do GMV. Este 2,50% é o “preço competitivo” C usado na projeção. Não inclui antecipação.

### Gaps

- Tabela de intercâmbio 2025–2026 de Visa, Mastercard e Elo para crédito e débito, card-present versus card-not-present, e a escada de parcelado loja de 2 a 12 vezes. Os PDFs chutados nas URLs das bandeiras voltaram 404 ou 403. O site do Banco Central é uma aplicação que não devolve o normativo no HTML. O Internet Archive estava fora. Não há número de intercâmbio citado neste arquivo.
- Teto regulatório do intercâmbio de débito (a circular histórica do BC) não foi relida na fonte. Não reconstituir de memória.
- Abertura, dentro dos R$ 1.663 milhões do PagBank, entre intercâmbio, taxa de bandeira e processamento. O release soma os três.
- Preço público de checkout do Mercado Pago, do Pagar.me e da Stone para crédito online, débito online e parcelado. As páginas visitadas não trouxeram a tabela.
- Participação de crédito à vista versus 2–6 versus 7–12 em doceria e encomenda. A Abecs tem “Balanço do setor” e “Panorama”, mas o HTML público não trouxe a estatística.
- Taxa de bandeira isolada (assessment) cobrada do adquirente, em pb e em centavos.

## Quanto custa receber Pix em 2026, e quanto a plataforma cobra do lojista?

### Takeaway

Para pessoa física, MEI e EI o Banco Central proíbe cobrar Pix de envio (transferência e compra) e de recebimento com finalidade de transferência; para as demais empresas o banco pode cobrar. O custo do participante do SPI (centavos por transação ou percentual) não foi localizado em tabela de 2026. No varejo, Asaas cobra R$ 0,79 a R$ 1,59 por Pix recebido e a InfinitePay anuncia Pix a 0%.

### Cited Findings

- Wikipédia, verbete Pix, seção Taxas, com a regra atribuída ao Banco Central: contas de pessoa física, MEI e empresário individual não podem ser cobradas no envio (transferência e compra) nem no recebimento com finalidade de transferência. A restrição não alcança as demais empresas, que podem ser cobradas a critério do banco. O verbete cita Itaú, Bradesco, Santander e Banco do Brasil como instituições que já cobram. — [Pix, Wikipédia](https://pt.wikipedia.org/wiki/Pix)
- A matéria ligada a esse trecho do verbete é de 5 de março de 2021 e fala em Pix de até R$ 10 para cliente PJ naqueles bancos. É número de 2021, não de 2026. Não usar como tarifa vigente. — [Tecnoblog, 05/03/2021](https://tecnoblog.net/418374/pix-custa-ate-r-10-para-clientes-pj-no-itau-bb-e-santander/)
- Asaas, mesma página de 2/12/2026: Pix recebido R$ 1,59 padrão e R$ 0,79 nos 3 meses promocionais, por transação, sem percentual. Pix de saída para pessoa jurídica: 30 transferências grátis por mês e depois R$ 2,00; QR dinâmico de pagamento é descrito como gratuito. Isso é tarifa de conta, não de recebimento de venda. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- InfinitePay: Pix a 0,0% na manchete, “taxa zero” em maquininha, QR impresso e aplicativo, e o texto de que pagamentos por Pix não contam no faturamento do plano porque são gratuitos e ilimitados. — [InfinitePay, Taxas](https://www.infinitepay.io/taxas)
- Stone 3T26: Pix QR Code R$ 33,1 bilhões no trimestre, 45,3% acima do 3T25, contra queda de 2,7% no TPV de cartão (R$ 114,3 bilhões). Pix é 33,1 / 147,4 = 22,5% do TPV da Stone nesse trimestre. É o mix de um adquirente de maquininha e banco, não o mix de doceria online. — [StoneCo, earnings release 3T26](https://www.sec.gov/Archives/edgar/data/1745431/000207097926000294/stonecoearningsrelease3q26.htm)

### Inferences

- Num ticket de R$ 120, o Pix do Asaas padrão é 1,59 / 120 = 1,33%. No promocional, 0,79 / 120 = 0,66%. Em R$ 60 o padrão vira 2,65%. Em R$ 250 cai para 0,64%. A tarifa fixa, não um percentual de intercâmbio, é o que decide se Pix “barato” ainda come o spread de uma encomenda pequena.
- Se a InfinitePay de fato liquida Pix a 0% para o lojista da faixa alta, o preço competitivo de Pix para quem compara com maquininha é zero. Cobrar os R$ 1,59 do Asaas numa doceria que já vê Pix grátis na InfinitePay não é “competitivo”; é outro produto (conta de cobrança com API). A quitanda, hoje, deixa o lojista no Mercado Pago ou no Pagar.me dele. O preço que esse lojista já paga em Pix não foi lido na fonte desses dois.
- O custo de um subadquirente para receber Pix (tarifa do SPI mais o que o participante direto retém) continua desconhecido. R$ 0,79–1,59 é o que um IP cobra do lojista final, não o que ele paga ao BC.

### Gaps

- Tabela 2025–2026 da tarifa do SPI/DICT cobrada do participante direto, em reais por transação e em percentual. As URLs de PDF chutadas no domínio do BC voltaram 404, e a página de Pix do BC não renderiza sem JavaScript.
- Tarifa vigente de Pix recebido em Itaú, Bradesco, Santander, Banco do Brasil, Mercado Pago e Pagar.me. O “até R$ 10” é de 2021.
- Se MEI e EI, comuns em doceria, estão de fato na isenção de recebimento. O verbete diz que sim para finalidade de transferência; compra em checkout pode ser outra finalidade. O regulamento do Pix não foi aberto.

## Qual é o MDR de atacado que um white-label cobra da plataforma?

### Takeaway

Não há, nesta coleta, lista pública de setup, mínimo mensal, percentual mais fixo nem taxa de antecipação cobrada por white-label ou subadquirente a uma plataforma. Zoop descreve o markup como função do produto e não publica o número. Tratar o preço do Asaas ou da InfinitePay como atacado seria inventar.

### Cited Findings

- Zoop, página institucional: infraestrutura white-label e a frase de que o cliente “monetiza o ecossistema definindo taxas personalizadas” com “o Markup da Zoop”. Nenhum percentual, nenhuma adesão, nenhum mínimo. — [Zoop](https://www.zoop.com.br/)
- iugu, home lida em 2/12/2026: fala em Pix, cartão, antecipação, subadquirência e white-label de conta, sem tabela de MDR. A URL `/precos` retornou 404. — [iugu](https://www.iugu.com/)
- Asaas é instituição de pagamento (código 461 no texto da própria página) e publica preço de lojista, inclusive API, checkout transparente e split, na mesma grade de R$ 0,49 + percentual. Não há uma segunda grade “para plataforma”. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- Celcoin `/precos/` retornou 404. Pagar.me não publicou grade na URL visitada.

### Inferences

- O único intervalo que dá para afirmar é o que não é intervalo de contrato: o varejo online observado vai de Pix R$ 0 a R$ 1,59 e de crédito à vista na casa de 2,69% (manchete InfinitePay, canal incerto) a 2,99% + R$ 0,49 (Asaas padrão) ou 4,91% num bloco de link da InfinitePay. O atacado tem de caber abaixo disso para sobrar spread. Quanto abaixo, a fonte não diz.
- A sensibilidade pedida (atacado 50 pb pior) está na seção própria. Ela não depende de inventar o nível do atacado: 50 pb a mais no W zeram um spread de 30 pb e deixam 10 pb num spread de 60 pb, antes de fraude e custo fixo.

### Gaps

- Setup, mínimo mensal, MDR percentual, tarifa fixa por transação e taxa de antecipação de contrato white-label (Zoop, Dock, Celcoin, Pagar.me marketplace ou equivalente) em 2025–2026. Não inventar faixa.
- Se o contrato típico repassa intercâmbio e bandeira por fora (IC++ / intercâmbio mais) ou entrega um MDR fechado. As páginas visitadas não dizem.

## Quem paga chargeback e fraude, e qual reserva rola numa plataforma nova?

### Takeaway

No 3T26 o PagBank lançou R$ 36 milhões de chargeback no próprio resultado, 2,7 pb do TPV do trimestre, num livro que não é comida online nem presente. Não há estatística publicada, nesta coleta, de chargeback ou fraude para alimento, presente e varejo pequeno online no Brasil, nem de reserva (rolling reserve) exigida de plataforma nova.

### Cited Findings

- PagBank 3T26: linha Chargebacks R$ 36 milhões, contra R$ 53 milhões no 3T25 (−31,2%) e R$ 37 milhões no 2T26. Nos nove meses, R$ 119 milhões contra R$ 185 milhões. O texto liga a queda da despesa de vendas a “total losses” menores, “driven by lower chargebacks”. A provisão de crédito é outra linha: R$ 94 milhões no 3T26 contra R$ 36 milhões no 3T25. A soma perdas + provisão de crédito é R$ 130 milhões. — [PagBank, 6-K de 16/11/2026](https://www.sec.gov/Archives/edgar/data/1712807/000155485526002394/MainDocument.htm)
- Asaas inclui “sistema antifraude” na lista de itens gratuitos da conta, ao lado de suporte. Não há preço de ferramenta de fraude para quem opera o risco, nem taxa de chargeback publicada na grade. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas)
- Abecs mantém página de “gestão unificada de fraudes” no menu, mas o HTML do balanço do setor não trouxe taxa de fraude nem de chargeback. — [Abecs, balanço](https://abecs.org.br/balanco-do-setor-de-meios-de-pagamento)

### Inferences

- Chargeback PagBank sobre o TPV do 3T26: 36 / 131.400 = 0,0274% = 2,7 pb. Nos nove meses: 119 / 393.100 = 3,0 pb. É despesa contábil em reais, não a razão de disputas (quantidade de chargebacks sobre quantidade de transações) que a bandeira monitora, e não é líquida de quanto foi recuperado do lojista. O release não abre a recuperação.
- O custo aparece no resultado do adquirente. Isso mostra que, nesse livro, o chargeback não é só “problema do lojista”: pelo menos a parcela não recuperada, ou a parcela que a contabilidade não reclassifica, fica no PagBank. Não dá para ler daí a cláusula de repasse.
- 2,7 pb num TPV majoritariamente presencial é a referência errada para encomenda online, e mesmo assim já come 9% de um spread de 30 pb e 3% de um spread de 100 pb. Qualquer vertical online pior do que esse livro come o spread mais depressa. Sem a taxa do vertical, o tamanho do buraco fica na sensibilidade, não num ponto estimado.

### Gaps

- Taxa de chargeback e de fraude, em pb do GMV ou em razão de transações, para alimento, presente e varejo pequeno online no Brasil em 2025–2026 (Ethoca, Visa, Abecs ou equivalente). Não encontrada.
- Quem a bandeira debita (emissor, adquirente, lojista) no texto vigente do regulamento, e o prazo de representação. Não relido.
- Rolling reserve típica de plataforma ou subcredenciador novo no Brasil: percentual, prazo e gatilho. Nenhuma fonte.
- Preço de ferramenta de antifraude (ClearSale, Konduto ou similar) para o volume dos cenários A–C.

## Qual a margem bruta nos três cenários, e qual GMV paga o custo fixo?

### Takeaway

Nos três GMV pedidos, um spread de 30 a 100 pb acima do preço competitivo rende de R$ 1,2 mil a R$ 225 mil por mês antes de fraude, float e custo fixo. Isso só é margem se o atacado for igual ao preço competitivo. O cenário A (R$ 400 mil de GMV) não paga um custo fixo de operação em nenhum spread até 100 pb. O custo fixo em si não tem fonte.

### Cited Findings

Os insumos com fonte usados na conta são o preço Asaas padrão (seção do cartão) e a ausência de atacado publicado (seção do white-label). Todo o resto desta seção é premissa explícita.

Premissas, não medidas:

- GMV mensal pedido: (A) 50 lojas × R$ 8.000 = R$ 400.000; (B) 300 × R$ 12.000 = R$ 3.600.000; (C) 1.500 × R$ 15.000 = R$ 22.500.000.
- Mix pedido: 40% Pix, 45% crédito, 15% débito. Dentro do crédito, metade à vista e metade em 2–6 parcelas. Ticket médio R$ 120, só para transformar a tarifa fixa do Asaas em percentual.
- Preço competitivo C = 2,499% do GMV, arredondado a 2,50% na leitura, com a conta da seção do cartão. C não inclui antecipação.
- O spread s é o que a quitanda cobra a mais que C: 0, 30, 60 e 100 pb do GMV.
- Caso-base da margem: atacado all-in W = C. Nesse caso a quitanda não tem desconto de atacado; a única margem variável é s, antes de fraude, float e custo fixo. Se na prática W for menor que C, a margem é maior. Como W não foi publicado, o caso-base não assume desconto.
- Fraude e chargeback no caso-base: zero. A sensibilidade põe os pb em cima.

### Inferences

Receita do spread, s × GMV, que é a margem bruta variável no caso-base W = C e fraude zero:

| Cenário | GMV/mês | 0 pb | 30 pb | 60 pb | 100 pb |
| --- | ---: | ---: | ---: | ---: | ---: |
| A | R$ 400.000 | R$ 0 | R$ 1.200 | R$ 2.400 | R$ 4.000 |
| B | R$ 3.600.000 | R$ 0 | R$ 10.800 | R$ 21.600 | R$ 36.000 |
| C | R$ 22.500.000 | R$ 0 | R$ 67.500 | R$ 135.000 | R$ 225.000 |

Conta: 400.000 × 0,0030 = 1.200; × 0,0060 = 2.400; × 0,010 = 4.000. 3.600.000 × 0,0030 = 10.800; × 0,0060 = 21.600; × 0,010 = 36.000. 22.500.000 × 0,0030 = 67.500; × 0,0060 = 135.000; × 0,010 = 225.000.

GMV de equilíbrio para um custo fixo mensal F, ainda com fraude zero e W = C: GMV* = F / (s em decimal).

| Custo fixo ilustrativo F | 30 pb | 60 pb | 100 pb |
| --- | ---: | ---: | ---: |
| R$ 15.000 | R$ 5,0 milhões | R$ 2,5 milhões | R$ 1,5 milhão |
| R$ 40.000 | R$ 13,3 milhões | R$ 6,7 milhões | R$ 4,0 milhões |
| R$ 80.000 | R$ 26,7 milhões | R$ 13,3 milhões | R$ 8,0 milhões |

Conta do miolo: 40.000 / 0,0030 = 13.333.333; 40.000 / 0,0060 = 6.666.667; 40.000 / 0,010 = 4.000.000. Os R$ 15 mil, R$ 40 mil e R$ 80 mil não são orçamento levantado. Servem para ver a escala. Um F de R$ 40 mil (ordem de uma operação enxuta de suporte, conciliação e uma ferramenta, não de uma instituição de pagamento completa) só cabe no cenário C se o spread líquido for cerca de 18 pb ou mais (40.000 / 22.500.000 = 0,178%). No cenário B, os mesmos R$ 40 mil exigem 111 pb líquidos (40.000 / 3.600.000). No cenário A, 1.000 pb (40.000 / 400.000), o que é preço de outro negócio, não spread de checkout.

O que esse F teria de cobrir, sem preço encontrado: pessoa de suporte ao lojista, conciliação e repasse, ferramenta de fraude, rotina de PLD/compliance e o tempo de finanças. Capital regulatório e autorização de instituição de pagamento, se a quitanda não ficar só como marketplace em cima de um IP já autorizado, não entram nessa ilustração e não foram precificados.

### Gaps

- Custo fixo mensal real (compliance, suporte, fraude, finanças) para o volume A, B ou C. Sem proposta comercial e sem benchmark publicado de subadquirente pequeno.
- Desconto de atacado W < C. Se existir, a margem do caso-base está subestimada na mesma quantidade de pb. A fonte não deu o número, então a conta não o coloca.

## Quanto vale o float de D+1, D+14 e D+30, e quanto custa carregá-lo?

### Takeaway

À Selic meta de 13,75% ao ano, observada de 1/11/2026 a 2/12/2026, antecipar o lojista de D+30 para D+1 custa cerca de 109 pb do valor antecipado por ciclo. Isso é maior que um spread de 60 pb e da ordem de um spread de 100 pb. Float não é lucro enquanto o dinheiro antecipado for financiado a essa taxa.

### Cited Findings

- Série 432 do SGS (meta Selic): 13,75% em todas as observações diárias de 1/11/2026 a 2/12/2026. — [BCB, SGS 432](https://api.bcb.gov.br/dados/serie/bcdata.sgs.432/dados?formato=json&dataInicial=01/11/2026&dataFinal=02/12/2026)
- Stone 3T26 cita CDI médio de 13,96% no trimestre, contra 14,90% no 3T25, como taxa que remunera caixa e que barateia a despesa financeira. É referência de custo de funding de um adquirente grande no trimestre anterior, não a taxa marginal de uma plataforma nova. — [StoneCo, earnings release 3T26](https://www.sec.gov/Archives/edgar/data/1745431/000207097926000294/stonecoearningsrelease3q26.htm)
- Asaas: à vista sem antecipação em D+32; com antecipação, até 2 dias úteis, a 1,25% ao mês no à vista e 1,70% ao mês no parcelado (FAQ). InfinitePay: no plano não antecipado, débito em 1 dia útil e crédito a partir de 30 dias. — [Asaas, Preços e taxas](https://www.asaas.com/precos-e-taxas); [InfinitePay, Taxas](https://www.infinitepay.io/taxas)
- PagBank 3T26: estoque de antecipação a lojistas R$ 44,7 bilhões (líquido de securitização). Custo financeiro do trimestre R$ 1.294 milhões, dos quais juros de depósitos R$ 972 milhões e securitização de recebíveis R$ 136 milhões. O release não isola o custo de funding só da antecipação de cartão. — [PagBank, 6-K de 16/11/2026](https://www.sec.gov/Archives/edgar/data/1712807/000155485526002394/MainDocument.htm)

### Inferences

Taxa diária civil usada: 13,75% / 365 = 0,03767% ao dia. Custo de carregar um real por d dias = d × 0,03767%. Não é juro composto; para um mês a diferença é pequena e o simples deixa a conta auditável.

| Quem segura o dinheiro | Dias a mais que D+1 | Custo a 13,75% a.a. |
| --- | ---: | ---: |
| D+1 contra D+1 | 0 | 0 |
| D+14 contra D+1 | 13 | 13 × 0,03767% = 49,0 pb |
| D+30 contra D+1 | 29 | 29 × 0,03767% = 109,3 pb |
| D+30 contra D+14 | 16 | 16 × 0,03767% = 60,3 pb |

D+32 do Asaas contra D+2 são cerca de 30 dias: 30 × 0,03767% = 113 pb, perto do 1,25% ao mês que o Asaas cobra para antecipar à vista. A diferença 125 − 113 = 12 pb ao mês é o que sobra da antecipação à vista antes de risco de crédito, imposto e o spread do próprio funding acima da Selic. Não é um segundo negócio folgado. No parcelado, 1,70% ao mês contra 13,75%/12 = 1,15% ao mês deixa cerca de 55 pb ao mês de duração, de novo antes de risco e de atacado.

Se a quitanda promete D+1 ao lojista e o recebível de crédito só chega em D+30, o custo incide sobre a parte crédito, não sobre o Pix (que liquida na hora) nem, na prática da InfinitePay, sobre o débito que já cai em D+1. Com 45% do GMV em crédito:

- Custo do float no GMV total ≈ 0,45 × 109,3 pb = 49 pb do GMV por ciclo.

No cenário C isso é 0,0049 × 22.500.000 = R$ 110.250 por mês, contra R$ 135.000 de um spread de 60 pb sobre o GMV inteiro e R$ 225.000 de um spread de 100 pb. Um spread de 60 pb no GMV inteiro paga o float do crédito e sobra cerca de 11 pb (60 − 49) antes de fraude e custo fixo. Um spread de 30 pb não paga o float: 30 − 49 = −19 pb.

Se os 15% de débito também forem carregados por 13 dias (D+14 em vez de D+1), somam-se 0,15 × 49 pb = 7 pb do GMV. Pix a D+0 não gera esse float; gera o oposto se a plataforma segurar o Pix para pagar o lojista em D+14. Segurar Pix 14 dias rende, à mesma Selic, 14 × 0,03767% = 52,7 pb sobre o volume de Pix, ou 0,40 × 52,7 = 21 pb do GMV. Isso é receita financeira só se o saldo puder ser aplicado a 100% do CDI e se o regulamento e o contrato permitirem. Não está demonstrado que uma plataforma pequena consiga isso sem custo de compulsório, sem imposto e sem o lojista exigir D+0 no Pix. A conta não trata esses 21 pb como lucro.

### Gaps

- Prazo real em que o emissor/bandeira paga o adquirente no crédito à vista e em cada parcela do parcelado loja em 2026. D+30 e D+32 vieram do texto comercial do Asaas e da InfinitePay, não de um calendário de bandeira.
- Custo marginal de funding de uma plataforma nova (CDI mais spread de crédito, FIDC ou conta de pagamento). A Selic meta é o piso de política, não a taxa que um IP pequeno paga. O CDI de 13,96% é o do 3T26 da Stone.
- Se o Pix recebido por subadquirente pode ficar aplicado, por quantos dias, e com que haircut regulatório.

## Um poucos pb de fraude, ou um atacado 50 pb pior, apagam a margem?

### Takeaway

Sim. Com W = C, 10 pb de fraude deixam 20 pb de um spread de 30. Um atacado 50 pb pior que C deixa negativo o spread de 30 pb e reduz o de 60 pb a 10 pb, antes do float. Somar float de crédito (cerca de 49 pb do GMV, se a plataforma paga o lojista em D+1 e recebe em D+30) apaga 30 pb e 60 pb juntos.

### Cited Findings

Não há taxa de fraude do vertical (gap da seção de chargeback). O único pb de perda com fonte é o chargeback contábil do PagBank, 2,7 pb do TPV no 3T26, no livro errado para esta comparação. — [PagBank, 6-K de 16/11/2026](https://www.sec.gov/Archives/edgar/data/1712807/000155485526002394/MainDocument.htm)

O “50 pb pior” é o choque pedido na pergunta, não um desvio medido de contrato.

### Inferences

Margem variável em pb do GMV, caso sem float (o lojista recebe no mesmo prazo em que o dinheiro chega) e custo fixo à parte:

| Choque | spread 0 | spread 30 | spread 60 | spread 100 |
| --- | ---: | ---: | ---: | ---: |
| Nenhum (W = C, fraude 0) | 0 | 30 | 60 | 100 |
| Fraude ou chargeback de 5 pb | −5 | 25 | 55 | 95 |
| Fraude ou chargeback de 10 pb | −10 | 20 | 50 | 90 |
| Fraude ou chargeback de 20 pb | −20 | 10 | 40 | 80 |
| Atacado 50 pb pior (W = C + 50) | −50 | −20 | 10 | 50 |
| Atacado 50 pb pior e fraude 10 pb | −60 | −30 | 0 | 40 |
| Float do crédito D+30→D+1 (49 pb do GMV) | −49 | −19 | 11 | 51 |
| Float 49 pb e fraude 10 pb | −59 | −29 | 1 | 41 |
| Float 49 pb, atacado +50 pb e fraude 10 pb | −109 | −79 | −49 | −9 |

Leitura para o cenário C, em reais por mês (22.500.000 × pb):

- Spread de 60 pb limpo: R$ 135.000.
- Os mesmos 60 pb com float de crédito e 10 pb de fraude: cerca de 1 pb, R$ 2.250. O custo fixo, qualquer um da ilustração, não cabe.
- Spread de 100 pb com float e 10 pb de fraude: cerca de 41 pb, R$ 92.250. Cabe um F de R$ 40 mil e sobra R$ 52 mil, que é 23 pb. Um atacado 50 pb pior, em cima disso, leva a −9 pb, ou −R$ 20.250 por mês, antes do custo fixo.

No cenário B o spread de 100 pb limpo é R$ 36.000. Com float de 49 pb sobram 51 pb, R$ 18.360, que não pagam o F ilustrativo de R$ 40 mil. No cenário A, 100 pb limpos são R$ 4.000; qualquer um dos choques da tabela deixa a operação variável negativa ou irrelevante diante de um salário.

O chargeback realizado do PagBank (2,7 pb) sozinho não apaga um spread de 30 pb. O que apaga é a combinação que a pergunta descreve: o vertical online pode ser vários múltiplos desses 2,7 pb, o atacado pode não ter desconto, e o D+1 de encomenda parcelada é um produto de crédito, não um spread de MDR.

### Gaps

- O pb de fraude que deveria entrar no lugar do choque de 5, 10 e 20. Enquanto não houver a taxa do vertical, a tabela é um teste de estresse, não um forecast.
- O pb real de W − C. Pode ser desconto (margem maior) ou ágio (margem menor). Sem o contrato, os dois lados ficam abertos, e o lado “50 pb pior” já zera a tese de um spread pequeno.
