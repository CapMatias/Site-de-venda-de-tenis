# 10 — Deploy, ambientes e checklist de lançamento

## Ambientes
| Ambiente | Onde | Banco | Gateway / frete / NF |
|---|---|---|---|
| Local | Laravel Sail (Docker) | MySQL + Redis locais | credenciais de **teste** / sandbox |
| Homologação | VPS ou Laravel Cloud (subdomínio `homolog.`) | MySQL próprio | teste / sandbox |
| Produção | VPS com Forge/Ploi ou Laravel Cloud, domínio `{{DOMINIO}}` | MySQL 8 gerenciado ou no VPS com backup | credenciais **reais** |

**Servidor de produção sugerido:** Ubuntu LTS, Nginx, PHP-FPM 8.3+, MySQL 8, Redis, Node (para Inertia SSR),
Supervisor (Horizon + SSR), cron do Scheduler, Certbot (HTTPS), Cloudflare na frente (CDN, WAF, Turnstile).
Começar com 2 vCPU / 4 GB RAM. Deploy sem downtime pelo Forge/Ploi (ou Envoyer).

Webhooks locais: expor com `ngrok` ou Cloudflare Tunnel e cadastrar a URL no Mercado Pago (modo teste).

## Variáveis (`.env.example`)
```
APP_NAME="{{NOME_DA_MARCA}}"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_LOCALE=pt_BR

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=loja
DB_USERNAME=sail
DB_PASSWORD=password

REDIS_HOST=redis
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"

MP_ACCESS_TOKEN=
MP_PUBLIC_KEY=
MP_WEBHOOK_SECRET=

SHIPPING_PROVIDER=melhorenvio      # melhorenvio | correios
SHIPPING_ORIGIN_CEP=
MELHORENVIO_TOKEN=
MELHORENVIO_ENV=sandbox            # sandbox | production
CORREIOS_USER=
CORREIOS_ACCESS_CODE=
CORREIOS_CONTRACT=
CORREIOS_POSTCARD=

INVOICE_PROVIDER=null              # null | bling | tiny

MAIL_MAILER=resend                 # resend | ses | mailgun | smtp
RESEND_API_KEY=
MAIL_FROM_ADDRESS="pedidos@{{DOMINIO}}"
MAIL_FROM_NAME="${APP_NAME}"

FILESYSTEM_DISK=s3                 # Cloudflare R2 ou S3
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=auto
AWS_BUCKET=
AWS_ENDPOINT=
AWS_URL=

TURNSTILE_SITE_KEY=
TURNSTILE_SECRET_KEY=
SENTRY_LARAVEL_DSN=

GA4_MEASUREMENT_ID=                # carregado só após consentimento
META_PIXEL_ID=
```

## Agendamentos (`routes/console.php`)
| Job | Frequência | Função |
|---|---|---|
| `ExpirePendingPayments` | a cada 10 min | cancela Pix/boleto vencidos e libera estoque |
| `SendPaymentReminders` | a cada 10 min | lembretes de Pix/boleto pendente |
| `SyncTracking` | a cada 6 h | atualiza rastreio (envios e reversas) e marca entregues |
| `ReconcilePayments` | diário 03:00 | conciliação com o Mercado Pago |
| `SendReviewInvites` | diário 10:00 | convites de avaliação |
| `SendAbandonedCartEmails` | a cada hora | carrinho abandonado (com opt-in) |
| `GenerateProductFeeds` | a cada hora | feed Google Shopping / Meta |
| `backup:run` | diário 02:00 | backup do banco e arquivos |

Cron no servidor: `* * * * * php /caminho/artisan schedule:run`.

## Checklist de lançamento
**Cliente / contas**
- [ ] Marca, logo, cores, domínio e textos institucionais aprovados
- [ ] CNPJ, razão social, endereço, e-mail e **WhatsApp** preenchidos
- [ ] Conta PJ Mercado Pago verificada; 10x sem juros configurado; chave Pix cadastrada
- [ ] Google Pay / Apple Pay habilitados (se disponíveis); domínio verificado para Apple Pay
- [ ] Melhor Envio com saldo **ou** contrato Correios com credenciais de produção
- [ ] Decisão sobre nota fiscal (manual, Bling ou Tiny) e credenciais, se houver
- [ ] Termos, Privacidade e Trocas revisados por advogado
- [ ] Usuários da equipe e seus perfis definidos

**Técnico**
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `php artisan optimize`, HTTPS e Cloudflare ativos
- [ ] Horizon, Inertia SSR e Scheduler rodando sob Supervisor/cron; alertas de falha configurados
- [ ] Webhook de produção cadastrado e testado
- [ ] Compra real de ponta a ponta com **Pix, cartão e boleto**, e estorno de cada uma
- [ ] Etiqueta real gerada e postada; etiqueta reversa testada
- [ ] E-mails chegando na caixa de entrada (SPF/DKIM/DMARC)
- [ ] Backups automáticos e restauração testada
- [ ] Lighthouse mobile ≥ 90 em Performance, Acessibilidade, SEO e Boas práticas
- [ ] Search Console e Merchant Center com sitemap e feed aceitos; GA4 e Pixel registrando compras
- [ ] Banner de cookies bloqueando analytics até o consentimento
- [ ] Botão de WhatsApp com o número correto e horário de atendimento
- [ ] Catálogo real cadastrado (fotos, preços, estoque, pesos e dimensões corretos)
- [ ] Equipe treinada no painel, todos com 2FA
