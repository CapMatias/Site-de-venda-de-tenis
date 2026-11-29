<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';
import ProductCard from './ProductCard.vue';

defineProps({
    title: { type: String, required: true },
    url: { type: String, default: null },
    products: { type: Array, required: true },
});
</script>

<template>
    <section v-if="products.length" class="container-store py-8" :aria-label="title">
        <div class="flex items-end justify-between gap-4">
            <h2 class="font-display text-xl font-bold sm:text-2xl">{{ title }}</h2>
            <Link v-if="url" :href="url" class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand hover:underline">
                Ver todos <ChevronRight class="h-4 w-4" :stroke-width="1.75" />
            </Link>
        </div>
        <ul class="-mx-4 mt-4 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0">
            <li v-for="product in products" :key="product.id" class="w-[44%] shrink-0 snap-start sm:w-[30%] lg:w-[23%]">
                <ProductCard :product="product" />
            </li>
        </ul>
    </section>
</template>
