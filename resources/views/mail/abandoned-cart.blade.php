<x-mail::message>
# {{ $firstName }}, seus tênis estão esperando

Você deixou estes itens no carrinho:

<x-mail::table>
| Produto | Detalhes | Valor |
|:--|:--|--:|
@foreach ($cart['items'] as $item)
| {{ $item['name'] }} | {{ $item['color'] }} · Tam. {{ $item['size'] }} · Qtd. {{ $item['quantity'] }} | {{ $item['total'] }} |
@endforeach
</x-mail::table>

Subtotal: **{{ $cart['subtotal'] }}**. Preços e estoque podem mudar até você finalizar.

<x-mail::button :url="$cartUrl">
Voltar ao carrinho
</x-mail::button>

Equipe {{ config('brand.name') }}

<x-mail::subcopy>
Não quer mais receber ofertas por e-mail? [Descadastrar]({{ $unsubscribeUrl }})
</x-mail::subcopy>
</x-mail::message>
