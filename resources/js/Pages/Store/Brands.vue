<script setup>
import Breadcrumbs from '@/Components/Store/Breadcrumbs.vue';
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ brands: Array, canonical: String });
</script>

<template>
    <Head title="Marcas">
        <meta head-key="description" name="description" content="Todas as marcas de tênis da loja." />
        <link head-key="canonical" rel="canonical" :href="canonical" />
    </Head>

    <StoreLayout>
        <div class="container-store py-6">
            <Breadcrumbs :items="[{ label: 'Marcas', url: '/marcas' }]" />
            <h1 class="mt-4 font-display text-2xl font-bold sm:text-3xl">Marcas</h1>
            <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                <li v-for="brand in brands" :key="brand.url">
                    <Link :href="brand.url" class="flex min-h-24 flex-col justify-center rounded-lg bg-surface p-5 transition-shadow hover:shadow-card">
                        <span class="font-display text-lg font-bold">{{ brand.name }}</span>
                        <span class="text-sm text-ink-muted">{{ brand.count }} modelos</span>
                    </Link>
                </li>
            </ul>
        </div>
    </StoreLayout>
</template>
