<script setup>
// Color thumbnails: product photo when available, hex circle otherwise. Name shown as tooltip.
defineProps({
    colors: { type: Array, required: true },
    modelValue: { type: String, required: true },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Cores">
        <button
            v-for="color in colors"
            :key="color.slug"
            type="button"
            role="radio"
            :aria-checked="modelValue === color.slug"
            :aria-label="`${color.name}${color.in_stock ? '' : ' (esgotada)'}`"
            :title="color.name"
            class="relative h-16 w-16 overflow-hidden rounded border-2 bg-surface"
            :class="modelValue === color.slug ? 'border-brand' : 'border-transparent hover:border-line'"
            @click="$emit('update:modelValue', color.slug)"
        >
            <img v-if="color.images[0]" :src="color.images[0].url" alt="" width="64" height="64" class="h-full w-full object-cover" :class="color.in_stock ? '' : 'opacity-40'" />
            <span v-else class="absolute inset-2 rounded-full" :style="{ backgroundColor: color.hex }" />
        </button>
    </div>
</template>
