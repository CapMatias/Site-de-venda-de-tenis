<script setup>
import ProductCard from '@/Components/Store/ProductCard.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ products: Array });
</script>

<template>
    <Head title="Favoritos" />

    <AccountLayout title="Favoritos">
        <ul v-if="products.length" class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
            <li v-for="product in products" :key="product.id"><ProductCard :product="product" /></li>
        </ul>
        <div v-else class="rounded-lg bg-surface p-8 text-center">
            <p class="font-semibold">Sua lista de favoritos está vazia</p>
            <p class="mt-1 text-sm text-ink-muted">Toque no coração dos tênis que você gostar para salvá-los aqui.</p>
            <Link href="/ofertas" class="mt-4 inline-flex min-h-11 items-center rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover">Ver ofertas</Link>
        </div>
    </AccountLayout>
</template>
