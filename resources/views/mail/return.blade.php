<x-mail::message>
@if ($kind === 'rejected')
# Solicitação não aprovada

Analisamos sua solicitação de **{{ mb_strtolower($return->type->label()) }}** do pedido **#{{ $order->number }}** e não pudemos aprová-la.

{{ \Illuminate\Support\Str::after((string) $return->reason, 'Recusa: ') }}

Se tiver dúvidas, responda este e-mail ou fale com o SAC.
@elseif ($kind === 'completed')
# Solicitação concluída

@if ($return->new_order_id)
Recebemos os produtos do pedido **#{{ $order->number }}** e já separamos a troca. Você recebe o código de rastreio quando ela for enviada.
@else
Recebemos os produtos do pedido **#{{ $order->number }}** e solicitamos o estorno ao Mercado Pago. No cartão, o valor aparece em até 2 faturas; no Pix, em até 1 dia útil.
@endif
@elseif ($kind === 'requested')
# Recebemos sua solicitação

Sua solicitação de **{{ mb_strtolower($return->type->label()) }}** do pedido **#{{ $order->number }}** foi registrada. Avisamos por e-mail a cada etapa.
@else
# Solicitação aprovada

@if ($return->reverse_label_url)
Sua **{{ mb_strtolower($return->type->label()) }}** do pedido **#{{ $order->number }}** foi aprovada. Imprima a etiqueta, cole na caixa e leve a uma agência dos Correios. O frete é por nossa conta.

<x-mail::button :url="$return->reverse_label_url">
Baixar etiqueta
</x-mail::button>

@if ($return->reverse_code)
Código de postagem: **{{ $return->reverse_code }}**
@endif
@else
Sua **{{ mb_strtolower($return->type->label()) }}** do pedido **#{{ $order->number }}** foi aprovada. Enviaremos a etiqueta de postagem em até 1 dia útil.
@endif
@endif

<x-mail::button :url="$returnsUrl">
Acompanhar
</x-mail::button>

Equipe {{ config('brand.name') }}
</x-mail::message>
