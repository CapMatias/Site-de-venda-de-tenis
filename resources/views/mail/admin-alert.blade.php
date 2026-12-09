<x-mail::message>
# {{ $title }}

@foreach ($lines as $line)
- {{ $line }}
@endforeach

Alerta automático da loja.
</x-mail::message>
