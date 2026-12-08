# Ofertas de gateway próprio para plataforma

Consulta em 2 de dezembro de 2026. Brasil primeiro. Preço que não está numa página citada fica como não publicado. Exemplo de ajuda não é tabela. Comunicado de imprensa e artigo da própria empresa estão marcados como tal.

O movimento que a quitanda.app quer é um só: a loja liga um pagamento da plataforma, o comprador não cola credencial de Mercado Pago ou Pagar.me, e a plataforma fica com um spread. Isso não é a mesma coisa que split em cima da conta que o lojista já tem, nem que orquestração, nem que “vire um adquirente”.

## O que cada oferta realmente vende

### Takeaway

Quem publica preço de cartão, Pix e boleto no Brasil, com a plataforma como tipo de conta, é a Stripe. Quem descreve markup em cima do custo do fornecedor, com a marca da plataforma na frente, é a Zoop, sem tabela pública. Dock, Barte e o white label da Celcoin são venda consultiva para quem já opera carteira de estabelecimentos. Pagar.me, Mercado Pago, Cielo, PagBank, iugu e Asaas vendem split: a licença continua com eles, e a margem da plataforma é um pedaço da venda, não um MDR publicado. Adyen publica o modelo (sem setup, com fatura mínima) e não publica o número no Brasil.

### Cited Findings

#### Zoop

- A Zoop se apresenta como infraestrutura white label do ecossistema iFood: a marca do cliente na frente, Pix, cartão, boleto, recorrência, link e split. — [zoop.com.br](https://www.zoop.com.br/)
- O plano tem duas taxas, a taxa Zoop e o markup do parceiro. O marketplace define o markup por bandeira, por crédito ou débito e por presencial ou online, e também recebe sobre Pix e boleto. O markup do mês é pago até o quinto dia útil do mês seguinte, na conta do estabelecimento principal do marketplace. — [Ajuda Zoop, Comissão de um Marketplace](https://ajuda.zoop.com.br/hc/pt-br/articles/4827792483483-Comiss%C3%A3o-de-um-Marketplace)
- O 2,5% de crédito à vista Mastercard na maquininha, mais 1% de markup, é um exemplo dessa página de ajuda, não uma tabela. A taxa real chega numa planilha do comercial. Sem plano associado ao lojista, vale um plano padrão “não acordado”. — [mesma ajuda](https://ajuda.zoop.com.br/hc/pt-br/articles/4827792483483-Comiss%C3%A3o-de-um-Marketplace); [Plano de vendas](https://docs.zoop.co/docs/plano-de-venda)
- Credenciar o seller exige, no mínimo, nome legal, endereço, CPF ou CNPJ, data de nascimento e MCC, conferidos em bases externas. Documentos entram por dashboard ou API. — [FAQ de credenciamento](https://docs.zoop.co/docs/duvidas-frequentes-faq-2)
- A liquidação segue o plano de recebimento da venda. A API mostra prazo previsto em `expected_on`. Há tipo de taxa `d0`. Não há um D+N único publicado. O boleto é da Zoop e registrado no Itaú. A comunicação do boleto com o comprador é do marketplace. — [FAQ](https://docs.zoop.co/docs/duvidas-frequentes-faq-2)
- A documentação cobre crédito online, débito na lógica de markup, Pix online e na maquininha, boleto e split. Carteira digital não aparece nessas páginas. — [índice do plano de vendas](https://docs.zoop.co/docs/plano-de-venda)
- Setup, mensalidade, GMV mínimo, prazo de contrato, quem opera chargeback e se há antifraude incluso: não publicado nas páginas lidas. O número da autorização no Banco Central não foi aberto nesta pesquisa. A Zoop escreve como quem credencia o seller e liquida; a página institucional não cola o ato do BC.

#### Dock

- A Dock vende “Acquiring as a Service”: a empresa cliente vira adquirente white label, e a Dock diz que fica com licenças e obrigações regulatórias. Captura por POS, TEF, Pix, Tap on Phone, link, API e Pix Checkout. Há split e crédito à vista e parcelado. Chargeback, antecipação e conciliação estão na lista de funções. A maquininha e o portal levam a marca do cliente. — [Plataforma de adquirência white label](https://dock.tech/solucao/plataforma-de-adquirencia-white-label/)
- MDR, antecipação, setup, mínimo de volume e prazo de contrato: a página fala em “preços competitivos” e manda falar com o comercial. Número não publicado.
- O texto da mesma página explica adquirente versus subadquirente e cita crédito, débito e pré-pago como o que o adquirente processa. Isso é explicação, não um cardápio com preço.

#### Celcoin

- Artigo da própria Celcoin, com campanha `ai_growth_agent` na URL: diz que a Celcoin tem licença de instituição de pagamento, atua como subadquirente da Rede, é banco liquidante no SLC da Nuclea e oferece BaaS para o seller. Preço não entra no artigo. — [Split em marketplaces](https://celcoin.com.br/articles/implementar-split-pagamento-marketplaces-brasil/)
- O mesmo artigo afirma que a Resolução BCB nº 522/2025 acabou com a dispensa de liquidação centralizada para subcredenciador abaixo de R$ 500 milhões em 12 meses. Isso é afirmação da Celcoin. O texto da resolução não foi lido nesta pesquisa.
- A base de suporte, também da Celcoin, descreve o split nativo em Pix (QR dinâmico) e boleto. Conta digital do vendedor, KYC por API, escrow e antecipação são produtos de BaaS. “Gateway de pagamento” de crédito e débito aparece como linha de produto separada. A Celcoin declara, em 2026, mais de 250 milhões de transações Pix por mês na infraestrutura dela. — [Celcoin para Marketplace](https://suporte.celcoin.com.br/hc/pt-br/articles/50366387500827-Celcoin-para-Marketplace)
- MDR, setup, mínimo, prazo, marca no checkout e quem paga o chargeback: não publicado. O artigo diz que quem responde pelo chargeback tem de estar no contrato.

#### QI Tech

- A QI Tech vende banking, crédito, pagamentos (TED, Pix, boleto, transferência), cartão com a marca do cliente e antifraude, e se apresenta como a primeira SCD aprovada pelo Banco Central. — [qitech.com.br](https://qitech.com.br/); [varejo](https://qitech.com.br/para-seu-negocio/varejo/)
- Não apareceu produto de checkout de marketplace em que a plataforma define MDR de cartão dos lojistas e fica com o spread. Onboarding e KYC existem para a conta e para o crédito, não como credenciamento de subadquirência de loja.

#### Hash

- A página da empresa no LinkedIn descreve a Hash, São Paulo, fundada em 2017, como quem permite a empresas B2B oferecer as próprias soluções financeiras. A página de Facebook chama o produto de plataforma white label de pagamentos e banking B2B. — [LinkedIn hashoficial](https://br.linkedin.com/company/hashoficial); [Facebook hashoficial](https://www.facebook.com/hashoficial/)
- Site de preço, licença, meios, split, KYC, liquidação e volume mínimo: não publicado. Um catálogo secundário (fintex.info) diz 2016 e lista POS, link e cartão; o ano diverge do LinkedIn e o catálogo não foi tratado como fonte de produto.

#### Barte

- White label para subadquirente e PSP: multiadquirente Cielo, Rede e Getnet, link e checkout na URL e no nome do cliente, markup por estabelecimento, antifraude “calibrado para a carteira”, maquininha e portal com a marca do cliente. Preço só por proposta. — [barte.com/white-label-barte](https://www.barte.com/white-label-barte)
- A página diz que a estrutura não faz sentido financeiro para operação com menos de R$ 3 milhões por mês no cartão, e que não serve para quem não tem estrutura comercial para crescer a carteira de estabelecimentos. — [mesma página](https://www.barte.com/white-label-barte)
- Outra página da Barte estampa “D+1” como “liquidação garantida para o merchant” e “R$ 10 bi+” de TPV e “25 mil+” empresas ativas, sem contrato anexo. — [whitelabel.barte.io](https://whitelabel.barte.io/)
- Licença (se a Barte é a IP ou se a licença é da Cielo, da Rede e da Getnet por trás), prazo de contrato, MDR e quem absorve o chargeback: não publicado. O texto de chargeback é comercial (“sob controle”).

#### Adyen for Platforms

- Produto global: a plataforma embarca o usuário, processa e faz payout. A página de plataformas cita licenças da União Europeia, do Reino Unido e dos Estados Unidos e checkout white label em mais de 150 países. — [Adyen platform payments](https://www.adyen.com/platform-payments); [documentação](https://docs.adyen.com/platforms)
- A página de preços diz que não há taxa de setup, mensalidade, integração nem encerramento, e que existe uma fatura mínima conforme o setor ou o modelo, sem publicar o valor. Pix e boleto aparecem como “based on transaction volume”. As tarifas da página são indicativas. — [adyen.com/pricing](https://www.adyen.com/pricing)
- O “Interchange+ + 0,60%” ao lado da marca Mastercard nessa página não está rotulado como Brasil. Não foi usado como MDR brasileiro.
- Contrato, MCC, volume mínimo em reais e disponibilidade de Adyen for Platforms para plataforma brasileira nova: não publicado além da fatura mínima sem número.

#### Stripe, inclusive Connect, no Brasil

- A lista global da Stripe, com data de publicação 14 de julho de 2026 no HTML, inclui Brasil no cadastro (`country=BR`). — [stripe.com/global](https://stripe.com/global)
- Existe página de Connect localizada para o Brasil. — [stripe.com/en-br/connect](https://stripe.com/en-br/connect)
- A documentação de Pix lista o local do negócio como inclusive Brasil, e o tipo de conta como merchant e como plataforma ou marketplace (Connect). Liquidação do Pix: até 2 dias úteis (T+2). Confirmação imediata. — [docs.stripe.com/payments/pix](https://docs.stripe.com/payments/pix)
- Preço publicado para o Brasil na página de meios locais: cartão nacional 3,99% + R$ 0,39 por cobrança bem-sucedida; cartão internacional mais 2%; Pix 1,19%; boleto R$ 3,45. — [stripe.com/br/pricing/local-payment-methods](https://stripe.com/br/pricing/local-payment-methods)
- A página brasileira de preços inclui Radar Lite para fraude de cartão. Tarifa de contestação e outros adicionais aparecem na mesma família de página, sem uma tabela única de chargeback copiada aqui. — [stripe.com/br/pricing](https://stripe.com/br/pricing)
- Rev share específico de Connect, setup, mensalidade, GMV mínimo e prazo de contrato: não publicado nessas páginas. O modelo conhecido da Stripe é a plataforma acrescentar `application_fee` em cima do processamento; o número dessa taxa de plataforma no Brasil não está na página de preço lida.
- Atualização de verificação de negócios brasileiros em 2026 existe como artigo de suporte, o que confirma conta brasileira em produção, sem detalhar Connect. — [suporte Stripe](https://support.stripe.com/questions/2026-updates-to-brazil-verification-requirements)

#### Mercado Pago split

- Split de pagamentos 1:1 está documentado para o Brasil como serviço de PSP para marketplace: divide a transação entre a empresa e cada participante. — [developers, visão geral](https://www.mercadopago.com.br/developers/pt/docs/split-payments/landing)
- MDR, quem aparece para o comprador, KYC, prazo de liquidação, chargeback e volume mínimo desse produto: não publicado na página de visão geral. Não é uma tabela que a plataforma remarca.

#### Pagar.me (grupo Stone)

- O guia de split, atualizado em 6 de abril de 2026, diz que a função está disponível apenas para clientes PSP. A plataforma cria recebedores com conta bancária e informa valor ou percentual. O exemplo do guia é a plataforma ficar com 1% de uma venda de R$ 15.000. Isso é exemplo, não preço. — [docs.pagar.me/docs/pedidos-com-split](https://docs.pagar.me/docs/pedidos-com-split)
- A referência de split exige que ao menos um recebedor seja responsável pelo chargeback, pelas taxas e pelo restante dos recebíveis. — [docs.pagar.me/reference/split-1](https://docs.pagar.me/reference/split-1)
- A documentação tem páginas de crédito, débito, boleto, Pix, Apple Pay, dados mínimos de recebedor de marketplace, razão social e endereço de sublojista e validação de MCC. — [índice em pedidos-com-split](https://docs.pagar.me/docs/pedidos-com-split)
- MDR do PSP, setup e GMV mínimo para ser aceito como cliente PSP: não publicado. O logo da documentação é Stone. Não há, à parte, um white label “Stone” em que a plataforma vira adquirente. O que existe é o [programa de parceiros](https://partner.stone.com.br/), para software que embute a plataforma financeira da Stone no produto do parceiro.

#### Cielo

- O master contrata o split, cadastra sellers, a Cielo faz KYC e valida o domicílio bancário, e o master configura a taxa do seller (no e-commerce, também por venda). O comprador vê um único participante na fatura. Há sistema de chargeback, liquidação na conta de cada um, Pix pela Cielo e boleto pelo Banco do Brasil. A divisão pode ser na autorização ou até 1h do dia seguinte à captura. — [docs.cielo.com.br/split](https://docs.cielo.com.br/split/docs/visao-geral-split)
- Preço, mínimo de volume e prazo: não publicado. O master precisa contratar e, no físico, ter maquininha habilitada. Não é self-serve.

#### PagBank

- Há produto de split para marketplace e para vários vendedores com conta PagBank. A página comercial descreve divisão automática de valores e taxas. A documentação de API fala em vendedor primário, responsável pela transação, e secundários. — [pagbank.com.br split](https://pagbank.com.br/para-seu-negocio/online-integracao/split-de-pagamento); [developer.pagbank.com.br split](https://developer.pagbank.com.br/v1/docs/split-de-pagamento)
- MDR, mínimo e marca no checkout: não publicado além desses descritivos. O desenho é divisão entre contas PagBank, não um gateway com a marca da quitanda e spread sobre o custo.

#### iugu e Asaas

- iugu publica split para marketplace, com subcontas e plano chamado Marketplace na documentação. Asaas publica split entre carteiras Asaas, depois do recebimento. — [iugu.com/split-pagamentos](https://www.iugu.com/split-pagamentos); [dev.iugu.com](https://dev.iugu.com/docs/split-de-pagamentos); [docs.asaas.com](https://docs.asaas.com/docs/split-de-pagamentos)
- Tabela de MDR, mínimo de GMV e quem segura o chargeback: não extraídos das páginas de produto nesta pesquisa. Os dois são split de contas no arranjo deles, não white label de adquirência.

#### Malga

- A Malga se descreve como orquestração e pagamentos embarcados: uma integração para mais de 30 provedores, adquirentes e antifraudes, com split no fluxo. Não é a instituição que licencia o recebimento. — [malga.io](https://malga.io/); [orquestração](https://malga.io/orquestracao-de-pagamentos)

### Inferences

- Para a quitanda, “um toggle e uma margem” cabe em dois desenhos diferentes. No desenho Zoop, a margem é markup sobre o custo do fornecedor e o lojista nem precisa ter gateway. No desenho Pagar.me, Cielo ou Mercado Pago, a margem é o percentual do split, e o MDR de quem licencia continua opaco ou é o da conta da plataforma.
- Stripe é o único dessa lista com preço brasileiro de cartão, Pix e boleto aberto e com marketplace citado na elegibilidade do Pix. O 3,99% + R$ 0,39 de cartão nacional é alto o bastante para a margem da plataforma competir mal com o gateway que o lojista já cola hoje, se esse gateway do lojista for mais barato. A comparação direta com a tabela do Mercado Pago não foi feita: a tabela pública do Mercado Pago não foi extraída.
- Dock e Barte não são um interruptor para um SaaS no começo. São operação de adquirência ou de PSP, com comercial e, no caso da Barte, um piso de volume escrito na página.

### Gaps

- A lista de instituições em funcionamento do Banco Central não foi consultada nome a nome. CNPJ e ato de autorização de Zoop, Dock, Celcoin, Barte, Hash, Adyen do Brasil, Mercado Pago, Stone e iugu ficaram sem confirmação primária do BC nesta pesquisa.
- Não foi lida a Resolução BCB nº 522/2025. A frase sobre o fim da dispensa de R$ 500 milhões é só o artigo da Celcoin.
- Chargeback e antifraude da Zoop, prazo de contrato de todos, e o MDR brasileiro da Adyen não estão nas páginas abertas.
- A homepage da Entrepay está tratada na pergunta dos nomes que saem, não como oferta viva.

## Nomes que não vendem este movimento

### Takeaway

Entrepay não está em condição de contratar plataforma nova. QI Tech, Malga, Getnet Platforms e o programa de parceiros da Stone resolvem outro problema. Hash não tem oferta pública verificável.

### Cited Findings

- A homepage da Entrepay, com data de publicação 6 de julho de 2026 no HTML, reproduz o Ato do Presidente nº 1.381, de 27 de março de 2026, decretando a liquidação extrajudicial da Entrepay Instituição de Pagamento S.A., CNPJ 17.887.874/0001-05, termo legal em 26 de janeiro de 2026, assinado por Gabriel Muricca Galípolo. O PDF no domínio do Banco Central não foi localizado nesta pesquisa. Como oferta para uma plataforma nova, o nome sai. — [entrepay.com.br](https://entrepay.com.br/)
- Getnet tem documentação de “white label” que é API de cancelamento dentro do ecossistema, e a Getnet Platforms se apresenta como tecnologia do Santander para bancos, instituições não bancárias e empresas globais. Não é um gateway de loja com preço para SaaS. — [docs.globalgetnet.com](https://docs.globalgetnet.com/pt/products/white-label); [platforms.getnet.net](https://www.platforms.getnet.net/en)
- Stone, como marca de adquirência para o lojista, não publica white label em que outra plataforma define o MDR. O caminho de software é o programa de parceiros, e o caminho de split online é o Pagar.me, restrito a cliente PSP. — [partner.stone.com.br](https://partner.stone.com.br/); [split Pagar.me](https://docs.pagar.me/docs/pedidos-com-split)
- QI Tech e Malga, como acima, não são o produto “a loja liga o gateway da plataforma”.

### Inferences

- “White label” na Getnet e na Dock não é o mesmo produto. Na Getnet Platforms o cliente típico da página é banco. Na Dock a página convida a empresa a operar adquirência com a licença da Dock.

### Gaps

- Não foi aberto o ato de liquidação da Entrepay no site do BC. A fonte é a página da própria instituição.
- Não foi encontrada uma página comercial da Hash além de LinkedIn e Facebook.

## O que as plataformas brasileiras usam

### Takeaway

Nuvemshop e Loja Integrada já fazem o produto que a quitanda descreve, com tabela pública, e ainda deixam o lojista trazer outro gateway, cobrando comissão quando ele traz. Tray anuncia checkout nativo e continua documentando gateway de terceiro. Bling é conta do ERP, não um gateway vendido a outro SaaS. iFood não deixa o restaurante colar adquirente: cobra comissão e uma taxa de pagamento online. Shopify no Brasil está no modelo “traga o gateway”.

### Cited Findings

#### Nuvemshop e Nuvem Pago

- Nuvem Pago é o meio de pagamento da própria Nuvemshop, só para clientes da plataforma. Com ele, a tarifa por venda da plataforma é zero. A página de planos chama o percentual de MDR e diz que a comissão por venda no Nuvem Pago é 0%. — [ajuda, taxas](https://atendimento.nuvemshop.com.br/pt_BR/minha-conta-nuvem-pago/quais-sao-as-taxas-e-tarifas-do-nuvem-pago); [planos e preços](https://www.nuvemshop.com.br/planos-e-precos)
- Cartão de crédito, mais R$ 0,35 por transação, por plano e por prazo, na central de ajuda:

  | Plano | 30 dias | 14 dias | 2 dias |
  | --- | --- | --- | --- |
  | Começo | 4,69% | 5,19% | 5,69% |
  | Essencial | 4,19% | 4,69% | 5,19% |
  | Impulso | 3,69% | 4,19% | 4,69% |
  | Escala | 3,29% | 3,69% | 3,99% |

  — [ajuda](https://atendimento.nuvemshop.com.br/pt_BR/minha-conta-nuvem-pago/quais-sao-as-taxas-e-tarifas-do-nuvem-pago)
- A página de planos mostra, como “processamento”, o percentual de 30 dias (4,69%, 4,19%, 3,69%, 3,29%) e não repete o R$ 0,35. As duas páginas são da Nuvemshop. O plano Next é “fale com vendas”. — [planos e preços](https://www.nuvemshop.com.br/planos-e-precos)
- Pix: 0,99%, mesma hora, igual em todos os planos. Boleto: R$ 2,39, até 2 dias, igual em todos os planos. Link de pagamento usa a taxa de cartão do plano. Juros de parcelamento são definidos na análise de crédito do cadastro, não numa tabela. — [ajuda](https://atendimento.nuvemshop.com.br/pt_BR/minha-conta-nuvem-pago/quais-sao-as-taxas-e-tarifas-do-nuvem-pago)
- Se a venda passa por outro meio (a ajuda cita Mercado Pago, PagBank, PayPal ou pagamento personalizado), a Nuvemshop cobra tarifa por venda conforme o plano. Na página de preços a comissão sobre o outro meio é: Começo sem percentual publicado na célula (traço), Essencial +2%, Impulso +1%, Escala +0,7%. — [ajuda](https://atendimento.nuvemshop.com.br/pt_BR/minha-conta-nuvem-pago/quais-sao-as-taxas-e-tarifas-do-nuvem-pago); [planos](https://www.nuvemshop.com.br/planos-e-precos)
- A página de solução diz que a camada de antifraude aprova 99% das vendas. É frase de marketing. — [nuvemshop.com.br/solucoes/nuvem-pago](https://www.nuvemshop.com.br/solucoes/nuvem-pago)
- Quem é a instituição de pagamento por trás do Nuvem Pago: não publicado na ajuda nem na página de planos. A Wikipédia descreve o lançamento em 2021 e o uso no Brasil, na Argentina e no México, sem nomear a licenciada. — [pt.wikipedia.org/wiki/Nuvem_Pago](https://pt.wikipedia.org/wiki/Nuvem_Pago)

#### Loja Integrada e Pagali

- A Loja Integrada documenta meios de pagamento configuráveis pelo lojista e, em paralelo, o Pagali. — [ajuda, primeiros passos](https://ajuda.lojaintegrada.com.br/pt-BR/articles/5921017-primeiros-passos-meios-de-pagamento)
- Pagali, na landing, para loja integrada: cartão de crédito a partir de 3,59% + R$ 0,50 no à vista, recebimento em 2, 15 ou 30 dias, e o D+2 só depois de análise. Pix 0,99%, com teto de R$ 1,99, na hora. Boleto R$ 1,99, em até 3 dias. Para VTEX a mesma página oferece só Pix e diz que a taxa é negociada. — [pagali.com.br](https://www.pagali.com.br/)
- A licenciada por trás do Pagali não está nessa landing.

#### Tray

- Tray Pagamentos é apresentado como checkout nativo, transparente, com Pix, bandeiras de crédito e boleto. A página diz que as taxas variam conforme o plano e a operação, e que não há taxa oculta além da tarifa transacional. Número não publicado. — [tray.com.br/tray-pagamentos](https://tray.com.br/tray-pagamentos)
- A base de conhecimento ainda ensina a configurar boleto, Pix e cartão pelo Appmax e cita Pagar.me. Ou seja, o gateway de terceiro continua documentado. — [Formas de pagamento](https://basedeconhecimento.tray.com.br/hc/pt-br/categories/18500594557339-Formas-de-Pagamento)
- A documentação antiga do Yapay / TrayCheckout segue no ar. Não foi verificado se ainda processa venda nova. — [integracao.traycheckout.com.br](http://integracao.traycheckout.com.br/documentacao/)

#### Bling

- Pix e link de pagamento são descritos como exclusivos da Bling Conta Digital. Boleto e maquininha podem ser de banco ou adquirente externo. É conta do ERP para o próprio assinante, não um gateway que o Bling licencia para outra plataforma de lojas. — [bling.com.br meios de pagamento](https://www.bling.com.br/funcionalidades/meios-de-pagamento)

#### iFood

- Blog de parceiros do próprio iFood: Plano Básico 12% de comissão (entrega da loja) e Plano Entrega 23% (entrega de parceiros), mais 3,2% nos pedidos pagos pelo aplicativo, nos dois planos. Mensalidade R$ 110 (Básico) e R$ 150 (Entrega), só se o faturamento passar de R$ 1.800 no mês, primeiro mês grátis para cadastro novo. O mesmo texto diz que os valores variam por categoria, região, volume e contrato, e manda conferir o Portal do Parceiro. Dados internos citados de novembro de 2026: 65 milhões de clientes e mais de 600 mil estabelecimentos. O repasse ilustrativo antes de outras deduções é 84,8% no Básico e 73,8% no Entrega. — [blog-parceiros.ifood.com.br/taxas-ifood](https://blog-parceiros.ifood.com.br/taxas-ifood/)
- O restaurante não cola o próprio gateway. A Zoop se apresenta como infraestrutura do ecossistema iFood, mas a página da Zoop não diz que o checkout do iFood é processado por ela. — [zoop.com.br](https://www.zoop.com.br/)

#### Reserva e outros verticais

- Não foi aberta a central de ajuda de uma plataforma de reserva (mesa, salão, experiência) descrevendo quem liquida o pagamento.

### Inferences

- O padrão das plataformas de loja que já têm escala é híbrido: meio nativo com MDR publicado, comissão zero em cima desse meio, e uma comissão extra quando o lojista traz Mercado Pago, PagBank ou equivalente. A margem da Nuvemshop no Nuvem Pago está dentro do MDR, não numa linha separada. Quanto desse MDR é custo do adquirente e quanto é margem da Nuvemshop não é publicado.
- iFood mostra o outro extremo, de vertical fechado: comissão alta de marketplace mais uma taxa de pagamento, sem “traga seu adquirente”. Não é um produto que o iFood vende para a quitanda reutilizar.
- Copiar a Nuvemshop exige um custo de processamento abaixo da taxa que o lojista aceita pagar. A Nuvemshop publica 3,29% a 5,69% mais R$ 0,35 no cartão, conforme plano e prazo. A Stripe publica 3,99% + R$ 0,39 no cartão nacional, sem espaço visível para a plataforma remarcar e ainda ficar mais barata que o plano Escala da Nuvemshop.

### Gaps

- Instituição licenciada do Nuvem Pago e do Pagali.
- Número da taxa do Tray Pagamentos.
- Tabela vigente do Mercado Pago que o lojista cola hoje, para dizer se o nativo da plataforma é de fato mais barato.
- Modelo de pagamento de uma plataforma de reserva.

## Shopify Payments fora do Brasil

### Takeaway

Em dezembro de 2026 o Shopify Payments continua indisponível para empresa no Brasil. Onde existe, a Shopify ganha no MDR do próprio pagamento e zera a tarifa extra de gateway de terceiro. A Stripe já opera no Brasil, com preço publicado e com Pix elegível para plataforma. A ausência no Shopify não se explica, nas fontes oficiais, por falta de um processador no país. O motivo da Shopify não está escrito.

### Cited Findings

- A lista oficial de países do Shopify Payments tem 41 entradas. Brasil não está. A página diz que, se o país não está na lista, a loja usa um provedor terceiro. — [help.shopify.com supported countries](https://help.shopify.com/en/manual/payments/shopify-payments/supported-countries)
- Onde o Shopify Payments processa o pedido, não há tarifa de transação de terceiro. Essa tarifa existe quando o pagamento passa por provedor externo, e é adicional à taxa desse provedor. A fórmula é o valor do pedido (produtos menos descontos, mais imposto e frete) vezes a alíquota do plano. Se o Shopify Payments não existe no país, a tarifa de terceiro é creditada de volta na proporção do reembolso. — [third-party transaction fees](https://help.shopify.com/en/manual/your-account/manage-billing/billing-charges/types-of-charges/third-party-charges/third-party-transaction-fees)
- `https://www.shopify.com/br/precos` redireciona para `https://www.shopify.com/pricing`. Essa página, com nota de 1º de dezembro de 2026 no rendimento do Shopify Balance, está em dólar e inclui MB WAY e Bizum. Não é uma tabela brasileira. Nela, a coluna Basic mostra cartão online padrão de 2,9% + US$ 0,30 e tarifa de terceiro de 2%. As três colunas seguintes mostram cartão de 2,7%, 2,5% e 2,25% + US$ 0,30, e tarifa de terceiro de 1%, 0,6% e 0,2%. — [shopify.com/pricing](https://www.shopify.com/pricing)
- Não há, nessa página redirecionada, MDR de Shopify Payments em reais.

### Inferences

- O modelo de monetização fora do Brasil é: o pagamento nativo substitui a comissão sobre o gateway alheio, e o MDR do nativo cai conforme o plano. A Nuvemshop faz a versão brasileira disso, com percentuais em reais e comissão de 0% no meio nativo.
- Como a Stripe já cobra cartão e Pix de plataforma brasileira, a frase “não dá para ter Shopify Payments no Brasil porque não existe processador” não se sustenta com as páginas de dezembro de 2026. O que se sustenta é que a Shopify não incluiu o Brasil na lista.

### Gaps

- A alíquota de tarifa de terceiro que uma loja Shopify brasileira paga de fato, em reais, não foi isolada. A tabela de 2% / 1% / 0,6% / 0,2% está na página em dólar para a qual o endereço brasileiro redireciona.
- A Shopify não publica o motivo de o Brasil ficar de fora.

## Escala mínima e o que sobra para um SaaS no começo

### Takeaway

O único piso numérico publicado, entre os fornecedores lidos, é o da Barte: abaixo de R$ 3 milhões por mês no cartão a estrutura não fecha. Adyen admite fatura mínima sem dizer o valor. Pagar.me restringe o split a cliente PSP, sem dizer o volume que torna alguém PSP. Zoop, Dock e Celcoin não publicam mínimo e também não publicam preço: o caminho é comercial. Stripe publica preço sem mínimo de GMV. Mesmo no caso self-serve, a plataforma ainda opera cadastro do lojista, disputa, conciliação e o spread. A licença não passa para a quitanda.

### Cited Findings

- Barte: operação com menos de R$ 3 milhões por mês no cartão está fora do encaixe financeiro que a própria página descreve. Também fica de fora quem não tem time comercial para ativar estabelecimentos. — [white label Barte](https://www.barte.com/white-label-barte)
- Adyen: “We do have a minimum invoice depending on industry or business model.” Valor não publicado. Sem taxa de setup nem mensalidade fixa na mesma página. — [adyen.com/pricing](https://www.adyen.com/pricing)
- Pagar.me: split só para clientes PSP. O que é preciso faturar para ser aceito como PSP não está no guia. — [pedidos com split](https://docs.pagar.me/docs/pedidos-com-split)
- Zoop: a taxa sai de planilha negociada com o comercial. Não há GMV mínimo na ajuda nem no FAQ de credenciamento. O seller, esse sim, tem mínimo cadastral (nome, endereço, documento, nascimento, MCC). — [comissão](https://ajuda.zoop.com.br/hc/pt-br/articles/4827792483483-Comiss%C3%A3o-de-um-Marketplace); [FAQ](https://docs.zoop.co/docs/duvidas-frequentes-faq-2)
- Dock: entrada por contato comercial, sem piso em reais. O produto é operar adquirência, não ligar um meio de pagamento. — [página de adquirência](https://dock.tech/solucao/plataforma-de-adquirencia-white-label/)
- Stripe Brasil: preço de cartão, Pix e boleto aberto, Pix elegível para conta de plataforma, sem GMV mínimo na página de preço. — [preços locais](https://stripe.com/br/pricing/local-payment-methods); [Pix](https://docs.stripe.com/payments/pix)
- Cielo split: o master cadastra o seller e a Cielo faz KYC antes de o seller vender. Sem piso de volume na visão geral. — [visão geral](https://docs.cielo.com.br/split/docs/visao-geral-split)
- iFood publica variação por volume, sem um piso do tipo “não atendemos abaixo de R$ 1 milhão”. A mensalidade só incide acima de R$ 1.800 no mês. Isso é regra de restaurante parceiro, não de fornecedor de gateway. — [taxas iFood](https://blog-parceiros.ifood.com.br/taxas-ifood/)

### Inferences

- Nenhum fornecedor desta pesquisa publicou a frase “não atendemos plataforma abaixo de R$ 1 milhão por mês”. O que está escrito é mais estreito: Barte abaixo de R$ 3 milhões no cartão; Adyen com fatura mínima sem número; Pagar.me só PSP; o resto, silêncio ou comercial.
- Um SaaS cedo, se for aceito, ainda opera: coleta e atualização cadastral de cada loja; a decisão de quem paga MDR, chargeback e arredondamento; reserva para contestação que chega depois do saque do lojista; conciliação; suporte; e o preço que a loja vê. A Zoop cobra o custo dela e devolve o markup. A Stripe cobra 3,99% + R$ 0,39 no cartão nacional e 1,19% no Pix, e a margem teria de ser uma taxa a mais, que o lojista compara com colar o próprio Mercado Pago. A licença de instituição de pagamento não é transferida em nenhum desses contratos publicados.
- O desenho que as plataformas de loja já provaram no Brasil (Nuvem Pago, Pagali) é meio nativo com tabela, mais comissão quando o lojista usa outro gateway. Comprar isso pronto, com margem, de Zoop ou Dock ou Barte, não tem preço de prateleira. O preço de prateleira que existe (Stripe) deixa pouco espaço para remarcar cartão e ainda parecer barato diante do Nuvem Pago Escala (3,29% + R$ 0,35 em 30 dias, ou 3,99% + R$ 0,35 em 2 dias).

### Gaps

- Volume mínimo real praticado por Zoop, Dock, Celcoin, Cielo e Adyen no Brasil. Ausência na página não é prova de que aceitam GMV baixo.
- Tabela pública atual do Mercado Pago e do Pagar.me para o lojista avulso, que é o preço contra o qual o “gateway da quitanda” teria de competir.
