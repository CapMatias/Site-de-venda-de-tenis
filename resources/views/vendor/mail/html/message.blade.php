<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('brand.legal.company_name') }} · CNPJ {{ config('brand.legal.cnpj') }} · {{ config('brand.legal.address') }}<br>
Atendimento: {{ config('brand.contact.email') }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
