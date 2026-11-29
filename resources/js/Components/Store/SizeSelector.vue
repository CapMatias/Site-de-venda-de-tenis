<script setup>
// Size grid (docs/07): selected = 2px brand border; sold out = struck through and opens "Avise-me".
defineProps({
    sizes: { type: Array, required: true },
    modelValue: { type: Object, default: null },
    error: { type: Boolean, default: false },
});

defineEmits(['select']);
</script>

<template>
    <fieldset>
        <legend class="sr-only">Tamanho</legend>
        <div
            class="grid grid-cols-5 gap-2 rounded p-1 sm:grid-cols-6"
            :class="error ? 'ring-2 ring-danger' : ''"
            role="radiogroup"
            aria-label="Tamanhos"
        >
            <button
                v-for="s in sizes"
                :key="s.variant_id"
                type="button"
                role="radio"
                :aria-checked="modelValue?.variant_id === s.variant_id"
                :aria-label="s.available ? `Tamanho ${s.size}` : `Tamanho ${s.size}, esgotado. Avise-me quando chegar`"
                class="relative flex h-12 items-center justify-center rounded border text-base font-medium tabular-nums transition-colors"
                :class="[
                    modelValue?.variant_id === s.variant_id ? 'border-2 border-brand text-brand' : 'hover:border-ink',
                    s.available ? '' : 'bg-surface text-ink-muted line-through',
                ]"
                @click="$emit('select', s)"
            >
                {{ s.size }}
            </button>
        </div>
    </fieldset>
</template>
