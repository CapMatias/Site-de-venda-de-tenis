<script setup>
import JsonLd from '@/Components/JsonLd.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    items: { type: Array, required: true }, // [{ label, url }] without "Início"
});

const page = usePage();
const origin = computed(() => new URL(page.props.ziggy.location).origin);
const all = computed(() => [{ label: 'Início', url: '/' }, ...props.items]);

const ld = computed(() => ({
    '@type': 'BreadcrumbList',
    itemListElement: all.value.map((item, i) => ({
        '@type': 'ListItem',
        position: i + 1,
        name: item.label,
        item: origin.value + item.url,
    })),
}));
</script>

<template>
    <nav aria-label="Você está em" class="text-sm text-ink-muted">
        <ol class="flex flex-wrap items-center gap-1">
            <li v-for="(item, i) in all" :key="item.url + i" class="flex items-center gap-1">
                <ChevronRight v-if="i > 0" class="h-3.5 w-3.5" :stroke-width="1.75" aria-hidden="true" />
                <Link v-if="i < all.length - 1" :href="item.url" class="hover:text-brand">{{ item.label }}</Link>
                <span v-else aria-current="page" class="text-ink">{{ item.label }}</span>
            </li>
        </ol>
        <JsonLd id="breadcrumbs" :data="ld" />
    </nav>
</template>
