# 06 — Painel do lojista (`/admin`)

Construído em **Vue 3 + Inertia** com `AdminLayout` (menu lateral, tabelas com busca, filtros,
ordenação, paginação e exportação CSV). Acesso só para usuários `is_staff = true`.

> Alternativa mais rápida: **Filament** (painel pronto em Laravel/Livewire). Só usar se o cliente
> aceitar que o painel não seja em Vue. Padrão desta documentação: Vue + Inertia.

## Perfis e permissões (spatie/laravel-permission)
Verificação **sempre no servidor** (middleware `permission:` nas rotas + Policies). O menu e os botões
no Vue só escondem o que o usuário não pode usar — não são a proteção.

| Permissão | Admin | Gerente | Estoque | Atendimento | Marketing |
|---|:-:|:-:|:-:|:-:|:-:|
| `dashboard.view` (faturamento) | ✓ | ✓ | – | – | ✓ |
| `products.view` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `products.manage` (criar/editar/preço) | ✓ | ✓ | – | – | – |
| `stock.manage` | ✓ | ✓ | ✓ | – | – |
| `orders.view` | ✓ | ✓ | ✓ | ✓ | – |
| `orders.fulfill` (separar, etiqueta, rastreio, NF) | ✓ | ✓ | ✓ | – | – |
| `orders.cancel` | ✓ | ✓ | – | ✓ | – |
| `orders.refund` (estorno) | ✓ | ✓ | – | – | – |
| `customers.view` | ✓ | ✓ | – | ✓ | – |
| `customers.export_delete` (LGPD) | ✓ | – | – | – | – |
| `returns.manage` | ✓ | ✓ | ✓ (receber) | ✓ (aprovar) | – |
| `reviews.moderate` | ✓ | ✓ | – | ✓ | ✓ |
| `marketing.manage` (cupons, promoções, banners, vitrines) | ✓ | ✓ | – | – | ✓ |
| `reports.view` | ✓ | ✓ | – | – | ✓ |
| `settings.manage` (pagamento, frete, NF, WhatsApp) | ✓ | – | – | – | – |
| `users.manage` (equipe e perfis) | ✓ | – | – | – | – |
| `audit.view` | ✓ | ✓ | – | – | – |

- Perfis criados por seeder; o Administrador pode criar perfis personalizados marcando permissões.
- Equipe convidada por e-mail; **2FA obrigatório** para todos (TOTP, via Fortify).
- Desativar usuário encerra suas sessões imediatamente.

## Dashboard
- Hoje / 7 / 30 dias / período: faturamento, pedidos, ticket médio, % por meio de pagamento, conversão (se GA4 integrado).
- Gráfico diário de vendas; top produtos, marcas e tamanhos.
- Alertas: pedidos pagos aguardando separação, "em análise", estoque baixo, avaliações e trocas pendentes,
  falhas de webhook/fila/nota fiscal, divergências da conciliação.

## Produtos
- Lista com foto, nome, marca, preço, estoque total, status; ações em lote (ativar, desativar, promoção).
- **Cadastro/edição:** nome, slug, marca, categoria, gênero, descrição (editor rich text — Tiptap), especificações
  (chave/valor), SEO, destaque, categoria do Google, dados fiscais (NCM, origem).
  - **Cores:** nome, amostra, preço de/por, upload múltiplo de fotos (arrastar para ordenar, texto alternativo).
  - **Grade por cor:** gerar tamanhos (ex.: 34–44) e editar em tabela: SKU, EAN, estoque, peso e dimensões (com padrão por categoria).
- Duplicar produto. Importar/exportar CSV de produtos e estoque. Marcas e categorias.

## Estoque
- Por SKU: estoque, reservado, disponível; ajuste manual com motivo; histórico de movimentações.
- Relatórios: estoque baixo, itens parados, "avise-me" mais pedidos.

## Pedidos
- Filtros por status, meio de pagamento, período, UF; busca por número, CPF, e-mail.
- Detalhe: itens, cliente, endereço, pagamentos (id no gateway), linha do tempo, rastreio, nota fiscal, notas internas.
- Ações (conforme permissão): avançar status, **gerar etiqueta** e imprimir em lote, informar rastreio,
  emitir/reemitir/anexar nota fiscal, cancelar, **estornar total/parcial**, reenviar e-mail, abrir WhatsApp do cliente.
- Lista de separação imprimível.

## Clientes
Lista e detalhe (dados, endereços, pedidos, total gasto, consentimentos). Exportar e anonimizar (LGPD).

## Marketing
- **Cupons:** %, valor fixo, frete grátis; mínimo, validade, limites, primeira compra, restrição por marca/categoria/produto.
- **Promoções:** preço "por" em massa com início e fim agendados.
- **Banners**, barra de mensagens e vitrines da Home.
- Status do feed Google Shopping (última geração, itens com erro).

## Avaliações · Trocas e devoluções
- Moderação de avaliações com fotos e resposta pública da loja.
- Fila de trocas: aprovar/recusar, reenviar etiqueta reversa, confirmar recebimento, estornar ou gerar pedido de troca.

## Relatórios (exportação CSV)
Vendas por período, produto, marca, tamanho, meio de pagamento e UF · cupons usados · buscas sem resultado ·
carrinhos abandonados e recuperados · conciliação de pagamentos · produtividade da equipe (quem fez o quê).

## Configurações (`settings`, só Administrador)
- **Pagamento:** desconto Pix, expiração do Pix, vencimento do boleto, parcelas máx./sem juros, parcela mínima.
- **Frete:** provedor, CEP de origem, dias de separação, margem, frete grátis (valor e UFs), tabela de contingência.
- **Nota fiscal:** provedor (nenhum / Bling / Tiny), chave de API, momento da emissão, NCM/CFOP padrão.
- **WhatsApp:** número, mensagens padrão, horário de atendimento, liga/desliga.
- **Loja:** dados da empresa, SAC, redes sociais, quantidade máxima por item, limite de estoque baixo,
  páginas institucionais, IDs de GA4 e Meta Pixel.

## Auditoria
`audit_logs` registra quem alterou preço, estoque, status, estornos, cupons, configurações e usuários
(antes/depois, IP, data). Tela de consulta com filtros.
