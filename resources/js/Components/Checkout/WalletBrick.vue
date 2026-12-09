<script setup>
import { loadMercadoPago, xsrfToken } from '@/mercadoPago';
import { onBeforeUnmount, onMounted, ref } from 'vue';

// Wallet Brick: pay with the Mercado Pago account (balance, saved cards, credit).
// The result arrives by webhook; the buyer comes back to the order page.
const props = defineProps({
    publicKey: { type: String, required: true },
    orderNumber: { type: String, required: true },
});

const loading = ref(true);
const error = ref('');
let controller = null;

onMounted(async () => {
    try {
        const response = await fetch(`/checkout/pedido/${props.orderNumber}/carteira`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'X-XSRF-TOKEN': xsrfToken() },
        });
        const body = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(body.errors?.method?.[0] ?? body.message);

        const mp = await loadMercadoPago(props.publicKey);
        controller = await mp.bricks().create('wallet', 'carteira-brick', {
            initialization: { preferenceId: body.preference_id, redirectMode: 'self' },
            callbacks: { onReady: () => (loading.value = false), onError: (e) => console.error(e) },
        });
    } catch (e) {
        error.value = e.message || 'O pagamento com a conta Mercado Pago está indisponível agora. Escolha outro meio.';
        loading.value = false;
    }
});

onBeforeUnmount(() => controller?.unmount());
</script>

<template>
    <div>
        <p v-if="error" class="text-sm text-danger" role="alert">{{ error }}</p>
        <p v-else-if="loading" class="text-sm text-ink-muted" role="status">Carregando o Mercado Pago…</p>
        <div id="carteira-brick" />
    </div>
</template>
