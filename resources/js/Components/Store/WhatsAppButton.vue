<script setup>
import { track } from '@/analytics';
import { usePage } from '@inertiajs/vue3';
import { MessageCircle } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

// docs/03 §3.1: message depends on the page; above the mobile "Comprar" bar on product pages.
const page = usePage();
const wa = computed(() => page.props.store?.whatsapp);

const text = computed(() => {
    const props = page.props;
    if (page.component === 'Store/Product' && props.product) {
        const slug = new URLSearchParams(page.url.split('?')[1] ?? '').get('cor');
        const color = props.product.colors.find((c) => c.slug === slug) ?? props.product.colors[0];
        return wa.value.product.replace('{nome}', props.product.name).replace('{cor}', color?.name ?? '').replace('{url}', props.canonical ?? '');
    }
    if (page.component === 'Account/OrderShow' && props.order) {
        return wa.value.order.replace('{numero}', props.order.number);
    }
    return wa.value.message;
});
const href = computed(() => `https://wa.me/${wa.value.number}?text=${encodeURIComponent(text.value)}`);
const raised = computed(() => page.component === 'Store/Product');

// Client-only (the server clock and the visitor's clock may differ during SSR).
const closed = ref(false);
onMounted(() => {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-US', { timeZone: 'America/Sao_Paulo', weekday: 'short', hour: 'numeric', hourCycle: 'h23' })
            .formatToParts(new Date())
            .map((p) => [p.type, p.value]),
    );
    const hour = Number(parts.hour);
    closed.value = ['Sat', 'Sun'].includes(parts.weekday) || hour < wa.value.start || hour >= wa.value.end;
});
</script>

<template>
    <div v-if="wa" class="fixed right-4 z-40 flex items-center gap-2 lg:bottom-6" :class="raised ? 'bottom-24' : 'bottom-4'">
        <p v-if="closed" class="rounded-lg border bg-bg px-3 py-2 text-xs font-medium shadow-card">Respondemos a partir das {{ wa.start }}h</p>
        <a
            :href="href"
            target="_blank"
            rel="noopener"
            class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-success text-white shadow-card hover:brightness-110"
            aria-label="Falar no WhatsApp"
            @click="track('contact_whatsapp', { method: 'whatsapp' })"
        >
            <MessageCircle class="h-7 w-7" :stroke-width="1.75" />
        </a>
    </div>
</template>
