<script setup>
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

// Structured data for Google (docs/03 §3.12). "<" is escaped so data can never close the script tag.
const props = defineProps({
    data: { type: Object, required: true },
    id: { type: String, required: true },
});

const json = computed(() => JSON.stringify({ '@context': 'https://schema.org', ...props.data }).replace(/</g, '\\u003c'));
</script>

<template>
    <Head>
        <component :is="'script'" type="application/ld+json" :head-key="`ld-${id}`">{{ json }}</component>
    </Head>
</template>
