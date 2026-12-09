<x-mail::message>
@switch($kind)
@case('received')
# Recebemos seu pedido #{{ $order->number }}

@if ($payment?->method === \App\Enums\PaymentMethod::Pix)
Pague **{{ $total }}** com Pix até **{{ $payment->expires_at?->setTimezone('America/Sao_Paulo')->format('H:i') }}** usando o código copia e cola:

<x-mail::panel>
{{ $payment->pix_qr_code }}
</x-mail::panel>
@elseif ($payment?->method === \App\Enums\PaymentMethod::Boleto)
Seu boleto de **{{ $total }}** vence em **{{ $payment->expires_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y') }}**. A confirmação leva até 3 dias úteis.

<x-mail::button :url="$payment->boleto_url">
Abrir boleto
</x-mail::button>

Linha digitável: {{ $payment->boleto_barcode }}
@else
Seu pagamento de **{{ $total }}** está em análise. Avisamos assim que for aprovado.
@endif
@break

@case('declined')
# O pagamento não foi aprovado

O pagamento do pedido **#{{ $order->number }}** foi recusado. Seus itens continuam reservados por alguns minutos: tente outro cartão ou pague com Pix ou boleto.

<x-mail::button :url="$payUrl">
Tentar de novo
</x-mail::button>
@break

@case('pix_reminder')
# Seu Pix expira em breve

Ainda não recebemos o Pix de **{{ $total }}** do pedido **#{{ $order->number }}**. Ele expira às **{{ $payment?->expires_at?->setTimezone('America/Sao_Paulo')->format('H:i') }}**.

<x-mail::button :url="$payUrl">
Ver QR code
</x-mail::button>
@break

@case('boleto_reminder')
# Seu boleto vence amanhã

O boleto de **{{ $total }}** do pedido **#{{ $order->number }}** vence em **{{ $payment?->expires_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y') }}**.

<x-mail::button :url="$payment?->boleto_url ?? $payUrl">
Abrir boleto
</x-mail::button>
@break

@case('paid')
# Pagamento aprovado!

Seu pedido **#{{ $order->number }}** foi confirmado e já vai para a separação. Total: **{{ $total }}**.
@break

@case('canceled')
# Pedido #{{ $order->number }} cancelado

O pagamento não foi concluído a tempo, então cancelamos o pedido e liberamos os itens. Se ainda quiser os produtos, é só fazer um novo pedido.
@break

@case('shipped')
# Seu pedido saiu para entrega!

O pedido **#{{ $order->number }}** foi enviado pelos Correios ({{ $order->shipping_service->label() }}). Código de rastreio: **{{ $order->tracking_code }}**.

<x-mail::button :url="$trackingUrl ?? $orderUrl">
Rastrear pedido
</x-mail::button>
@if ($order->invoice_url)
[Baixar a nota fiscal]({{ $order->invoice_url }})
@endif
@break

@case('delivered')
# Pedido entregue

O pedido **#{{ $order->number }}** foi entregue. Esperamos que você curta muito os seus tênis!

Se precisar trocar ou devolver, é só pedir pela sua conta.
@break

@case('review_invite')
# O que você achou?

Faz uma semana que o pedido **#{{ $order->number }}** chegou. Conte para outros clientes como foi o tamanho e o conforto: sua avaliação ajuda muito.

<x-mail::button :url="$reviewsUrl">
Avaliar meus tênis
</x-mail::button>
@break

@case('refunded')
# Estorno realizado

Estornamos **{{ $total }}** do pedido **#{{ $order->number }}**. No cartão, o valor aparece na fatura em até 2 ciclos; no Pix, volta para a conta de origem.
@break
@endswitch

@if (! in_array($kind, ['declined', 'pix_reminder', 'boleto_reminder', 'review_invite'], true))
<x-mail::button :url="$orderUrl">
Ver pedido
</x-mail::button>
@endif

Equipe {{ config('brand.name') }}
</x-mail::message>
