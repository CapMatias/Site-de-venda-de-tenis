# CLAUDE.md — Loja de Tênis ({{NOME_DA_MARCA}})

Este arquivo orienta o Claude Code neste repositório. Leia-o inteiro antes de qualquer tarefa
e consulte a pasta `docs/` para os detalhes de cada área.

## O projeto
E-commerce B2C focado **exclusivamente em tênis** (por enquanto), para o mercado brasileiro, com o
escopo de um grande e-commerce esportivo: vitrine, busca, filtros, página de produto com cor e
tamanho, carrinho, checkout com todos os meios de pagamento, frete Correios, conta do cliente com
rastreio, favoritos, "avise-me", avaliações com fotos, trocas com etiqueta reversa, e-mails
automáticos e painel administrativo com vários perfis de usuário.

Os dados da marca ainda não foram definidos. Use os placeholders abaixo, centralizados em
`config/brand.php` e nos tokens de cor de `docs/07-design-system.md`:

| Placeholder | Onde fica |
|---|---|
| `{{NOME_DA_MARCA}}` | `config/brand.php` → `name` (e `APP_NAME` no `.env`) |
| `{{DOMINIO}}` | `.env` → `APP_URL` |
| `{{CNPJ}}`, `{{RAZAO_SOCIAL}}`, `{{ENDERECO}}` | `config/brand.php` → `legal` (rodapé — exigência legal) |
| `{{EMAIL_SAC}}`, `{{WHATSAPP_SAC}}` | `config/brand.php` → `contact` (botão de WhatsApp usa este número) |
| Cores e fontes | `resources/css/app.css` (variáveis CSS) |

## Regras inegociáveis
1. **Identidade visual 100% original.** Não copie layout, logotipo, cores, fotos, ícones, textos ou
   código de nenhuma loja existente. Padrões genéricos de e-commerce (grid de produtos, filtros
   laterais, carrinho lateral) são permitidos; a aparência é própria da marca.
2. **Nunca** manipular ou armazenar dados brutos de cartão. O cartão é tokenizado no navegador pelo
   SDK do gateway (ver `docs/04-pagamentos.md`).
3. **O servidor é a fonte da verdade** para preço, estoque, frete, desconto e status de pagamento.
4. Status de pagamento só muda via **webhook validado** + consulta à API do gateway.
5. Valores monetários sempre em **centavos (inteiro)** — colunas `unsignedInteger`/`bigInteger`.
   Nunca `float`/`decimal` para cálculo.
6. Toda API externa (gateway, frete, CEP, nota fiscal) fica atrás de uma **interface (contract)** em
   `app/Contracts/` com implementação em `app/Services/Providers/`, registrada no Service Container.
7. Antes de integrar qualquer biblioteca ou API externa, **consulte a documentação atual** (MCP Context7
   se disponível, ou a documentação oficial). APIs e versões mudam.
8. Interface em **português do Brasil** (arquivos `lang/pt_BR`). Código, nomes e commits em inglês.
9. Toda ação do painel verifica **permissão** (Policies + spatie/laravel-permission) no servidor.

## Stack
- **PHP 8.3+** e **Laravel** (versão estável mais recente)
- **Vue 3** (Composition API, `<script setup>`) via **Inertia.js** + **Vite**
- **Tailwind CSS** + componentes próprios em `resources/js/Components` (Headless UI para modais/menus)
- **MySQL 8** (utf8mb4) · **Redis** (cache, filas, sessões, rate limit)
- **Laravel Breeze** (Vue + Inertia) para autenticação + **Laravel Socialite** (login com Google)
- **spatie/laravel-permission** (perfis e permissões do painel)
- **Mercado Pago** — SDK PHP oficial no servidor + Payment Bricks (JS) no navegador: Pix, crédito em até
  10x sem juros, débito virtual, boleto, saldo Mercado Pago, Google Pay e Apple Pay (se habilitados)
- **Frete Correios (PAC/SEDEX)** via **Melhor Envio** (padrão) ou **API oficial dos Correios** (se houver
  contrato), atrás do contract `ShippingProvider`
- **ViaCEP** (endereço por CEP) com fallback **BrasilAPI**
- **Laravel Mail + Markdown Mailables** (envio via Resend, Amazon SES ou Mailgun) e **filas** (Horizon)
- **Laravel Scheduler** (jobs de expiração, rastreio, conciliação, carrinho abandonado)
- **Intervention Image** + **Storage S3-compatível** (Cloudflare R2 / S3) para fotos
- **Laravel Scout** com driver `database` (MySQL FULLTEXT) na V1; Meilisearch se o catálogo crescer
- **Pest** (testes) + **Laravel Dusk** ou **Playwright** (e2e) · **Laravel Pint** (estilo) · **Larastan** (análise estática)
- Nota fiscal: contract `InvoiceProvider` **opcional** (Bling / Tiny-Olist) — ver `docs/05-frete-e-pedidos.md`
- Hospedagem: VPS (DigitalOcean, Hostinger VPS, Vultr) gerenciada por **Laravel Forge** ou **Ploi**,
  ou **Laravel Cloud**

## Estrutura de pastas
Ver `docs/02-arquitetura.md`.

## Comandos
```bash
composer dev                   # sobe servidor PHP, Vite, fila e logs (script do Laravel)
php artisan migrate --seed     # cria tabelas e popula com tênis de exemplo
php artisan test               # Pest
./vendor/bin/pint              # formatação
./vendor/bin/phpstan analyse   # Larastan
npm run build                  # build do front
php artisan horizon            # painel e workers das filas
php artisan schedule:work      # agendador local
```

## Convenções
- Controllers finos: validam com **Form Requests** e chamam **Actions/Services** em `app/Actions` e `app/Services`.
- Regras de negócio nunca em Controllers, Models ou componentes Vue.
- Páginas Vue em `resources/js/Pages`, componentes em `resources/js/Components`, layouts em `resources/js/Layouts`.
- Dinheiro sempre passado ao front como centavos + string formatada pelo helper `Money::format()`.
- Enums PHP nativos para status (`app/Enums`).
- Eventos de domínio (`OrderPaid`, `OrderShipped`...) disparam e-mails e jobs via Listeners em fila.
- Commits no padrão Conventional Commits.
- Cada fase do roadmap (`docs/09-roadmap.md`) termina com Pint + Larastan + testes passando.

## Mapa da documentação
| Arquivo | Conteúdo |
|---|---|
| `docs/01-visao-geral.md` | Objetivo, escopo, decisões confirmadas, pendências |
| `docs/02-arquitetura.md` | Stack, pastas, banco de dados (migrations) |
| `docs/03-funcionalidades.md` | Cada página da loja e critérios de aceite |
| `docs/04-pagamentos.md` | Pix, cartão, boleto, carteiras, webhooks, estornos |
| `docs/05-frete-e-pedidos.md` | Correios, checkout, pedidos, estoque, trocas, nota fiscal, e-mails |
| `docs/06-painel-admin.md` | Painel do lojista, perfis e permissões |
| `docs/07-design-system.md` | Cores, tipografia, componentes, WhatsApp |
| `docs/08-seguranca-lgpd-legal.md` | Segurança, LGPD, CDC |
| `docs/09-roadmap.md` | Fases de desenvolvimento + prompts prontos |
| `docs/10-deploy.md` | Servidor, variáveis, checklist de lançamento |
