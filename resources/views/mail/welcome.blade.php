<x-mail::message>
# Que bom ter você aqui, {{ $firstName }}!

Sua conta na **{{ config('brand.name') }}** foi criada. Agora você pode acompanhar pedidos, salvar endereços e montar sua lista de favoritos.

- Até **10x sem juros** no cartão
- **{{ config('store.pix_discount_percent') }}% OFF** pagando no Pix
- Troca fácil pela sua conta

<x-mail::button :url="$storeUrl">
Ver os lançamentos
</x-mail::button>

Precisa de ajuda? Responda este e-mail ou fale com a gente pelo WhatsApp.

Até logo,<br>
Equipe {{ config('brand.name') }}
</x-mail::message>
