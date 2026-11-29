<script setup>
// Renders values computed by the server (App\Services\Money::present). No math here.
defineProps({
    price: { type: Object, required: true },
    size: { type: String, default: 'card' }, // card | product
});
</script>

<template>
    <div>
        <p v-if="price.list_formatted" class="text-sm text-ink-muted">
            <span class="sr-only">De</span>
            <s>{{ price.list_formatted }}</s>
        </p>
        <p class="flex flex-wrap items-center gap-2">
            <span class="sr-only">Por</span>
            <span class="price text-ink" :class="size === 'product' ? 'text-3xl' : 'text-lg'">{{ price.formatted }}</span>
            <span
                v-if="price.discount_percent && size === 'product'"
                class="rounded-sm bg-accent px-1.5 py-0.5 text-xs font-bold text-ink"
            >
                -{{ price.discount_percent }}%
            </span>
        </p>
        <p class="font-semibold text-success" :class="size === 'product' ? 'text-base' : 'text-sm'">
            {{ price.pix_formatted }} no Pix<span v-if="size === 'product'"> ({{ price.pix_percent }}% OFF)</span>
        </p>
        <p v-if="price.installments > 1" class="text-ink-muted" :class="size === 'product' ? 'text-base' : 'text-sm'">
            ou {{ price.installments }}x de {{ price.installment_formatted }} sem juros
        </p>
    </div>
</template>
