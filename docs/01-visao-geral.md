# 01 — Visão geral do produto

## Objetivo
Loja virtual própria da marca {{NOME_DA_MARCA}} para venda de **tênis** no Brasil, com experiência de
compra no nível dos grandes e-commerces esportivos: rápida, confiável no celular, com todos os meios
de pagamento e frete pelos Correios.

## Público
- Consumidor final, 16–45 anos, compra principalmente pelo celular → projetar **mobile-first**.
- Perfis: corredor, casual/lifestyle, pais comprando infantil, caçador de ofertas.

## Métricas de sucesso
- Conversão ≥ 1,5% no lançamento.
- LCP < 2,5 s no celular (4G) em Home, Listagem e Produto.
- Abandono de checkout < 70%.
- Zero divergência entre status de pagamento no gateway e no sistema.

## Decisões confirmadas com o cliente
**Lado do comprador**
- **Pagamento:** todos os meios — Pix, cartão de crédito, débito virtual, boleto, saldo Mercado Pago,
  Google Pay e Apple Pay (se habilitados na conta).
- **Parcelamento:** até **10x sem juros** (configurável no painel).
- **Desconto no Pix:** sim (percentual configurável; sugestão 5%).
- **Frete:** **Correios** (PAC e SEDEX), calculado no site pelo CEP.
- **Endereço:** preenchido automaticamente pelo CEP.
- **Login/cadastro:** e-mail e senha + login com Google; obrigatório para finalizar a compra.
- **Área do cliente:** pedidos, rastreio, endereços, favoritos, trocas.
- **Variações:** cor × tamanho, cada combinação com estoque próprio.
- **Avaliações:** estrelas, texto e fotos dos compradores.
- **Lista de desejos (favoritos)** e **aviso por e-mail quando um tênis esgotado voltar ao estoque**.
- **Trocas e devoluções** solicitadas pela área do cliente, com **etiqueta reversa dos Correios**.
- **E-mails automáticos:** confirmação do pedido, pagamento, envio com rastreio, entrega, carrinho
  abandonado, entre outros (lista em `05-frete-e-pedidos.md`).
- **Botão de WhatsApp** flutuante no site para atendimento.
- **SEO** completo + **Google Analytics 4**, **Meta Pixel** e **Google Shopping** (Merchant Center).
- **Sem blog e sem guia de tamanhos** na V1.

**Lado do lojista (painel)**
- Cadastro de tênis, cores, tamanhos e estoque.
- Gestão de pedidos (etiqueta, rastreio, cancelamento, estorno), cupons, promoções e banners.
- Relatórios de vendas.
- **Vários usuários com perfis e permissões diferentes** (Administrador, Gerente, Estoque, Atendimento,
  Marketing — ver `06-painel-admin.md`).
- **Nota fiscal eletrônica:** o cliente provavelmente vai querer emissão automática via ERP (Bling ou Tiny).
  Deixar a integração **preparada e opcional** (liga/desliga no painel).

**Tecnologia**
- **PHP + Laravel** no backend, **Vue 3** no frontend (via Inertia.js), **MySQL**.

## Escopo — Versão 1
Loja (Home, listagens, busca, produto, carrinho, checkout), conta do cliente, pagamentos, frete,
pedidos, estoque, trocas, avaliações, favoritos, avise-me, e-mails, painel com perfis, páginas
institucionais, LGPD, SEO e analytics.

## Fora de escopo (versões futuras)
- Blog e guia de tamanhos / "como medir seu pé".
- Outras categorias além de tênis (o banco já permite; a interface não).
- Chat ao vivo (V1 usa só o botão de WhatsApp).
- Marketplace, cashback/fidelidade, app nativo, recomendações por IA.

## Premissas
- A empresa possui CNPJ e vai abrir conta PJ no Mercado Pago.
- Estoque próprio em um único endereço de expedição.
- Preços exibidos já incluem impostos.

## Pendências com o cliente (preencher antes da Fase 1)
- [ ] Nome da marca, logotipo e domínio
- [ ] Cores e fontes (ou aprovar a paleta provisória do design system)
- [ ] CNPJ, razão social, endereço, e-mail e **número de WhatsApp** do atendimento
- [ ] Marcas de tênis vendidas (próprias ou revenda) e fotos autorizadas
- [ ] Conta PJ no Mercado Pago (ou outro gateway preferido)
- [ ] A empresa tem **contrato com os Correios**? (define API oficial ou Melhor Envio)
- [ ] Endereço de origem dos envios
- [ ] Frete grátis acima de qual valor? Percentual exato do desconto no Pix?
- [ ] Prazo de troca (sugestão 30 dias) e quem paga a primeira troca
- [ ] Usa ou vai usar **Bling** ou **Tiny** para nota fiscal?
- [ ] Quem serão os usuários do painel e com qual perfil
