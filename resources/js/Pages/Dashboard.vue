<script setup>
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Heart, MapPin, Package } from 'lucide-vue-next';

defineProps({
    counts: Object,
    lastOrder: Object,
    missingCheckoutData: Boolean,
});

const page = usePage();
</script>

<template>
    <Head title="Minha conta" />

    <AccountLayout>
        <p class="text-lg font-semibold">Olá, {{ page.props.auth.user.name.split(' ')[0] }}!</p>

        <div v-if="missingCheckoutData" class="mt-4 rounded-lg border border-warning bg-bg p-4 text-sm">
            Complete seu <strong>CPF e celular</strong> para agilizar a compra.
            <Link href="/conta/dados" class="ml-1 font-semibold text-brand underline">Completar agora</Link>
        </div>

        <ul class="mt-6 grid gap-4 sm:grid-cols-3">
            <li>
                <Link href="/conta/pedidos" class="flex h-full flex-col gap-2 rounded-lg border bg-bg p-5 hover:shadow-card">
                    <Package class="h-6 w-6 text-brand" :stroke-width="1.75" />
                    <span class="font-semibold">Pedidos</span>
                    <span v-if="lastOrder" class="text-sm text-ink-muted">{{ counts.orders }} {{ counts.orders === 1 ? 'pedido' : 'pedidos' }} · último #{{ lastOrder.number }}: {{ lastOrder.status }}</span>
                    <span v-else class="text-sm text-ink-muted">Você ainda não fez pedidos.</span>
                </Link>
            </li>
            <li>
                <Link href="/conta/enderecos" class="flex h-full flex-col gap-2 rounded-lg border bg-bg p-5 hover:shadow-card">
                    <MapPin class="h-6 w-6 text-brand" :stroke-width="1.75" />
                    <span class="font-semibold">Endereços</span>
                    <span class="text-sm text-ink-muted">{{ counts.addresses }} {{ counts.addresses === 1 ? 'endereço salvo' : 'endereços salvos' }}</span>
                </Link>
            </li>
            <li>
                <Link href="/favoritos" class="flex h-full flex-col gap-2 rounded-lg border bg-bg p-5 hover:shadow-card">
                    <Heart class="h-6 w-6 text-brand" :stroke-width="1.75" />
                    <span class="font-semibold">Favoritos</span>
                    <span class="text-sm text-ink-muted">{{ counts.wishlist }} {{ counts.wishlist === 1 ? 'tênis' : 'tênis' }} na lista</span>
                </Link>
            </li>
        </ul>
    </AccountLayout>
</template>
