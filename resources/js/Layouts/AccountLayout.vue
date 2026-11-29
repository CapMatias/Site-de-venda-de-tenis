<script setup>
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    title: { type: String, default: 'Minha conta' },
});

const page = usePage();

// Account pages are built in Phases 2 and 5; links are listed here so the layout is final.
const links = [
    { label: 'Início', href: '/conta' },
    { label: 'Pedidos', href: '/conta/pedidos' },
    { label: 'Meus dados', href: '/conta/dados' },
    { label: 'Endereços', href: '/conta/enderecos' },
    { label: 'Favoritos', href: '/favoritos' },
    { label: 'Trocas e devoluções', href: '/conta/trocas' },
    { label: 'Minhas avaliações', href: '/conta/avaliacoes' },
];

const currentPath = computed(() => page.url.split('?')[0]);
</script>

<template>
    <StoreLayout>
        <div class="container-store py-6 sm:py-10">
            <h1 class="font-display text-2xl font-bold sm:text-3xl">{{ title }}</h1>

            <div class="mt-6 grid gap-6 lg:grid-cols-[240px_1fr] lg:gap-10">
                <nav aria-label="Minha conta" class="-mx-4 overflow-x-auto px-4 lg:mx-0 lg:px-0">
                    <ul class="flex gap-2 lg:flex-col lg:gap-1">
                        <li v-for="link in links" :key="link.href" class="shrink-0">
                            <Link
                                :href="link.href"
                                class="flex min-h-11 items-center whitespace-nowrap rounded px-3 text-sm font-medium"
                                :class="currentPath === link.href ? 'bg-surface text-brand' : 'text-ink hover:bg-surface'"
                                :aria-current="currentPath === link.href ? 'page' : undefined"
                            >
                                {{ link.label }}
                            </Link>
                        </li>
                        <li class="shrink-0">
                            <Link
                                href="/logout"
                                method="post"
                                as="button"
                                class="flex min-h-11 w-full items-center whitespace-nowrap rounded px-3 text-sm font-medium text-ink-muted hover:bg-surface"
                            >
                                Sair
                            </Link>
                        </li>
                    </ul>
                </nav>

                <section>
                    <slot />
                </section>
            </div>
        </div>
    </StoreLayout>
</template>
