# 02 — Arquitetura e banco de dados

## Visão geral
```
Navegador (Vue 3 + Inertia)
   │  requisições Inertia / JSON
   ▼
Laravel
   ├── Routes (web.php, admin.php, api.php, webhooks)
   ├── Middleware (auth, verified, role/permission, throttle, consent)
   ├── Controllers  → Form Requests (validação)
   ├── Actions / Services (regras de negócio)
   │      ├── Eloquent Models ──► MySQL 8
   │      └── Contracts (interfaces) → Providers externos
   │             ├── PaymentProvider   (Mercado Pago)
   │             ├── ShippingProvider  (Melhor Envio | Correios)
   │             ├── CepProvider       (ViaCEP | BrasilAPI)
   │             └── InvoiceProvider   (Bling | Tiny | Null — opcional)
   ├── Events + Listeners (em fila) → Mailables, jobs
   ├── Jobs / Scheduler (Horizon + Redis)
   └── Webhooks  /webhooks/mercadopago, /webhooks/shipping, /webhooks/invoice
```

## Estrutura de pastas
```
app/
  Actions/            # CreateOrder, ReserveStock, ApplyCoupon, QuoteShipping, RefundPayment...
  Contracts/          # PaymentProvider, ShippingProvider, CepProvider, InvoiceProvider
  Enums/              # OrderStatus, PaymentStatus, PaymentMethod, ReturnStatus, Gender...
  Events/  Listeners/
  Http/
    Controllers/
      Store/          # Home, Catalog, Product, Search, Cart, Checkout, Wishlist
      Account/        # Profile, Addresses, Orders, Returns, Reviews
      Admin/          # Dashboard, Products, Stock, Orders, Customers, Coupons, Users...
      Webhooks/
    Middleware/
    Requests/         # Form Requests
  Jobs/               # ExpirePendingPayments, SyncTracking, ReconcilePayments, SendReviewInvites...
  Mail/               # Mailables (Markdown)
  Models/
  Policies/
  Services/
    Providers/        # MercadoPagoPaymentProvider, MelhorEnvioShippingProvider, CorreiosShippingProvider,
                      # ViaCepProvider, BrasilApiCepProvider, BlingInvoiceProvider, TinyInvoiceProvider, NullInvoiceProvider
    Money.php         # formatação BRL, parcelas, desconto Pix
    PackageBuilder.php
  Support/            # validação de CPF, máscaras, helpers
config/brand.php  config/store.php
database/migrations/  database/seeders/  database/factories/
lang/pt_BR/
resources/
  css/app.css
  js/
    Pages/
      Store/  Checkout/  Account/  Auth/  Institutional/  Admin/
    Components/       # ProductCard, PriceBlock, SizeSelector, ColorSwatch, CepInput, MiniCart, WhatsAppButton...
    Layouts/          # StoreLayout, CheckoutLayout, AccountLayout, AdminLayout
    Composables/      # useCart, useMoney, useCep, useConsent
  views/
    app.blade.php     # raiz do Inertia (SSR opcional para SEO)
    mail/             # temas dos e-mails
routes/web.php  routes/admin.php  routes/webhooks.php  routes/console.php
tests/Feature  tests/Unit  tests/Browser
```

**SEO com Inertia:** ativar **Inertia SSR** (servidor Node junto ao Laravel) para que Home, listagens e
produto cheguem renderizados ao Google. Metadados com o componente `<Head>` do Inertia.

## Banco de dados (MySQL 8, utf8mb4_unicode_ci)
> Todas as tabelas com `id` (bigIncrements), `timestamps`. Dinheiro em centavos (`unsignedInteger`).
> Índices em todas as chaves estrangeiras e colunas de filtro.

### Usuários e acesso
| Tabela | Colunas principais |
|---|---|
| `users` | name, email (único), email_verified_at, password (nullable p/ login Google), cpf (único, nullable), phone, birth_date, is_staff (bool), marketing_opt_in, marketing_opt_in_at, google_id, two_factor_secret, deleted_at (soft delete) |
| `roles`, `permissions`, `model_has_roles`... | tabelas do spatie/laravel-permission |
| `addresses` | user_id, label, recipient, cep (8 dígitos), street, number, complement, neighborhood, city, state (UF), ibge_code, is_default |
| `audit_logs` | user_id, action, auditable_type, auditable_id, before (json), after (json), ip |

### Catálogo
| Tabela | Colunas principais |
|---|---|
| `brands` | name, slug, logo_path |
| `categories` | name, slug, parent_id |
| `products` | name, slug, description (longtext), brand_id, category_id, gender (enum), specs (json), is_active, is_featured, rating_avg, rating_count, seo_title, seo_description, google_category |
| `product_colors` | product_id, name ("Preto/Branco"), hex, price_cents (preço "de"), sale_price_cents (preço "por", nullable), position |
| `product_images` | product_color_id, path, alt, position |
| `variants` | product_color_id, size ("38"), sku (único), ean, stock, reserved, weight_grams, height_cm, width_cm, length_cm — único (product_color_id, size) |
| `stock_movements` | variant_id, delta, reason, order_id, user_id |
| `stock_alerts` | variant_id, email, user_id, notified_at ("avise-me") |
| `wishlists` | user_id, product_id — único |

### Carrinho e marketing
| Tabela | Colunas principais |
|---|---|
| `carts` | user_id (único, nullable), token (único, nullable p/ visitante), coupon_code, last_activity_at, abandoned_notified_at |
| `cart_items` | cart_id, variant_id, quantity — único (cart_id, variant_id) |
| `coupons` | code (único), type (percent/fixed/free_shipping), value, min_order_cents, max_uses, uses_per_user, used_count, first_purchase_only, starts_at, ends_at, is_active, restrições (json: marcas/categorias/produtos) |
| `coupon_redemptions` | coupon_id, user_id, order_id |
| `banners` | title, image_desktop, image_mobile, url, position, starts_at, ends_at, is_active |
| `settings` | key (único), value (json) — regras comerciais editáveis no painel |

### Pedidos e pagamentos
| Tabela | Colunas principais |
|---|---|
| `orders` | number (único, amigável), user_id, status (enum), shipping_address (json snapshot), shipping_service (PAC/SEDEX), shipping_cents, shipping_days, shipping_fallback (bool), subtotal_cents, discount_cents, pix_discount_cents, total_cents, coupon_code, tracking_code, label_url, invoice_number, invoice_key, invoice_url, invoice_status, customer_ip |
| `order_items` | order_id, variant_id, product_name, color_name, size, sku, image_path, unit_cents, quantity (snapshots) |
| `order_events` | order_id, status, note, user_id (quem fez), visible_to_customer |
| `payments` | order_id, provider, provider_id (único), method (enum), status (enum), amount_cents, installments, card_brand, card_last4, pix_qr_code, pix_qr_base64, boleto_url, boleto_barcode, expires_at, raw_response (json) |
| `refunds` | payment_id, amount_cents, provider_refund_id, reason, user_id |
| `webhook_events` | provider, external_id, type, payload (json), processed_at — único (provider, external_id, type) |
| `tracking_events` | order_id, status, description, location, happened_at |

### Pós-venda
| Tabela | Colunas principais |
|---|---|
| `reviews` | product_id, user_id, order_id, rating (1–5), title, body, fit (pequeno/ideal/grande), status (pending/approved/rejected), store_reply, helpful_count — único (user_id, product_id) |
| `review_photos` | review_id, path |
| `return_requests` | order_id, type (return/exchange), status (enum), reason, reverse_code, reverse_label_url, refund_id, new_order_id |
| `return_items` | return_request_id, order_item_id, quantity, desired_variant_id (troca) |
| `search_logs` | term, results_count, user_id |
| `consents` | user_id ou cookie_id, categories (json), version, ip |

## Decisões de arquitetura
- **Cor separada do tamanho:** cada cor tem fotos e preço próprios; cada tamanho é um SKU com estoque.
- **Snapshots no pedido:** nome, preço, endereço e imagem copiados no momento da compra.
- **Reserva de estoque atômica:**
  `UPDATE variants SET reserved = reserved + ? WHERE id = ? AND stock - reserved >= ?` dentro de
  `DB::transaction()`; nenhuma linha afetada = esgotou. Pagou → `stock -= q, reserved -= q`.
  Expirou/cancelou → `reserved -= q`.
- **Webhooks idempotentes:** chave única em `webhook_events`; processamento em Job na fila.
- **Regras comerciais na tabela `settings`** (com cache), editáveis no painel sem deploy.
- **Busca:** índice `FULLTEXT` em `products(name, description)` + tabela de sinônimos simples
  ("tenis" → "tênis"), via Laravel Scout driver `database`. Migrar para Meilisearch se passar de ~5 mil SKUs.
- **Cache:** listagens e produto em cache Redis com invalidação por tag ao editar produto, preço ou estoque.
  Carrinho, checkout, conta e painel nunca são cacheados.
- **Filas:** e-mails, webhooks, geração de etiquetas, nota fiscal e redimensionamento de imagens rodam em fila
  (Redis + Horizon), com retentativas e alerta de falha.
