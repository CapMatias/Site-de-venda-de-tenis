# 07 — Design system

A identidade visual é **da marca {{NOME_DA_MARCA}}**. Não imitar cores, logotipo, tipografia, fotos,
ícones ou layout de nenhuma loja concorrente. Padrões de usabilidade de e-commerce são genéricos;
a aparência é própria.

Até o cliente entregar o manual da marca, usar a paleta provisória abaixo. Trocar depois editando
só as variáveis em `resources/css/app.css` — nenhum componente Vue deve ter cor fixa.

## Tokens (provisórios)
```css
:root {
  --brand: #0F766E;          /* ação principal: Comprar, Finalizar */
  --brand-hover: #115E59;
  --brand-contrast: #FFFFFF;
  --accent: #F97316;         /* selos de desconto e destaques */

  --bg: #FFFFFF;
  --surface: #F6F7F8;
  --border: #E3E6EA;
  --text: #15181C;
  --text-muted: #5B6470;

  --success: #15803D;        /* Pix, disponível, frete grátis */
  --warning: #B45309;        /* últimas unidades */
  --danger: #B91C1C;         /* erro, esgotado */
  --whatsapp: #25D366;       /* somente no botão de WhatsApp */

  --radius-sm: 6px; --radius: 10px; --radius-lg: 16px;
  --shadow-card: 0 1px 2px rgb(0 0 0 / .06), 0 4px 12px rgb(0 0 0 / .05);
}
```
Mapear no Tailwind (`theme.extend.colors` → `brand: 'var(--brand)'` etc.). Contraste mínimo AA.
Modo escuro: fora da V1.

## Tipografia
- Títulos: **Sora** ou **Outfit** (600/700). Texto e interface: **Inter** (400/500/600).
- Preços: Inter 700 com `tabular-nums`.
- Escala: 12 · 14 · 16 (base) · 18 · 20 · 24 · 30 · 36. Inputs com 16 px (evita zoom no iOS).
- Fontes servidas localmente (`@fontsource`) para não depender de terceiros nem de consentimento.

## Grid e responsividade
- Mobile-first. Breakpoints Tailwind padrão; container máximo 1280 px; margem lateral de 16 px no celular.
- Grid de produtos: 2 colunas (celular) · 3 (tablet) · 4 (desktop).
- Áreas de toque ≥ 44 × 44 px.

## Componentes Vue (`resources/js/Components`)
| Componente | Notas |
|---|---|
| `AppButton` | primary, secondary, outline, ghost, danger; estados loading/disabled |
| `ProductCard` | imagem 1:1 em `--surface`, selo de desconto, favorito, preço de/por, parcelas, preço Pix em `--success` |
| `PriceBlock` | recebe valores prontos do servidor (centavos + texto formatado) |
| `SizeSelector` | botões quadrados; selecionado com borda 2 px `--brand`; esgotado riscado |
| `ColorSwatch` | círculos (hex ou miniatura); nome da cor no tooltip |
| `RatingStars` | meia estrela; texto para leitor de tela ("4,5 de 5 estrelas") |
| `CepInput` | máscara, busca automática, estados de carregamento e erro |
| `ShippingOptions` | rádios com serviço, prazo e preço |
| `MiniCart` | gaveta lateral (Headless UI `Dialog`) |
| `FilterPanel` | coluna no desktop, tela cheia no celular |
| `CheckoutStepper` | etapas do checkout |
| `PixPayment` | QR code, copia e cola, contador, consulta de status |
| `WishlistButton` | coração com estado otimista |
| `StockAlertForm` | "Avise-me quando chegar" |
| `WhatsAppButton` | flutuante, ícone + "Fale conosco" no desktop, só ícone no celular; respeita a barra fixa do produto; recebe mensagem por página |
| `CookieBanner` | categorias e preferências (LGPD) |
| `Toast`, `Skeleton`, `Modal`, `Pagination`, `DataTable` (painel) | utilitários |

## Imagens
- Produto: fundo neutro, 1:1, mínimo 1200 × 1200 px; convertidas para WebP/AVIF em 3 tamanhos na fila.
- Seed com imagens placeholder livres. Nunca copiar fotos de outras lojas; fotos de fabricantes só com autorização.

## Ícones e textos
- Ícones **Lucide** (`lucide-vue-next`), traço 1,75; ícone oficial do WhatsApp apenas no botão de contato.
- Tom de voz direto e próximo. Botões com verbos ("Comprar", "Calcular frete", "Pagar com Pix").
- Mensagens de erro dizem o que fazer ("Escolha um tamanho para continuar").
