# Loja de tênis — {{NOME_DA_MARCA}}

E-commerce de tênis em Laravel 13 + Vue 3 (Inertia, SSR) + MySQL 8 + Redis.
Especificação completa em `CLAUDE.md` e `docs/` (roadmap em `docs/09-roadmap.md`).

## Status
- [x] Fase 0 — Fundação
- [x] Fase 1 — Catálogo (40 tênis de exemplo: `php artisan migrate:fresh --seed`)
- [x] Fase 2 — Conta, login e CEP (login com Google só aparece com `GOOGLE_CLIENT_ID` no `.env`)
- [x] Fase 3 — Carrinho e frete (sem `MELHORENVIO_TOKEN`/`CORREIOS_*` o frete usa a tabela de contingência por UF de `config/store.php`)
- [x] Fase 4 — Checkout e pagamentos (Mercado Pago: Pix, cartão, boleto e conta Mercado Pago)
- [x] Fase 5 — Pós-venda (pedidos e rastreio, avaliações, trocas/devoluções, avise-me e e-mails)
- [x] Fase 6 — Painel admin (`/admin`): perfis, 2FA, produtos, estoque, pedidos, clientes, marketing, relatórios e configurações
- [x] Fase 7 — Conteúdo, LGPD, SEO e performance
- [ ] Fase 8

## Conteúdo, LGPD e SEO (Fase 7)
- **WhatsApp:** botão flutuante ligado/desligado, número, horário e mensagens em **Configurações**. Fora do
  horário (seg–sex, America/Sao_Paulo) mostra "Respondemos a partir das Xh". Sem número, o botão some.
- **Páginas institucionais** (sobre, trocas, privacidade, termos, FAQ, contato…) editáveis em **Páginas**
  (`/admin/paginas`, permissão `settings.manage`). Os textos padrão são modelos: revise com um advogado.
  Tokens como `{empresa}`, `{cnpj}` e `{arrependimento}` são trocados pelos dados do `.env`/configurações.
- **Cookies:** banner com Aceitar / Recusar / Personalizar. O consentimento fica na tabela `consents` e num
  cookie de 180 dias; mudar `store.consent_version` pede o aceite de novo. GA4 e Meta Pixel (IDs em
  **Configurações**) só carregam após o consentimento da categoria certa.
- **SEO:** `/sitemap.xml`, `/robots.txt` e o feed do Google Shopping em `/feeds/google.xml` (cache de 1 h).
- **Segurança:** CSP com nonce, HSTS (só em HTTPS), `nosniff`, `X-Frame-Options` e `Permissions-Policy`.
- **Performance (produção):** ative gzip/brotli no Nginx, PHP-FPM com OPcache, `APP_DEBUG=false` e
  `php artisan optimize`. O servidor local (`artisan serve`) não comprime nem paraleliza: o Lighthouse local
  fica abaixo do que a loja entrega em produção. Meça as metas (≥ 90, LCP < 2,5 s) no ambiente de staging.

## Painel admin (Fase 6)
1. Cadastre-se na loja com o e-mail do responsável e promova a conta:
   `docker compose exec laravel.test php artisan admin:promote voce@exemplo.com`
2. Abra http://localhost/admin. No primeiro acesso o painel exige configurar o 2FA (Google Authenticator,
   1Password, Authy…) e mostra códigos de recuperação. Cada nova sessão pede o código.
3. Em **Equipe**, convide as pessoas com um perfil (Gerente, Estoque, Atendimento, Marketing ou um perfil
   criado ali). O convite chega por e-mail com link para criar a senha. As permissões são checadas no servidor
   em toda rota; o menu só esconde o que a pessoa não pode usar.
- Toda alteração de preço, estoque, status, estorno, cupom, configuração e equipe vai para **Auditoria**.
- Etiquetas de envio e lote: Melhor Envio (`MELHORENVIO_TOKEN`). Com Correios o rastreio é digitado no pedido.
- Estorno total/parcial pelo Mercado Pago, direto no pedido (perfil com `orders.refund`).
- Promoções agendadas rodam pelo agendador (`schedule:work`), a cada minuto; ao terminar, o preço "por"
  anterior volta, a menos que alguém o tenha mudado à mão durante a promoção.
- Relatórios saem em CSV (`;`, UTF-8) prontos para o Excel.
- **Configurações** muda regras comerciais sem deploy (Pix, parcelas, frete, prazos). Dados da empresa,
  SAC, redes sociais e chaves de API continuam no `.env`.

## Pós-venda (Fase 5)
- Rastreio a cada 6 h: Melhor Envio pelo id da etiqueta; Correios pelo SRO (`CORREIOS_*`). Entrega confirmada
  muda o pedido para "Entregue" e manda e-mail.
- Trocas/devoluções em **Minha conta → Pedidos**: arrependimento (`regret_days`, 7), troca (`exchange_days`, 30)
  e defeito (`defect_days`, 90). Dentro do arrependimento a etiqueta reversa sai na hora pelo Melhor Envio;
  fora dele, ou com Correios, a equipe aprova em **Admin → Trocas**.
- Endereço de origem das etiquetas reversas: `SHIPPING_ORIGIN_*` no `.env`. Alertas internos (pedido pago,
  estoque baixo, chargeback, falha de webhook) vão para `STORE_ALERTS_EMAIL`.
- Avaliações entram em moderação (**Admin → Avaliações**). Fotos são convertidas para WebP sem EXIF.
- E-mails automáticos (agendador): lembrete de Pix/boleto (5 min), avise-me (10 min), carrinho abandonado
  só com opt-in (1 h e 24 h, 15 min), convite para avaliar 7 dias após a entrega (diário 10:00).

## Pagamentos (Mercado Pago)
1. Em https://www.mercadopago.com.br/developers crie a aplicação e copie as credenciais **de teste** para o
   `.env`: `MP_ACCESS_TOKEN`, `MP_PUBLIC_KEY` e, em *Webhooks*, `MP_WEBHOOK_SECRET`.
2. Cadastre o webhook `https://SEU-DOMINIO/webhooks/mercadopago` com o evento **Pagamentos**. Em ambiente
   local use um túnel (ex.: `cloudflared` ou `ngrok`), porque o Mercado Pago não alcança `localhost`.
3. Deixe rodando a fila (`horizon`) e o agendador (`schedule:work`): o webhook é processado na fila e a
   expiração de Pix/boleto roda a cada 10 min.
4. Para testar, use os cartões e usuários de teste do Mercado Pago.

Sem essas variáveis o checkout funciona até a escolha do pagamento e mostra uma mensagem amigável.
O pedido só vira "pago" por webhook validado + consulta à API do Mercado Pago.

## Rodar localmente (Windows + Docker Desktop)
PHP, MySQL e Redis rodam no Laravel Sail (Docker). Node roda no Windows.

```powershell
docker compose up -d                                  # sobe app (porta 80), MySQL e Redis
docker compose exec laravel.test php artisan migrate --seed  # tabelas + catálogo de exemplo
npm install
npm run dev                                           # Vite com hot reload
```
Abra http://localhost.

> O script `vendor/bin/sail` é bash. No PowerShell, use `docker compose exec laravel.test <comando>`
> (ou rode `./vendor/bin/sail <comando>` no Git Bash / WSL).

Primeira instalação a partir do Git (sem `vendor/`):
```powershell
copy .env.example .env
docker run --rm -v "${PWD}:/opt" -w /opt laravelsail/php84-composer:latest composer install
docker compose up -d
docker compose exec laravel.test php artisan key:generate
```

## Qualidade (obrigatório ao fim de cada fase)
```powershell
docker compose exec laravel.test ./vendor/bin/pint
docker compose exec laravel.test ./vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec laravel.test php artisan test
npm run build
```
O CI (`.github/workflows/ci.yml`) roda os mesmos passos em cada push e pull request.

## Outros serviços
```powershell
docker compose exec laravel.test php artisan horizon          # filas (painel em /horizon)
docker compose exec laravel.test php artisan schedule:work    # agendador
docker compose exec laravel.test php artisan inertia:start-ssr  # SSR (após npm run build)
```

## Onde trocar a marca
- Nome, CNPJ, razão social, endereço, SAC e WhatsApp: `.env` (`APP_NAME`, `BRAND_*`) lidos por `config/brand.php`.
- Cores e raios: variáveis CSS no topo de `resources/css/app.css`. Nenhum componente tem cor fixa.
- Fontes: Inter (texto) e Sora (títulos), servidas localmente via `@fontsource`.

## Notas de ambiente (Windows)
- `SUPERVISOR_PHP_USER=root` no `.env`: o bind mount do Windows aparece como root:755 no container e o
  usuário `sail` não consegue gravar em `storage/` e `bootstrap/cache/`.
- `vue` e `@vue/server-renderer` fixados em **3.5.43** (`overrides` no `package.json`): a partir do 3.5.44 o SSR
  converte `innerHTML` para string e o `@inertiajs/vue3` 2.x (usado pelo Breeze) passa a renderizar
  `[object Promise]`. Remover o pin ao migrar para Inertia 3.
- O servidor SSR leva ~8 s para subir neste ambiente; o Laravel cai para renderização no navegador enquanto isso.
- Requisições ficam lentas (~4 s) porque o código está em disco NTFS montado no Docker. Para velocidade
  real, clone o projeto dentro do WSL2 (`\\wsl$\...`) e rode o Sail de lá.
