<script setup>
import { computed } from 'vue';

const props = defineProps({
    rating: { type: Number, default: 0 },
    count: { type: Number, default: null },
    size: { type: String, default: 'sm' }, // sm | lg
});

const label = computed(() => `${props.rating.toLocaleString('pt-BR', { maximumFractionDigits: 1 })} de 5 estrelas`);
// Text glyphs instead of 10 SVGs per card: listing pages render dozens of these.
const percent = computed(() => Math.max(0, Math.min(100, (props.rating / 5) * 100)));
</script>

<template>
    <div class="flex items-center gap-1">
        <span class="sr-only">{{ label }}</span>
        <span class="relative inline-block whitespace-nowrap leading-none tracking-tight" :class="size === 'lg' ? 'text-xl' : 'text-sm'" aria-hidden="true">
            <span class="text-line">★★★★★</span>
            <span class="absolute inset-0 overflow-hidden text-warning" :style="{ width: `${percent}%` }">★★★★★</span>
        </span>
        <span v-if="count !== null" class="text-xs text-ink-muted">({{ count }}<span class="sr-only"> avaliações</span>)</span>
    </div>
</template>
