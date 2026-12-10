<div align="center">

<img src="docs/readme/banner.svg" alt="Loja de Tênis: e-commerce de tênis em Laravel 13 e Vue 3" width="100%" />

<br />

[![CI](https://github.com/CapMatias/Site-de-venda-de-tenis/actions/workflows/ci.yml/badge.svg)](https://github.com/CapMatias/Site-de-venda-de-tenis/actions/workflows/ci.yml)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3.5-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia-2%20%2B%20SSR-9553E9?logo=inertia&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind-3-06B6D4?logo=tailwindcss&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-Horizon-DC382D?logo=redis&logoColor=white)
![Testes](https://img.shields.io/badge/testes-188%20passando-15803d?logo=pest&logoColor=white)
![Larastan](https://img.shields.io/badge/Larastan-sem%20erros-0f766e)

**E-commerce completo de tênis para o Brasil:** vitrine rápida com SSR, frete por CEP, Pix, cartão e boleto
pelo Mercado Pago, pós-venda com trocas e um painel do lojista com perfis de acesso e 2FA.

[Telas](#-telas) ·
[Recursos](#-recursos) ·
[Arquitetura](#️-arquitetura) ·
[Rodar localmente](#-rodar-localmente) ·
[Configuração](#️-configuração-dos-serviços) ·
[Lançamento](#-checklist-de-lançamento) ·
[Documentação](#-documentação)

</div>

---

## 🎬 Tour rápido

<div align="center">
  <img src="docs/readme/tour.gif" alt="Tour pela loja: home, catálogo, produto, carrinho lateral e carrinho com frete" width="90%" />
  <br />
  <sub>Home → catálogo com filtros → produto → carrinho lateral → carrinho com frete grátis por CEP</sub>
</div>

## 📸 Telas

<table>
  <tr>
    <td width="50%"><img src="docs/readme/01-home.png" alt="Home com banner e barra de avisos" /><p align="center"><b>Home</b>: banners, categorias e vitrines</p></td>
    <td width="50%"><img src="docs/readme/03-catalogo.png" alt="Catálogo de corrida com filtros" /><p align="center"><b>Catálogo</b>: filtros por tamanho, gênero, marca e preço</p></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/readme/04-produto.png" alt="Página de produto com cores e tamanhos" /><p align="center"><b>Produto</b>: cores, grade BR, preço no Pix e parcelas</p></td>
    <td width="50%"><img src="docs/readme/06-carrinho.png" alt="Carrinho com cálculo de frete" /><p align="center"><b>Carrinho</b>: cupom, frete por CEP e barra de frete grátis</p></td>
  </tr>
</table>

<div align="center">
  <img src="docs/readme/mobile.png" alt="Home e produto no celular" width="560" />
  <br />
  <sub><b>Mobile first:</b> busca sempre visível, botão de compra fixo e WhatsApp com horário de atendimento</sub>
</div>

> As imagens usam o catálogo de exemplo (`php artisan migrate:fresh --seed`): 40 tênis com fotos
> ilustrativas geradas pela própria loja. Nome, cores e logo trocam pelo `.env` e pelo CSS (veja
> [Onde trocar a marca](#-onde-trocar-a-marca)).

## ✨ Recursos

<table>
  <tr>
    <td valign="top" width="33%">

### 🛍️ Vitrine
- SSR com Inertia: rápido e indexável
- Busca com sugestões e filtros
- Grade de tamanhos BR e "avise-me"
- Avaliações com fotos (moderadas)
- Favoritos e carrinho que sobrevive ao login
- Botão de WhatsApp com horário

</td>
    <td valign="top" width="33%">

### 💳 Checkout
- **Pix** com desconto, **cartão** em até 10x e **boleto**
- Cartão de débito e conta Mercado Pago
- Frete Melhor Envio ou Correios, com tabela de contingência
- Cupons e frete grátis por valor
- Pedido só vira "pago" por webhook assinado **e** consulta à API
- A loja nunca vê dados de cartão

</td>
    <td valign="top" width="33%">

### 📦 Pós-venda
- Linha do tempo e rastreio do pedido
- Trocas e devoluções com etiqueta reversa
- Arrependimento em 7 dias (CDC art. 49)
- Nota fiscal anexada (XML/PDF)
- E-mails: Pix pendente, carrinho abandonado, convite para avaliar

</td>
  </tr>
  <tr>
    <td valign="top">

### 🧑‍💼 Painel `/admin`
- Perfis: Gerente, Estoque, Atendimento, Marketing
- 2FA obrigatório para a equipe
- Produtos, estoque, pedidos, clientes
- Estorno total ou parcial
- Relatórios em CSV e auditoria completa

</td>
    <td valign="top">

### 🔒 Segurança e LGPD
- CSP com nonce, HSTS e cabeçalhos seguros
- argon2id, CSRF, limite de tentativas
- Cloudflare Turnstile nos formulários públicos
- Banner de cookies com categorias
- Exportar e excluir conta pelo cliente

</td>
    <td valign="top">

### 📈 SEO e marketing
- `sitemap.xml`, `robots.txt` e dados estruturados
- Feed do Google Shopping
- GA4 e Meta Pixel só após consentimento
- Promoções agendadas
- Páginas institucionais editáveis

</td>
  </tr>
</table>

## 🏗️ Arquitetura

```mermaid
flowchart LR
    subgraph Cliente
        B[Navegador]
    end
    subgraph App["Laravel 13"]
        SSR["Inertia SSR<br/>(Node)"]
        C["Controllers finos<br/>+ Form Requests"]
        A["Actions / Services"]
        K["Contracts"]
        Q["Filas<br/>(Horizon)"]
        S["Agendador"]
    end
    subgraph Dados
        DB[(MySQL 8)]
        R[(Redis)]
    end
    subgraph Externos["APIs externas (atrás de contracts)"]
        MP[Mercado Pago]
        ME[Melhor Envio / Correios]
        CEP[ViaCEP / BrasilAPI]
        NF["Nota fiscal<br/>manual · Bling · Tiny"]
        CF[Cloudflare Turnstile]
    end

    B <--> SSR
    B <--> C
    C --> A --> K
    A --> DB
    C --> R
    Q --> R
    S --> A
    K --> MP & ME & CEP & NF
    C --> CF
    MP -- webhook assinado --> C
```

**Regras que o código segue em todo lugar**

| Regra | Como |
|---|---|
| O servidor decide o preço | O carrinho e o pedido recalculam tudo no backend; o front só exibe |
| Dinheiro em centavos | Inteiros (`*_cents`) do banco até a tela |
| APIs externas trocáveis | `PaymentProvider`, `ShippingProvider`, `CepProvider`, `InvoiceProvider` em `app/Contracts` |
| Permissões no servidor | Middleware `permission:*` em toda rota do painel; o menu só esconde |
| Cartão nunca passa pela loja | Tokenização no navegador pelo SDK do Mercado Pago |

### Fluxo de pagamento

```mermaid
sequenceDiagram
    autonumber
    actor C as Cliente
    participant L as Loja
    participant MP as Mercado Pago
    participant F as Fila (Horizon)

    C->>L: Finaliza o pedido
    L->>L: Recalcula preços, reserva estoque
    C->>L: Escolhe Pix / cartão / boleto
    L->>MP: Cria pagamento (chave de idempotência)
    MP-->>L: Pendente (QR Code, boleto ou status do cartão)
    L-->>C: Tela de pagamento com status ao vivo
    MP->>L: Webhook assinado (HMAC)
    L->>F: Enfileira (ignora webhook repetido)
    F->>MP: Consulta o pagamento na API
    MP-->>F: approved
    F->>L: Pedido pago, estoque baixado, e-mail enviado
    Note over L: Pix ou boleto sem pagamento expiram<br/>e devolvem o estoque sozinhos
```

## 🧰 Stack

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.3+, Laravel 13, Inertia Laravel 2, Spatie Permission, Socialite (Google), Horizon |
| Frontend | Vue 3.5, Inertia 2 com SSR, Tailwind 3, Headless UI, Lucide, Vite 8 |
| Dados | MySQL 8, Redis (cache, sessão e filas) |
| Pagamentos | Mercado Pago (Checkout Transparente) |
| Frete e CEP | Melhor Envio ou Correios, com tabela de contingência por UF; ViaCEP e BrasilAPI |
| Qualidade | Pest, Larastan, Pint, GitHub Actions, Dependabot |
| Ambiente | Laravel Sail (Docker) |

## 🚀 Rodar localmente

PHP, MySQL e Redis rodam no Laravel Sail (Docker). Node roda no Windows.

**Primeira instalação** (clone sem `vendor/`):

```powershell
copy .env.example .env
docker run --rm -v "${PWD}:/opt" -w /opt laravelsail/php84-composer:latest composer install
docker compose up -d
docker compose exec laravel.test php artisan key:generate
```

**Dia a dia:**

```powershell
docker compose up -d                                         # app (porta 80), MySQL e Redis
docker compose exec laravel.test php artisan migrate --seed  # tabelas + 40 tênis de exemplo
npm install
npm run dev                                                  # Vite com hot reload
```

Abra **http://localhost**.

**Serviços de apoio:**

```powershell
docker compose exec laravel.test php artisan horizon            # filas (painel em /horizon)
docker compose exec laravel.test php artisan schedule:work      # agendador
docker compose exec laravel.test php artisan inertia:start-ssr  # SSR (depois de npm run build)
```

> [!TIP]
> O script `vendor/bin/sail` é bash. No PowerShell, use `docker compose exec laravel.test <comando>`,
> ou rode `./vendor/bin/sail <comando>` no Git Bash ou no WSL.

### Primeiro administrador

1. Cadastre-se na loja com o e-mail do responsável e promova a conta:
   ```powershell
   docker compose exec laravel.test php artisan admin:promote voce@exemplo.com
   ```
2. Abra http://localhost/admin. No primeiro acesso o painel exige configurar o 2FA (Google Authenticator,
   1Password, Authy…) e mostra códigos de recuperação. Cada nova sessão pede o código.
3. Em **Equipe**, convide as pessoas com um perfil. O convite chega por e-mail com o link para criar a senha.

## 🔑 Perfis do painel

| Perfil | O que pode fazer |
|---|---|
| **Administrador** | Tudo, inclusive equipe, configurações e auditoria |
| **Gerente** | Painel, produtos, estoque, pedidos (enviar, cancelar, estornar), clientes, trocas, marketing e relatórios |
| **Estoque** | Produtos (ver), estoque, pedidos (ver e enviar), receber trocas |
| **Atendimento** | Produtos (ver), pedidos (ver e cancelar), clientes, aprovar trocas, moderar avaliações |
| **Marketing** | Painel, produtos (ver), avaliações, cupons, banners e promoções, relatórios |

As permissões são checadas no servidor em toda rota. Novos perfis podem ser criados em **Equipe**.
Toda mudança de preço, estoque, status, estorno, cupom, configuração e equipe vai para **Auditoria**,
assim como a abertura da ficha de um cliente.

## ⚙️ Configuração dos serviços

Tudo funciona sem chaves externas: o checkout vai até a escolha do pagamento, o frete usa a tabela de
contingência e o login com Google só aparece com `GOOGLE_CLIENT_ID`. Ligue cada serviço quando tiver a conta.

<details>
<summary><b>💳 Mercado Pago</b></summary>

1. Em https://www.mercadopago.com.br/developers crie a aplicação e copie as credenciais **de teste** para o
   `.env`: `MP_ACCESS_TOKEN`, `MP_PUBLIC_KEY` e, em *Webhooks*, `MP_WEBHOOK_SECRET`.
2. Cadastre o webhook `https://SEU-DOMINIO/webhooks/mercadopago` com o evento **Pagamentos**. Em ambiente
   local use um túnel (`cloudflared` ou `ngrok`), porque o Mercado Pago não alcança `localhost`.
3. Deixe a fila (`horizon`) e o agendador (`schedule:work`) rodando: o webhook é processado na fila e a
   expiração de Pix e boleto roda a cada 10 min.
4. Para testar, use os cartões e usuários de teste do Mercado Pago.

Sem essas variáveis o checkout mostra uma mensagem amigável na etapa de pagamento.
O pedido só vira "pago" por webhook validado **e** consulta à API do Mercado Pago.
</details>

<details>
<summary><b>🚚 Frete, rastreio e trocas</b></summary>

- Sem `MELHORENVIO_TOKEN` ou `CORREIOS_*`, o frete usa a tabela de contingência por UF de `config/store.php`.
- Etiquetas de envio e em lote: Melhor Envio. Com Correios, o rastreio é digitado no pedido.
- Rastreio a cada 6 h: Melhor Envio pelo id da etiqueta; Correios pelo SRO. Entrega confirmada muda o pedido
  para "Entregue" e manda e-mail.
- Trocas e devoluções em **Minha conta → Pedidos**: arrependimento (`regret_days`, 7), troca
  (`exchange_days`, 30) e defeito (`defect_days`, 90). Dentro do arrependimento a etiqueta reversa sai na hora
  pelo Melhor Envio; fora dele, ou com Correios, a equipe aprova em **Admin → Trocas**.
- Origem das etiquetas reversas: `SHIPPING_ORIGIN_*` no `.env`. Alertas internos (pedido pago, estoque
  baixo, chargeback, falha de webhook) vão para `STORE_ALERTS_EMAIL`.
</details>

<details>
<summary><b>🧾 Nota fiscal</b></summary>

- Contrato `InvoiceProvider` com `NullInvoiceProvider` (emissão manual, padrão).
- Em **Pedidos**, a equipe informa número, chave e link e anexa o XML ou o PDF (DANFE). O arquivo fica no
  disco privado (`storage/app/private/invoices`) e só baixa quem tem `orders.view` ou o dono do pedido.
- Bling ou Tiny entram no mesmo contrato quando o cliente escolher.
</details>

<details>
<summary><b>🛡️ Turnstile, cookies e segurança</b></summary>

- **Turnstile:** cadastro, contato e avise-me pedem o desafio da Cloudflare quando `TURNSTILE_SITE_KEY` e
  `TURNSTILE_SECRET_KEY` estão no `.env`. Sem as chaves, valem honeypot e limite de tentativas. Se a
  Cloudflare cair, o formulário passa e o erro vai para o log.
- **Cookies:** banner com Aceitar, Recusar e Personalizar. O consentimento fica na tabela `consents` e num
  cookie de 180 dias; mudar `store.consent_version` pede o aceite de novo. GA4 e Meta Pixel (IDs em
  **Configurações**) só carregam após o consentimento da categoria certa.
- **Cabeçalhos:** CSP com nonce, HSTS (só em HTTPS), `nosniff`, `X-Frame-Options` e `Permissions-Policy`.
- **Fotos de avaliação** são convertidas para WebP sem EXIF.
- **Dependabot** semanal (Composer e npm) e mensal (GitHub Actions).
</details>

<details>
<summary><b>💬 WhatsApp, páginas e SEO</b></summary>

- **WhatsApp:** botão flutuante ligado ou desligado, número, horário e mensagens em **Configurações**. Fora
  do horário (seg–sex, America/Sao_Paulo) mostra "Respondemos a partir das Xh". Sem número, o botão some.
- **Páginas institucionais** (sobre, trocas, privacidade, termos, FAQ, contato…) editáveis em
  `/admin/paginas` (permissão `settings.manage`). Os textos padrão são modelos: revise com um advogado.
  Tokens como `{empresa}`, `{cnpj}` e `{arrependimento}` são trocados pelos dados do `.env` e das configurações.
- **SEO:** `/sitemap.xml`, `/robots.txt` e o feed do Google Shopping em `/feeds/google.xml` (cache de 1 h).
</details>

<details>
<summary><b>📬 E-mails e rotinas automáticas</b></summary>

| Rotina | Frequência |
|---|---|
| Expirar Pix e boleto sem pagamento e devolver o estoque | a cada 10 min |
| Lembrete de Pix ou boleto pendente | a cada 5 min |
| Avise-me (produto voltou ao estoque) | a cada 10 min |
| Carrinho abandonado (só com opt-in, 1 h e 24 h) | a cada 15 min |
| Promoções agendadas | a cada minuto |
| Rastreio de envios e reversas | a cada 6 h |
| Conciliação com o Mercado Pago | diário, 03:00 |
| Convite para avaliar, 7 dias após a entrega | diário, 10:00 |

Quando uma promoção termina, o preço anterior volta, a menos que alguém o tenha mudado à mão durante a promoção.
</details>

## ✅ Qualidade

Cada fase termina com tudo verde:

```powershell
docker compose exec laravel.test ./vendor/bin/pint
docker compose exec laravel.test ./vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec laravel.test php artisan test
npm run build
```

O CI (`.github/workflows/ci.yml`) roda os mesmos passos e `composer audit` / `npm audit` em cada push e pull request.

**Fluxos críticos cobertos por testes:** cadastro (com bloqueio por tentativas), busca, carrinho, frete,
Pix, cartão, boleto e conta Mercado Pago, assinatura e repetição de webhook, divergência de valor, estorno,
cancelamento (manual, por expiração e pagamento aprovado depois do cancelamento), trocas, nota fiscal,
Turnstile e a matriz de permissões do painel.

## 🗺️ Roadmap

| Fase | Entrega | Status |
|:---:|---|:---:|
| 0 | Fundação: Sail, design system, CI | ✅ |
| 1 | Catálogo com 40 tênis de exemplo | ✅ |
| 2 | Conta, login (e-mail e Google) e CEP | ✅ |
| 3 | Carrinho e frete | ✅ |
| 4 | Checkout e pagamentos (Pix, cartão, boleto, conta MP) | ✅ |
| 5 | Pós-venda: pedidos, rastreio, avaliações, trocas, e-mails | ✅ |
| 6 | Painel admin com perfis, 2FA, relatórios e auditoria | ✅ |
| 7 | WhatsApp, páginas, LGPD, SEO, analytics e Shopping | ✅ |
| 8 | Nota fiscal, revisão de testes e segurança, checklist de lançamento | ✅ |
| V2 | Blog, guia de tamanhos, cashback, PWA, Meilisearch, WhatsApp API… | 💡 |

## 🚦 Checklist de lançamento

<details>
<summary><b>O que depende do cliente</b></summary>

- [ ] Marca, logo, cores, domínio e textos institucionais
- [ ] CNPJ, razão social, endereço, e-mail e WhatsApp (Painel → Configurações)
- [ ] Conta PJ Mercado Pago verificada, 10x sem juros e chave Pix; `MP_ACCESS_TOKEN`, `MP_PUBLIC_KEY` e `MP_WEBHOOK_SECRET` de produção; webhook cadastrado
- [ ] Google Pay e Apple Pay (domínio verificado), se forem usar
- [ ] Melhor Envio com saldo **ou** contrato Correios (credenciais de produção e `SHIPPING_ORIGIN_CEP`)
- [ ] Nota fiscal: manual (pronto) ou Bling/Tiny (credenciais; a integração ainda precisa ser escrita)
- [ ] Termos, Privacidade e Trocas revisados por advogado
- [ ] Equipe e perfis; cada pessoa configura o 2FA no primeiro acesso
- [ ] Contas: Resend (ou outro e-mail, com SPF/DKIM/DMARC), Cloudflare (Turnstile, DNS, WAF), R2 ou S3 para fotos, Sentry ou Flare, Google (login, Search Console, Merchant Center, GA4) e Meta Pixel
- [ ] Hospedagem (Forge/Ploi ou Laravel Cloud) e backups. O backup diário com 30 dias ainda não está no código: use o do painel da hospedagem ou instale `spatie/laravel-backup`
- [ ] Catálogo real: fotos autorizadas, preços, estoque, pesos e dimensões
</details>

<details>
<summary><b>O que é técnico, na hora do deploy</b></summary>

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `php artisan optimize` e HTTPS
- [ ] Gzip ou brotli no Nginx e PHP-FPM com OPcache
- [ ] Supervisor com Horizon e `php artisan inertia:start-ssr`; cron `* * * * * php artisan schedule:run`
- [ ] Compra real com Pix, cartão e boleto, e o estorno de cada uma; etiqueta real e reversa
- [ ] Lighthouse mobile ≥ 90 e LCP < 2,5 s medidos em homologação (o servidor local não comprime nem paraleliza)
- [ ] Sitemap (`/sitemap.xml`) e feed (`/feeds/google.xml`) enviados ao Search Console e ao Merchant Center
</details>

## 🎨 Onde trocar a marca

| O quê | Onde |
|---|---|
| Nome, CNPJ, razão social, endereço, SAC e WhatsApp | `.env` (`APP_NAME`, `BRAND_*`), lidos por `config/brand.php` |
| Cores e raios | Variáveis CSS no topo de `resources/css/app.css` (nenhum componente tem cor fixa) |
| Fontes | Inter (texto) e Sora (títulos), servidas localmente via `@fontsource` |
| Regras comerciais (Pix, parcelas, frete, prazos) | Painel → **Configurações**, sem deploy |

## 📚 Documentação

| Documento | Assunto |
|---|---|
| [`CLAUDE.md`](CLAUDE.md) | Regras do projeto e convenções |
| [`01-visao-geral`](docs/01-visao-geral.md) | Visão geral e escopo |
| [`02-arquitetura`](docs/02-arquitetura.md) | Arquitetura e estrutura de pastas |
| [`03-funcionalidades`](docs/03-funcionalidades.md) | Funcionalidades da loja |
| [`04-pagamentos`](docs/04-pagamentos.md) | Mercado Pago, webhooks e conciliação |
| [`05-frete-e-pedidos`](docs/05-frete-e-pedidos.md) | Frete, pedidos, trocas e nota fiscal |
| [`06-painel-admin`](docs/06-painel-admin.md) | Painel do lojista e perfis |
| [`07-design-system`](docs/07-design-system.md) | Design system |
| [`08-seguranca-lgpd-legal`](docs/08-seguranca-lgpd-legal.md) | Segurança, LGPD e requisitos legais |
| [`09-roadmap`](docs/09-roadmap.md) | Fases do projeto |
| [`10-deploy`](docs/10-deploy.md) | Ambientes, variáveis e checklist |

<details>
<summary><b>🪟 Notas de ambiente (Windows)</b></summary>

- `SUPERVISOR_PHP_USER=root` no `.env`: o bind mount do Windows aparece como root:755 no container e o
  usuário `sail` não consegue gravar em `storage/` e `bootstrap/cache/`.
- `vue` e `@vue/server-renderer` fixados em **3.5.43** (`overrides` no `package.json`): a partir do 3.5.44 o SSR
  converte `innerHTML` para string e o `@inertiajs/vue3` 2.x (usado pelo Breeze) passa a renderizar
  `[object Promise]`. Remover o pin ao migrar para Inertia 3.
- O servidor SSR leva ~8 s para subir neste ambiente; o Laravel cai para renderização no navegador enquanto isso.
- Requisições ficam lentas (~4 s) com o código em disco NTFS montado no Docker. Para velocidade real, clone o
  projeto dentro do WSL2 (`\\wsl$\...`) e rode o Sail de lá.
</details>

---

<div align="center">
  <sub>Feito com Laravel e Vue · UI em pt-BR · Preços em centavos, sempre calculados no servidor</sub>
</div>
