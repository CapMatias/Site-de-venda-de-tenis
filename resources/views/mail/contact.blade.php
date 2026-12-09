<x-mail::message>
# Mensagem pelo formulário de contato

- **Nome:** {{ $data['name'] }}
- **E-mail:** {{ $data['email'] }}
@if (! empty($data['order']))
- **Pedido:** {{ $data['order'] }}
@endif

{{ $data['message'] }}
</x-mail::message>
