# 09 — Roadmap de desenvolvimento + prompts para o Claude Code

Trabalhe **uma fase por vez**. No início de cada fase, use o **modo de planejamento** (Shift+Tab) para o
Claude Code propor o plano antes de escrever código. Ao final: `./vendor/bin/pint`,
`./vendor/bin/phpstan analyse` e `php artisan test` passando, commit e teste no navegador.
Use `/clear` entre as fases (o `CLAUDE.md` é recarregado sozinho).

---

## Fase 0 — Fundação (1–2 dias)
**Entregas:** Laravel + Breeze (Vue + Inertia + SSR), MySQL e Redis (Laravel Sail/Docker), Tailwind com tokens,
Pest, Larastan, Pint, Horizon, `config/brand.php`, layouts base, CI no GitHub Actions.
```
Leia o CLAUDE.md e todos os arquivos em docs/. Depois execute a Fase 0 do docs/09-roadmap.md: crie o
projeto Laravel (versão estável mais recente, PHP 8.3+) com Breeze no stack Vue + Inertia com SSR,
configure MySQL 8 e Redis com Laravel Sail, Tailwind com os tokens de docs/07-design-system.md, Pest,
Larastan, Pint, Horizon, idioma pt_BR, config/brand.php com os placeholders do CLAUDE.md, os layouts
StoreLayout, CheckoutLayout, AccountLayout e AdminLayout, cabeçalho e rodapé responsivos e um workflow
de CI rodando Pint, Larastan e testes. Crie o .env.example. Consulte a documentação atual de cada
ferramenta antes de instalar. Mostre o plano antes de começar.
```

## Fase 1 — Catálogo (4–6 dias)
**Entregas:** migrations e models completos, seed com ~40 tênis fictícios, Home, listagens com filtros e
ordenação, busca com sugestões, página de produto (sem frete), `Money` com parcelas e Pix, SEO básico.
```
Execute a Fase 1 do docs/09-roadmap.md. Crie todas as migrations, models, enums e factories de
docs/02-arquitetura.md. Faça um seeder com 40 tênis fictícios (marcas inventadas, 2–4 cores cada,
tamanhos 34–44, estoques variados, alguns esgotados, imagens placeholder). Implemente Home,
listagens (gênero, categoria, marca, ofertas), filtros e ordenação na URL, busca com sugestões
(Scout driver database + FULLTEXT) e a página de produto conforme docs/03-funcionalidades.md seções
3.1 a 3.5 (sem cálculo de frete). Crie app/Services/Money.php (formatação, até 10x sem juros, preço no
Pix) com testes Pest. Mobile-first e critérios de aceite de cada seção.
```

## Fase 2 — Conta, login e CEP (2–3 dias)
```
Execute a Fase 2 do docs/09-roadmap.md: ajuste a autenticação do Breeze (cadastro com CPF validado,
celular, aceite de termos, opt-in de marketing), login com Google via Socialite, verificação de
e-mail, recuperação de senha, rate limiting e argon2id; área Minha conta (dados, endereços,
lista de desejos, baixar/excluir dados) e o componente CepInput com a rota /cep/{cep} (CepProvider:
ViaCEP com fallback BrasilAPI e cache), conforme docs/03-funcionalidades.md seções 3.7, 3.8 e 3.10.
Configure Mail (Markdown Mailables em fila) com boas-vindas, verificação e recuperação de senha.
```

## Fase 3 — Carrinho e frete Correios (3–4 dias)
```
Execute a Fase 3 do docs/09-roadmap.md: carrinho conforme docs/03-funcionalidades.md seção 3.6
(visitante por token, mescla no login, mini-carrinho, cupons validados no servidor) e frete Correios
conforme docs/05-frete-e-pedidos.md seção 5.1: contract ShippingProvider com implementações Melhor Envio
e Correios (SHIPPING_PROVIDER), PackageBuilder com testes, frete grátis configurável, cache e tabela de
contingência. Consulte a documentação atual das APIs e use o ambiente sandbox.
```

## Fase 4 — Checkout e pagamentos (5–7 dias) ⚠️ fase crítica
```
Execute a Fase 4 do docs/09-roadmap.md seguindo à risca docs/04-pagamentos.md e as seções 5.2 a 5.4 de
docs/05-frete-e-pedidos.md. Consulte primeiro a documentação atual do Mercado Pago (SDK PHP e Payment
Bricks) via Context7 ou site oficial. Implemente o contract PaymentProvider, o checkout em 4 etapas, a
Action CreateOrder com recálculo total no servidor e reserva atômica de estoque, todos os meios
(Pix, crédito até 10x sem juros, débito, boleto, saldo Mercado Pago, Google Pay/Apple Pay se
disponíveis), desconto Pix, webhook com validação de assinatura e idempotência processado em fila, o
job de expiração no Scheduler e os e-mails do pedido. Escreva testes (Pest + e2e) com credenciais de
teste: Pix aprovado via webhook simulado, cartão aprovado, cartão recusado, boleto, Pix expirado.
Nenhum dado de cartão pode passar pelo servidor.
```

## Fase 5 — Pós-venda (3–4 dias)
```
Execute a Fase 5 do docs/09-roadmap.md: detalhe do pedido em Minha conta com linha do tempo, rastreio
dos Correios (job a cada 6 h), 2ª via de boleto/Pix; avaliações com estrelas, caimento e até 5 fotos
com moderação (seção 3.9); trocas e devoluções pela área do cliente com etiqueta reversa (seção 5.5);
"avise-me quando chegar" e lista de desejos completos; todos os e-mails da seção 5.7, incluindo
carrinho abandonado com opt-in.
```

## Fase 6 — Painel do lojista com perfis (5–7 dias)
```
Execute a Fase 6 do docs/09-roadmap.md implementando o painel /admin de docs/06-painel-admin.md em
Vue + Inertia: perfis e permissões com spatie/laravel-permission conforme a matriz (seeder dos perfis,
middleware nas rotas, Policies, testes de 403), convite de equipe e 2FA obrigatório, dashboard,
produtos com cores e grade de tamanhos, estoque, pedidos (etiqueta, rastreio, cancelamento, estorno),
clientes, cupons, promoções, banners, avaliações, trocas, relatórios CSV, configurações e auditoria.
```

## Fase 7 — WhatsApp, institucional, LGPD, SEO, analytics e Shopping (2–3 dias)
```
Execute a Fase 7 do docs/09-roadmap.md: botão flutuante de WhatsApp (seção 3.1) configurável no painel;
páginas institucionais editáveis (3.11); banner de cookies e direitos do titular
(docs/08-seguranca-lgpd-legal.md); cabeçalhos de segurança e CSP; sitemap, robots, JSON-LD, SSR
conferido; GA4 e Meta Pixel após consentimento com os eventos de e-commerce; feed /feeds/google.xml
para o Google Shopping (seção 3.12). Rode Lighthouse no perfil mobile em Home, Listagem, Produto e
Checkout e corrija até atingir as metas.
```

## Fase 8 — Nota fiscal (opcional) e lançamento (2–4 dias)
```
Execute a Fase 8: implemente o contract InvoiceProvider com NullInvoiceProvider (upload manual) e, se
o cliente confirmar, Bling ou Tiny (docs/05-frete-e-pedidos.md seção 5.6), desligado por padrão.
Depois revise os testes dos fluxos críticos (cadastro, busca, carrinho, frete, cada meio de pagamento,
webhook, cancelamento, troca, permissões do painel), faça uma revisão de segurança seguindo
docs/08-seguranca-lgpd-legal.md e percorra o checklist de docs/10-deploy.md listando o que depende do cliente.
```

---

**Estimativa:** ~7 a 9 semanas para 1 desenvolvedor com Claude Code, dependendo das respostas do
cliente e da aprovação das contas (Mercado Pago, Correios/Melhor Envio, ERP).

## Versões futuras (V2)
Blog · guia de tamanhos · outras categorias · chat ao vivo · cashback/fidelidade · Meilisearch ·
recomendações personalizadas · PWA · outras transportadoras · notificações de pedido pelo WhatsApp (API oficial).
