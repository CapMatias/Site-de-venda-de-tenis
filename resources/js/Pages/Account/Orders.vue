<script setup>
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ orders: Object });
</script>

<template>
    <Head title="Pedidos" />

    <AccountLayout title="Pedidos">
        <ul v-if="orders.data.length" class="divide-y rounded-lg border">
            <li v-for="order in orders.data" :key="order.number">
                <Link :href="`/conta/pedidos/${order.number}`" class="flex items-center gap-4 p-4 hover:bg-surface">
                    <img v-if="order.image" :src="order.image" alt="" width="56" height="56" class="h-14 w-14 shrink-0 rounded bg-surface object-contain" />
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">Pedido #{{ order.number }}</p>
                        <p class="text-sm text-ink-muted">{{ order.date }} · {{ order.items }} {{ order.items === 1 ? 'item' : 'itens' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold tabular-nums">{{ order.total }}</p>
                        <p class="text-sm text-ink-muted">{{ order.status_label }}</p>
                    </div>
                </Link>
            </li>
        </ul>
        <div v-else class="rounded-lg bg-surface p-8 text-center">
            <p class="font-semibold">Você ainda não fez pedidos</p>
            <Link href="/ofertas" class="mt-4 inline-flex min-h-11 items-center rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover">Ver ofertas</Link>
        </div>

        <nav v-if="orders.prev_page_url || orders.next_page_url" class="mt-6 flex justify-between" aria-label="Paginação">
            <Link v-if="orders.prev_page_url" :href="orders.prev_page_url" class="min-h-11 rounded border px-4 py-2 text-sm">Anteriores</Link>
            <span v-else />
            <Link v-if="orders.next_page_url" :href="orders.next_page_url" class="min-h-11 rounded border px-4 py-2 text-sm">Mais antigos</Link>
        </nav>
    </AccountLayout>
</template>
