<x-mail::message>
# Voltou ao estoque!

O **{{ $product }}** na cor **{{ $color }}**, tamanho **{{ $size }}**, está disponível de novo. Corra, porque as unidades são limitadas.

<x-mail::button :url="$url">
Ver o tênis
</x-mail::button>

Você recebeu este aviso porque pediu para ser avisado. Ele é enviado uma única vez.

Equipe {{ config('brand.name') }}
</x-mail::message>
