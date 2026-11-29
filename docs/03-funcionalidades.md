# 03 — Funcionalidades da loja (página por página)

Cada seção traz o que a página faz e os **critérios de aceite (CA)** que o Claude Code deve conferir
ao terminar. Páginas em `resources/js/Pages`, renderizadas com Inertia (SSR nas páginas públicas).

---

## 3.1 Cabeçalho, rodapé e WhatsApp (global)
**Cabeçalho**
- Barra superior fina com mensagens rotativas configuráveis ("Frete grátis acima de R$ X",
  "5% OFF no Pix", "Até 10x sem juros").
- Logo, campo de busca, ícones de conta, favoritos e carrinho (com contador).
- Menu: Masculino · Feminino · Infantil · Corrida · Casual · Treino · Marcas · Ofertas.
  Desktop: mega-menu com subcategorias e marcas. Celular: menu lateral (drawer).
- Cabeçalho fixo ao rolar, compacto no celular.

**Rodapé**
- Links institucionais, atendimento (e-mail, WhatsApp, horário), redes sociais.
- Selos das formas de pagamento e de site seguro.
- Razão social, CNPJ e endereço (Decreto 7.962/2013).

**Botão de WhatsApp**
- Botão flutuante no canto inferior direito em todas as páginas da loja (oculto no checkout e no painel).
- Abre `https://wa.me/<numero>?text=<mensagem>` com mensagem pré-preenchida conforme a página:
  - Produto: "Olá! Tenho uma dúvida sobre o tênis {nome} ({cor}) — {url}"
  - Pedido em Minha conta: "Olá! Preciso de ajuda com o pedido nº {número}"
  - Demais: "Olá! Vim pelo site e gostaria de ajuda."
- Número, mensagens padrão, horário de atendimento e liga/desliga editáveis no painel.
- Fora do horário, mostra um balão "Respondemos a partir das 9h".
- Não pode cobrir a barra fixa de "Comprar" no celular (sobe acima dela).
- Clique registra evento `contact_whatsapp` no analytics (se houver consentimento).

**CA:** menu navegável por teclado; drawer fecha com Esc; contador do carrinho atualiza sem recarregar.

---

## 3.2 Home
- Carrossel de banners (imagens desktop e mobile, agendamento por data).
- Atalhos por gênero e categoria.
- Vitrines horizontais: Lançamentos, Mais vendidos, Ofertas, Corrida, por marca.
- Faixa de benefícios (frete, parcelamento, troca, Pix).
- Cadastro na newsletter com opt-in explícito (LGPD).

**CA:** LCP < 2,5 s mobile; primeiro banner com carregamento prioritário; demais imagens lazy.

---

## 3.3 Listagem (gênero, categoria, marca, ofertas, busca)
- Breadcrumb, título, quantidade de resultados.
- **Filtros:** tamanho (grade de botões), marca, gênero, categoria, cor, faixa de preço, desconto
  (10%+, 20%+, 30%+), "somente disponíveis". Desktop: coluna lateral. Celular: painel em tela cheia com "Aplicar".
- Contagem por opção e chips de filtros ativos removíveis.
- **Ordenação:** Relevância, Mais vendidos, Lançamentos, Menor preço, Maior preço, Maior desconto, Melhor avaliados.
- Filtros e ordem na URL (`?tamanho=40&marca=x&ordem=menor-preco`) — compartilhável; canonical correto.
- Paginação com "Carregar mais" e `?pagina=N`.
- **Card de produto:** foto (troca para a 2ª no hover), selo de desconto/lançamento, marca, nome, estrelas
  e nº de avaliações, preço de/por, "10x de R$ X sem juros", "R$ Y no Pix", cores disponíveis, botão favorito.
- Estado vazio com sugestões.

**CA:** voltar do produto mantém filtros e posição de rolagem; contagens batem com os resultados.

---

## 3.4 Busca
- Sugestões após 2 caracteres (debounce 250 ms): termos, categorias, marcas e até 4 produtos com foto e preço.
- Ignora acentos e trata sinônimos simples ("tenis corrida" encontra "Tênis de Corrida").
- Buscas recentes (localStorage) e termos populares.
- Resultados usam a listagem da 3.3. Termos sem resultado vão para `search_logs` (relatório no painel).

---

## 3.5 Página de produto
- Galeria com miniaturas, zoom no hover (desktop), swipe (celular), vídeo opcional.
- Marca, nome, referência, estrelas (âncora para avaliações).
- **Preço:** "de" riscado, "por", % de desconto, **"R$ X no Pix (5% OFF)"**, **"ou 10x de R$ Y sem juros"**,
  link "ver parcelas" (tabela 1x–10x).
- **Cor:** miniaturas; trocar a cor muda fotos, preço e tamanhos disponíveis sem recarregar e atualiza a URL (`?cor=preto`).
- **Tamanho:** grade de numeração BR; indisponíveis riscados; clicar em indisponível abre "Avise-me quando chegar".
  "Últimas unidades" quando disponível ≤ 3.
- Indicação de caimento agregada das avaliações ("A maioria diz: tamanho ideal").
- Quantidade (máx. por item configurável, padrão 5), botões **Comprar** (vai ao carrinho) e
  **Adicionar ao carrinho** (abre o mini-carrinho).
- Não permite adicionar sem tamanho: mensagem "Escolha um tamanho" e destaque na grade.
- **Calcular frete:** CEP → PAC e SEDEX com preço e prazo; link "Não sei meu CEP" (site dos Correios).
- Descrição, especificações (tabela), produtos relacionados e "Mais da marca".
- **Avaliações:** média, distribuição por estrelas, filtros por nota e "com fotos", galeria de fotos de clientes,
  ordenação, botão "útil", resposta da loja.
- Botão favorito. Barra fixa inferior no celular com preço e "Comprar".
- JSON-LD `Product` + `Offer` + `AggregateRating` e Open Graph.

> Guia de tamanhos / "como medir seu pé": **fora da V1** (decisão do cliente).

**CA:** preço, estoque e parcelas sempre vêm do servidor; trocar cor não recarrega a página.

---

## 3.6 Carrinho
- **Mini-carrinho lateral** ao adicionar: item, subtotal, "Ver carrinho", "Finalizar compra".
- **Página do carrinho:** itens com foto, cor, tamanho, quantidade (+/–), remover, mover para favoritos,
  trocar tamanho no próprio carrinho.
- **Cupom** validado no servidor, com mensagens claras (expirado, valor mínimo, já utilizado, primeira compra).
- **Calcular frete** pelo CEP (lembra o último CEP).
- Resumo: subtotal, desconto, frete, total, total no Pix, parcelamento.
- Barra "Faltam R$ X para frete grátis".
- Carrinho de visitante por cookie (token) e **mesclado** ao do usuário no login.
- Se preço ou estoque mudou, avisar no item e ajustar.

---

## 3.7 Cadastro, login e conta
- **Cadastro:** nome, e-mail, CPF (validação dos dígitos), celular, data de nascimento (opcional), senha (mín. 8,
  indicador de força), aceite de Termos e Privacidade, opt-in de marketing desmarcado.
- **Login:** e-mail e senha ou **Google** (Socialite). "Lembrar de mim". Rate limit e bloqueio temporário após 5 erros.
  Quem entra pelo Google completa CPF e celular no primeiro checkout.
- **Recuperar senha** (link válido por 60 min, uso único) e **verificação de e-mail**.
- Login exigido no início do checkout, com criação de conta ali mesmo sem perder o carrinho.

**Minha conta**
- Painel inicial com último pedido.
- Meus dados (editar, trocar senha, baixar meus dados, excluir conta — LGPD).
- Endereços (CRUD, padrão, CEP automático).
- **Pedidos:** lista e detalhe com itens, pagamento, linha do tempo (Recebido → Pagamento aprovado →
  Em separação → Enviado → Entregue), **rastreio dos Correios com eventos**, 2ª via de boleto, QR Pix pendente,
  nota fiscal (se emitida), "Comprar novamente", "Avaliar", "Solicitar troca/devolução", "Falar no WhatsApp".
- **Favoritos (lista de desejos).**
- **Trocas e devoluções** (acompanhamento e etiqueta reversa para baixar).
- Minhas avaliações. Preferências de comunicação.

---

## 3.8 Endereço por CEP
- Campo com máscara `00000-000`. Ao completar 8 dígitos, chama `GET /cep/{cep}` (servidor consulta ViaCEP;
  se falhar ou passar de 3 s, BrasilAPI). Resultado em cache por 30 dias.
- Preenche rua, bairro, cidade e UF e leva o foco ao campo **número**.
- CEP geral de cidade (sem rua): libera rua e bairro para digitar.
- CEP inexistente: "CEP não encontrado" + link para busca dos Correios.

---

## 3.9 Avaliações com fotos
- Só avalia quem tem pedido **entregue** com o produto (convite por e-mail 7 dias após a entrega).
- Nota 1–5, título, texto (mín. 20 caracteres), caimento (pequeno/ideal/grande), até 5 fotos
  (JPG/PNG/WebP, até 5 MB, redimensionadas, sem dados EXIF/GPS).
- Moderação no painel; média recalculada ao aprovar. Selo "Compra verificada".

---

## 3.10 Lista de desejos e "avise-me"
- Coração no card e na página de produto. Visitante é levado ao login e a ação é concluída depois.
- "Avise-me quando chegar" por cor + tamanho (com ou sem login, pedindo e-mail).
  Quando o estoque volta, e-mail automático (job em fila), uma única vez por pedido de aviso.
- Opcional: e-mail de queda de preço em itens da lista de desejos (com opt-in).

---

## 3.11 Páginas institucionais
Sobre · Como comprar · Formas de pagamento · Frete e entrega · Trocas e devoluções · Privacidade ·
Cookies · Termos de uso · FAQ (JSON-LD `FAQPage`) · Contato (formulário + WhatsApp).
Conteúdo editável no painel (editor de texto).

---

## 3.12 SEO, analytics e Google Shopping
- **Inertia SSR** nas páginas públicas; URLs amigáveis em português; `sitemap.xml` dinâmico; `robots.txt`;
  canonical (inclusive em filtros); títulos e descrições por página; Open Graph.
- JSON-LD: `Organization`, `WebSite` (com caixa de busca), `BreadcrumbList`, `Product`, `FAQPage`.
- Imagens WebP/AVIF em tamanhos responsivos (`srcset`), lazy load.
- Core Web Vitals: LCP < 2,5 s, INP < 200 ms, CLS < 0,1.
- **Google Analytics 4** e **Meta Pixel** carregados **só após consentimento**, com eventos de e-commerce:
  `view_item_list`, `view_item`, `add_to_wishlist`, `add_to_cart`, `begin_checkout`, `add_shipping_info`,
  `add_payment_info`, `purchase`, `contact_whatsapp`. Meta Conversions API (servidor) opcional na Fase 7.
- **Google Shopping:** feed XML em `/feeds/google.xml` (id, título, descrição, link, imagem, preço, preço
  promocional, disponibilidade, marca, GTIN/EAN, gênero, cor, tamanho, `item_group_id` por produto,
  `google_product_category`), atualizado a cada hora. Mesmo feed adaptável ao catálogo do Meta.

---

## 3.13 Acessibilidade
WCAG 2.1 AA: contraste, foco visível, textos alternativos, rótulos em formulários, `aria-live` para carrinho e
erros, navegação completa por teclado.
