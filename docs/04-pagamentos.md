# 04 — Pagamentos

> **Antes de codar:** consulte a documentação atual do Mercado Pago (Checkout Transparente,
> Payment Bricks, API de pagamentos/orders e SDK PHP `mercadopago/dx-php`) via Context7 ou
> https://www.mercadopago.com.br/developers. Confirme quais carteiras (Google Pay, Apple Pay)
> estão disponíveis para a conta do cliente.

## Requisito do cliente
Aceitar **todos os meios de pagamento**, com **cartão em até 10x sem juros** e **desconto no Pix**.

| Meio | Como | Aprovação | Observações |
|---|---|---|---|
| **Pix** | QR code + copia e cola | Instantânea (webhook) | Desconto configurável (padrão 5%). Expira em 30 min. |
| **Cartão de crédito** | Card Payment Brick (tokenização no navegador) | Instantânea ou "em análise" | Visa, Master, Elo, Amex, Hipercard. Até 10x sem juros; parcela mínima configurável (ex.: R$ 30). |
| **Débito virtual** | Mesmo Brick | Instantânea | Depende do banco emissor. |
| **Boleto** | Gerado pelo gateway | 1–3 dias úteis | Vencimento em 3 dias. PDF + linha digitável. |
| **Saldo / conta Mercado Pago** | Wallet Brick | Instantânea | Saldo, cartões salvos ou crédito MP. |
| **Google Pay / Apple Pay** | Pelo gateway, se habilitado | Instantânea | Apple Pay só no Safari/iOS; exibir apenas se suportado. |

**Por que Mercado Pago:** cobre todos os meios numa integração, tem SDK PHP oficial, antifraude, webhooks,
estorno por API e tokenização que deixa a loja fora do escopo pesado do PCI-DSS. Alternativas que cabem na
mesma interface: Pagar.me, PagBank (PagSeguro), Asaas.

## Contract
```php
// app/Contracts/PaymentProvider.php
interface PaymentProvider
{
    public function createPix(Order $order, Payer $payer, int $expiresInMinutes): PixCharge;
    public function createCard(Order $order, Payer $payer, CardData $card): CardCharge; // token, installments, paymentMethodId, issuerId
    public function createBoleto(Order $order, Payer $payer, int $dueInDays): BoletoCharge;
    public function createWallet(Order $order, Payer $payer): WalletCharge;
    public function find(string $providerId): NormalizedPayment;
    public function refund(string $providerId, ?int $amountCents = null): RefundResult; // parcial se informado
    public function cancel(string $providerId): void;
    public function verifyWebhook(Request $request): bool;
}
```
Implementação: `app/Services/Providers/MercadoPagoPaymentProvider.php`, registrada no `AppServiceProvider`.
DTOs em `app/Data`. Status do gateway mapeados para o enum `PaymentStatus`.

## Fluxo da etapa Pagamento
1. Servidor **recalcula tudo** (preços, estoque, cupom, frete, desconto Pix) — nunca usa valores do navegador.
2. Action `CreateOrder` em `DB::transaction()`: cria `orders` (status `pending_payment`) e **reserva estoque**.
3. Por meio:
   - **Pix:** cria cobrança → página com QR code, copia e cola e contador; o Vue consulta
     `GET /checkout/pedido/{order}/status` a cada 5 s e vai para a confirmação quando aprovado.
   - **Cartão:** o Brick tokeniza no navegador → envia `token`, `installments`, `payment_method_id`, `issuer_id` →
     servidor cria o pagamento com **chave de idempotência** (`X-Idempotency-Key` = id do pedido + tentativa).
     `approved` → confirmação · `in_process` → "em análise" · `rejected` → mensagem amigável pelo
     `status_detail` e nova tentativa (máx. 3 por pedido).
   - **Boleto:** gera → linha digitável com botão copiar e PDF; enviado também por e-mail.
   - **Carteiras:** fluxo do Wallet Brick / botão da carteira, retorno pela mesma confirmação.
4. Evento `OrderPlaced` → e-mail "Pedido recebido" com instruções do meio escolhido.

## Parcelamento
- `settings`: `max_installments` (10), `max_installments_no_interest` (10), `min_installment_cents` (3000).
- Parcelas exibidas = `min(max_installments_no_interest, floor(total / min_installment_cents))`, mínimo 1.
- Juros do "sem juros" ficam por conta da loja — configurar na conta do Mercado Pago.
- Um único método `Money::installments(int $totalCents)` usado no card, produto, carrinho e checkout
  (o front recebe o resultado pronto). Coberto por testes Pest.

## Desconto no Pix
- `settings.pix_discount_percent` (padrão 5), aplicado sobre (subtotal − cupom), **sem** o frete; arredondar
  para baixo. Exibido em toda a loja; gravado em `orders.pix_discount_cents`.
- Trocar o meio de pagamento recalcula o total.

## Webhooks
Rota `POST /webhooks/mercadopago` (fora do CSRF, com throttle):
1. Validar assinatura (`x-signature` + `x-request-id` com `MP_WEBHOOK_SECRET`). Inválida → 401.
2. Gravar em `webhook_events` (único → duplicados ignorados), despachar Job `ProcessMercadoPagoWebhook`
   e responder **200** imediatamente.
3. No Job: **consultar o pagamento na API** (`find`) — nunca confiar só no corpo recebido.
4. Atualizar `payments` e o pedido:
   - `approved` → `paid`: baixa definitiva do estoque, evento `OrderPaid` (e-mail, nota fiscal se ativa,
     evento `purchase` server-side).
   - `rejected` / `cancelled` / `expired` → `canceled`: libera reserva, e-mail.
   - `refunded` → `refunded`; `charged_back` → alerta ao painel e e-mail ao Administrador.
5. Toda transição grava `order_events`; transições inválidas são ignoradas e registradas em log.

## Expiração e conciliação (Scheduler)
- **A cada 10 min:** pedidos `pending_payment` com Pix vencido (> 30 min) ou boleto vencido (+1 dia útil) →
  consulta o gateway; se não pago, cancela e libera estoque.
- **Diário 03:00:** conciliação das últimas 48 h entre gateway e banco; divergências no painel.

## Estornos
- Pelo painel (permissão `orders.refund`): total ou parcial → `refund` → registro em `refunds`, `order_events`,
  e-mail ao comprador. Devoluções voltam ao estoque após conferência.
- Cartão: estorno na fatura. Pix: devolvido à conta de origem. Boleto: conforme regra atual do gateway.

## Antifraude
- Enviar dados completos do comprador e itens (nome, CPF, e-mail, telefone, endereço, IP, device id do SDK).
- Rate limit de tentativas de cartão por usuário/IP. Pedidos "em análise" destacados no painel.

## Testes
- Credenciais e usuários de **teste** do Mercado Pago; cartões de teste que forçam aprovação/recusa.
- Pest (feature): criação de pedido, reserva, webhook idempotente, mapeamento de status, expiração, estorno.
- E2E: Pix aprovado (webhook simulado), cartão aprovado, cartão recusado, boleto gerado, Pix expirado.

## Variáveis
```
MP_ACCESS_TOKEN=        # servidor (secreto)
MP_PUBLIC_KEY=          # exposto ao front via Inertia shared props
MP_WEBHOOK_SECRET=
```

## Regras de segurança (repetidas de propósito)
- Número do cartão, CVV e validade **nunca** passam pelo servidor nem vão para logs.
- Valor cobrado é sempre `orders.total_cents` calculado no servidor.
- Pedido só vira `paid` por webhook validado + confirmação na API.
