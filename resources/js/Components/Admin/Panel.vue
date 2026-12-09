<script setup>
defineProps({ title: { type: String, default: '' } });
</script>

<template>
    <section class="rounded-lg border bg-bg p-4 sm:p-5">
        <div v-if="title || $slots.actions" class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">{{ title }}</h2>
            <slot name="actions" />
        </div>
        <slot />
    </section>
</template>