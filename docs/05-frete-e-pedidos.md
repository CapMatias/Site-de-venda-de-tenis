# 05 — Frete (Correios), checkout, pedidos, estoque, trocas, nota fiscal e e-mails

## 5.1 Frete pelos Correios
Requisito: **Correios (PAC e SEDEX)** calculados no site pelo CEP.

| Opção | Quando usar | Prós | Contras |
|---|---|---|---|
| **Melhor Envio** (padrão) | Empresa **sem** contrato com os Correios | Sem contrato; PAC/SEDEX com desconto; etiqueta, rastreio e logística reversa; permite outras transportadoras depois | Precisa de saldo pré-pago para etiquetas |
| **API oficial dos Correios** | Empresa **com** contrato e cartão de postagem | Preço do contrato, sem intermediário | Exige contrato, credenciais e homologação |

> Consulte a documentação atual da opção escolhida antes de implementar.

```php
// app/Contracts/ShippingProvider.php
interface ShippingProvider
{
    /** @return ShippingQuote[]  (service: PAC|SEDEX, priceCents, days) */
    public function quote(string $toCep, array $packages, int $declaredValueCents): array;
    public function createLabel(Order $order): ShippingLabel;          // trackingCode, labelUrl
    public function track(string $trackingCode): array;                // TrackingEvent[]
    public function createReverseLabel(ReturnRequest $return): ShippingLabel; // logística reversa
}
```
Seleção por `SHIPPING_PROVIDER=melhorenvio|correios`. HTTP com o client do Laravel (`Http::`), timeout 5 s,
1 retentativa.

### Regras
- CEP de origem: `SHIPPING_ORIGIN_CEP`.
- **Embalagem** (`PackageBuilder`): cada par usa peso e dimensões do `variant` (caixa do tênis); vários itens
  são empilhados até o limite dos Correios e, acima disso, divididos em volumes. Testado com Pest.
- Valor declarado = subtotal dos itens.
- Prazo exibido = prazo dos Correios + `handling_days` (separação, padrão 1 dia útil).
- Ajuste opcional `shipping_extra_cents` ou % (embalagem).
- **Frete grátis:** se `subtotal − desconto ≥ free_shipping_min_cents`, o PAC sai por R$ 0,00 (SEDEX continua
  pago); restrição opcional por UF. Cupom `free_shipping` zera o PAC.
- Cache de cotação (CEP + hash dos pacotes) por 1 h em Redis.
- **Falha da API:** usa **tabela de contingência por UF** (painel) e marca `orders.shipping_fallback = true`.
- Exibição: "PAC — R$ 24,90 — até 7 dias úteis" · "SEDEX — R$ 39,90 — até 3 dias úteis" · "Grátis".
- Aparece no produto, no carrinho e no checkout. **Sempre recalculado no servidor** ao criar o pedido.

---

## 5.2 Checkout (layout próprio, sem menu e sem botão de WhatsApp)
1. **Identificação:** login/cadastro (carrinho preservado); completa CPF e celular se faltarem.
2. **Entrega:** endereço salvo ou novo (CEP automático); escolha de PAC ou SEDEX.
3. **Pagamento:** ver `04-pagamentos.md`. Resumo sempre visível, total mudando com o desconto Pix.
4. **Confirmação:** número do pedido, resumo, instruções (QR Pix / boleto), botão "Acompanhar pedido".

Indicador de etapas, voltar sem perder dados, validação em linha, erros em português claro, tudo
funcionando em telas de 360 px.

---

## 5.3 Ciclo de vida do pedido
```
pending_payment ──pago──► paid ──► preparing ──etiqueta──► shipped ──► delivered
      │                    │            │                                 │
      └─expirou/recusado─► canceled ◄───┘ (admin, com estorno)            └─troca/devolução─► refunded / partially_refunded
```
| Transição | Gatilho | Efeito |
|---|---|---|
| → paid | webhook aprovado | baixa estoque, e-mail, nota fiscal (se ativa), entra na fila de separação |
| → preparing | painel: "Separar" | — |
| → shipped | painel: gerar etiqueta / informar rastreio | e-mail com código e link de rastreio |
| → delivered | job de rastreio detecta entrega (ou painel) | e-mail; convite de avaliação 7 dias depois |
| → canceled | expiração, recusa ou painel | libera reserva / estorna se pago; cancela nota se emitida |

- **Job de rastreio** a cada 6 h para pedidos `shipped`; grava `tracking_events`.
- Toda mudança grava `order_events` (com o usuário do painel que fez) e dispara o e-mail correspondente.

## 5.4 Estoque
- Reserva, baixa e liberação atômicas (ver `02-arquitetura.md`). Todo ajuste gera `stock_movements`.
- Alerta no painel quando disponível ≤ `low_stock_threshold` (padrão 2).
- Estoque voltou de 0 para > 0 → Job `NotifyStockAlerts` envia os "avise-me".

## 5.5 Trocas e devoluções (pela área do cliente, com etiqueta dos Correios)
- **Arrependimento:** 7 dias corridos após o recebimento, reembolso integral incluindo frete (CDC art. 49);
  etiqueta reversa paga pela loja.
- **Troca de tamanho/cor:** prazo definido pelo cliente (sugestão 30 dias); primeira troca grátis (configurável).
- **Defeito:** 90 dias (CDC art. 26).
- Fluxo:
  1. Cliente em "Minha conta → Pedido → Solicitar troca/devolução" escolhe itens, motivo, tipo e (troca) novo
     tamanho/cor — o novo tamanho fica **reservado**.
  2. Aprovação automática dentro do prazo de arrependimento; demais casos vão para o painel (Atendimento).
  3. Sistema gera **etiqueta/código de postagem reversa** (`createReverseLabel`) → e-mail e botão na área do cliente.
  4. Cliente posta na agência. Rastreio do retorno acompanhado pelo job.
  5. Estoque confere o recebimento → **devolução:** estorno automático · **troca:** novo pedido de R$ 0,00 enviado.
- E-mail a cada etapa.

## 5.6 Nota fiscal eletrônica (opcional, preparada)
O cliente ainda não confirmou o sistema. Implementar o contract e deixar **desligado por padrão**:
```php
interface InvoiceProvider
{
    public function issue(Order $order): InvoiceResult;   // número, chave, URL do DANFE/XML, status
    public function cancel(Order $order, string $reason): void;
    public function status(Order $order): InvoiceResult;
}
```
- Implementações: `NullInvoiceProvider` (padrão — permite **upload manual** de XML/PDF no painel),
  `BlingInvoiceProvider`, `TinyInvoiceProvider`. Escolha em Configurações → Nota fiscal (`INVOICE_PROVIDER`).
- Quando ativo: emitir em fila no evento `OrderPaid` (ou ao "Separar", configurável); webhook/consulta para status;
  link do DANFE no e-mail de envio e na área do cliente; reemissão manual no painel.
- Enviar produtos com NCM, origem e CFOP padrão configuráveis por categoria (campos no cadastro do produto).
- Chave de API do ERP guardada criptografada (`encrypted` cast).

## 5.7 E-mails automáticos (Markdown Mailables, enviados em fila)
| E-mail | Quando |
|---|---|
| Boas-vindas | cadastro |
| Verificação de e-mail / Recuperação de senha | cadastro / pedido do usuário |
| **Pedido recebido** (com QR Pix ou boleto) | pedido criado |
| Lembrete de Pix / boleto pendente | 20 min (Pix) / 1 dia antes do vencimento (boleto) |
| **Pagamento aprovado** | webhook aprovado |
| Pagamento recusado / pedido cancelado | recusa, expiração ou cancelamento |
| **Pedido enviado** (código + link de rastreio + nota fiscal) | etiqueta gerada |
| Pedido entregue | rastreio detecta entrega |
| Convite para avaliar | 7 dias após entrega |
| Estorno realizado | estorno |
| Troca/devolução — recebida, aprovada (com etiqueta), produto recebido, concluída | cada etapa |
| **Produto voltou ao estoque** ("avise-me") | reposição |
| **Carrinho abandonado** | 1 h e 24 h após inatividade, só com opt-in de marketing; para quando comprar |
| Alertas internos (lojista) | novo pedido pago, chargeback, falha de webhook/fila, estoque baixo |

Todos com a identidade da marca, versão texto, rodapé com CNPJ e link de descadastro nos de marketing.
Domínio de envio com SPF, DKIM e DMARC. Textos editáveis em `lang/pt_BR/emails.php`.
