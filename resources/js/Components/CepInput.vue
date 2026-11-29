<script setup>
import { maskCep } from '@/masks';
import { Loader2 } from 'lucide-vue-next';
import { ref, watch } from 'vue';

// CEP field: mask 00000-000, looks the address up after 8 digits (docs/03 §3.8).
const props = defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, default: 'cep' },
    error: { type: String, default: null },
});
const emit = defineEmits(['update:modelValue', 'found', 'failed']);

const loading = ref(false);
const message = ref(null);
let lastLookup = null;

async function lookup(digits) {
    if (digits === lastLookup) return;
    lastLookup = digits;
    loading.value = true;
    message.value = null;
    try {
        const response = await fetch(`/cep/${digits}`, { headers: { Accept: 'application/json' } });
        const body = await response.json().catch(() => ({}));
        if (response.ok) {
            emit('found', body);
        } else {
            message.value = body.message ?? 'Não foi possível consultar o CEP.';
            emit('failed', { notFound: response.status === 404 });
        }
    } catch {
        message.value = 'Sem conexão. Preencha o endereço manualmente.';
        emit('failed', { notFound: false });
    } finally {
        loading.value = false;
    }
}

function onInput(event) {
    const masked = maskCep(event.target.value);
    emit('update:modelValue', masked);
}

watch(
    () => props.modelValue,
    (value) => {
        const digits = String(value ?? '').replace(/\D/g, '');
        if (digits.length === 8) lookup(digits);
        else lastLookup = null;
    },
);
</script>

<template>
    <div>
        <label :for="id" class="block text-sm font-medium text-ink">CEP</label>
        <div class="relative mt-1">
            <input
                :id="id"
                :value="modelValue"
                type="text"
                inputmode="numeric"
                autocomplete="postal-code"
                placeholder="00000-000"
                maxlength="9"
                class="block w-full rounded border-line focus:border-brand focus:ring-brand"
                :aria-invalid="!!(error || message)"
                :aria-describedby="`${id}-help`"
                @input="onInput"
            />
            <Loader2 v-if="loading" class="absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 animate-spin text-ink-muted" aria-hidden="true" />
        </div>
        <p :id="`${id}-help`" class="mt-1 text-sm" aria-live="polite">
            <span v-if="error || message" class="text-danger">{{ error ?? message }}</span>
            <a
                href="https://buscacepinter.correios.com.br/app/endereco/index.php"
                target="_blank"
                rel="noopener"
                class="ml-1 font-medium text-brand underline"
            >Não sei meu CEP</a>
        </p>
    </div>
</template>
