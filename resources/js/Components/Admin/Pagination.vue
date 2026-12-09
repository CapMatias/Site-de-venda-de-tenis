<script setup>
import { Link } from '@inertiajs/vue3';

// Laravel paginator (->paginate()->withQueryString()).
defineProps({ paginator: { type: Object, required: true } });
</script>

<template>
    <nav v-if="paginator.last_page > 1" class="mt-4 flex items-center justify-between text-sm" aria-label="Paginação">
        <p class="text-ink-muted">{{ paginator.from }}–{{ paginator.to }} de {{ paginator.total }}</p>
        <div class="flex gap-2">
            <Link v-if="paginator.prev_page_url" :href="paginator.prev_page_url" preserve-scroll class="inline-flex min-h-10 items-center rounded border bg-bg px-3">Anterior</Link>
            <Link v-if="paginator.next_page_url" :href="paginator.next_page_url" preserve-scroll class="inline-flex min-h-10 items-center rounded border bg-bg px-3">Próxima</Link>
        </div>
    </nav>
</template>