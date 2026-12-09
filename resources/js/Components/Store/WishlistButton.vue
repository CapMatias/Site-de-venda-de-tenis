<script setup>
import { track } from '@/analytics';
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Optimistic heart (docs/07). Guests are redirected to login by the server and the item is added after.
const props = defineProps({
    productId: { type: Number, required: true },
    productSlug: { type: String, required: true },
    productName: { type: String, required: true },
    size: { type: String, default: 'sm' }, // sm | lg
});

const page = usePage();
const optimistic = ref(null);
const active = computed(() => optimistic.value ?? (page.props.wishlist ?? []).includes(props.productId));

function toggle() {
    const next = !active.value;
    optimistic.value = page.props.auth.user ? next : null;
    if (next && page.props.auth.user) track('add_to_wishlist', { items: [{ item_id: props.productSlug }] });
    router.post(`/favoritos/${props.productSlug}`, {}, {
        preserveScroll: true,
        preserveState: true,
        only: ['wishlist'],
        onFinish: () => (optimistic.value = null),
    });
}
</script>

<template>
    <button
        type="button"
        class="relative z-10 inline-flex items-center justify-center rounded-full bg-bg shadow-card transition-transform active:scale-90"
        :class="size === 'lg' ? 'h-12 w-12' : 'h-9 w-9'"
        :aria-pressed="active"
        :aria-label="active ? `Remover ${productName} dos favoritos` : `Adicionar ${productName} aos favoritos`"
        @click.prevent.stop="toggle"
    >
        <Heart :class="[size === 'lg' ? 'h-6 w-6' : 'h-5 w-5', active ? 'text-danger' : 'text-ink']" :fill="active ? 'currentColor' : 'none'" :stroke-width="1.75" />
    </button>
</template>
