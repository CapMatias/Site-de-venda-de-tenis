<script setup>
import { Star } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    rating: { type: Number, default: 0 },
    count: { type: Number, default: null },
    size: { type: String, default: 'sm' }, // sm | lg
});

const fill = (i) => Math.max(0, Math.min(1, props.rating - (i - 1))) * 100;
const label = computed(() => `${props.rating.toLocaleString('pt-BR', { maximumFractionDigits: 1 })} de 5 estrelas`);
const iconClass = computed(() => (props.size === 'lg' ? 'h-5 w-5' : 'h-3.5 w-3.5'));
</script>

<template>
    <div class="flex items-center gap-1">
        <span class="sr-only">{{ label }}</span>
        <span class="flex" aria-hidden="true">
            <span v-for="i in 5" :key="i" class="relative">
                <Star :class="iconClass" class="text-line" fill="currentColor" :stroke-width="0" />
                <span class="absolute inset-0 overflow-hidden" :style="{ width: `${fill(i)}%` }">
                    <Star :class="iconClass" class="text-warning" fill="currentColor" :stroke-width="0" />
                </span>
            </span>
        </span>
        <span v-if="count !== null" class="text-xs text-ink-muted">({{ count }}<span class="sr-only"> avaliações</span>)</span>
    </div>
</template>
