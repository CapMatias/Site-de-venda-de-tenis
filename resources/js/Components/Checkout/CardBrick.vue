<script setup>
import { loadMercadoPago } from '@/mercadoPago';
import { onBeforeUnmount, onMounted, ref } from 'vue';

// Mercado Pago Card Payment Brick: card number, CVV and expiry are typed inside the gateway's
// iframe and turned into a token; only the token goes to our server (docs/04, PCI SAQ A).
const props = defineProps({
    publicKey: { type: String, required: true },
    amount: { type: Number, required: true },
    maxInstallments: { type: Number, required: true },
    payer: { type: Object, required: true },
    onPay: { type: Function, required: true },
});

const loading = ref(true);
const failed = ref(false);
let controller = null;

onMounted(async () => {
    try {
        const mp = await loadMercadoPago(props.publicKey);
        controller = await mp.bricks().create('cardPayment', 'cartao-brick', {
            initialization: {
                amount: props.amount,
                payer: { email: props.payer.email, identification: { type: 'CPF', number: props.payer.cpf ?? '' } },
            },
            customization: { paymentMethods: { minInstallments: 1, maxInstallments: props.maxInstallments } },
            callbacks: {
                onReady: () => (loading.value = false),
                onSubmit: (formData, additionalData) => props.onPay(formData, additionalData),
                onError: (error) => console.error(error),
            },
        });
    } catch {
        failed.value = true;
        loading.value = false;
    }
});

onBeforeUnmount(() => controller?.unmount());
</script>

<template>
    <div>
        <p v-if="failed" class="text-sm text-danger" role="alert">Não foi possível carregar o pagamento com cartão. Recarregue a página ou escolha outro meio.</p>
        <p v-else-if="loading" class="text-sm text-ink-muted" role="status">Carregando o formulário seguro do Mercado Pago…</p>
        <div id="cartao-brick" />
    </div>
</template>
