<script setup>
import { maskCep } from '@/masks';
import { usePage } from '@inertiajs/vue3';
import { Loader2, Truck } from 'lucide-vue-next';
import { ref } from 'vue';

// "Calcular frete" on the product page (docs/03 §3.5). Prices and days come from the server.
const props = defineProps({
    variantId: { type: Number, default: null },
    quantity: { type: Number, default: 1 },
});

const cep = ref(maskCep(usePage().props.lastCep ?? ''));
const options = ref([]);
const error = ref('');
const loading = ref(false);

async function calculate() {
    const digits = cep.value.replace(/\D/g, '');
    error.value = '';
    if (digits.length !== 8) {
        error.value = 'Digite um CEP válido.';
        return;
    }
    loading.value = true;
    try {
        const query = new URLSearchParams({ cep: digits, variant_id: props.variantId, quantity: props.quantity });
        const response = await fetch(`/frete?${query}`, { headers: { Accept: 'application/json' } });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.message);
        options.value = body.options ?? [];
        if (!options.value.length) error.value = 'Não entregamos neste CEP.';
    } catch (e) {
        options.value = [];
        error.value = e.message || 'Não foi possível calcular o frete agora. Tente de novo.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <form class="rounded border p-4" novalidate @submit.prevent="calculate">
        <label for="frete-cep" class="flex items-center gap-2 text-sm font-semibold">
            <Truck class="h-5 w-5 text-brand" :stroke-width="1.75" aria-hidden="true" />
            Calcular frete
        </label>
        <div class="mt-2 flex gap-2">
            <input
                id="frete-cep"
                :value="cep"
                type="text"
                inputmode="numeric"
                autocomplete="postal-code"
                placeholder="00000-000"
                maxlength="9"
                class="block w-full rounded border-line focus:border-brand focus:ring-brand"
                :aria-invalid="!!error"
                aria-describedby="frete-ajuda"
                @input="cep = maskCep($event.target.value)"
            />
            <button
                type="submit"
                class="inline-flex min-h-11 shrink-0 items-center gap-2 rounded border-2 border-ink px-4 font-semibold hover:bg-surface disabled:opacity-60"
                :disabled="loading"
            >
                <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
                Calcular
            </button>
        </div>
        <p id="frete-ajuda" class="mt-1 text-sm" aria-live="polite">
            <span v-if="error" class="text-danger">{{ error }}</span>
            <a
                href="https://buscacepinter.correios.com.br/app/endereco/index.php"
                target="_blank"
                rel="noopener"
                class="ml-1 font-medium text-brand underline"
            >Não sei meu CEP</a>
        </p>
        <ul v-if="options.length" class="mt-3 space-y-2 text-sm" aria-live="polite">
            <li v-for="option in options" :key="option.service" class="flex justify-between gap-3">
                <span>
                    <strong>{{ option.label }}</strong>
                    <span class="text-ink-muted"> · até {{ option.days }} {{ option.days === 1 ? 'dia útil' : 'dias úteis' }}</span>
                </span>
                <span class="font-semibold tabular-nums" :class="{ 'text-success': option.price_cents === 0 }">{{ option.price }}</span>
            </li>
        </ul>
    </form>
</template>
