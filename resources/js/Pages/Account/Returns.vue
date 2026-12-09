<script setup>
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({ returns: Array });
</script>

<template>
    <Head title="Trocas e devoluções" />

    <AccountLayout title="Trocas e devoluções">
        <ul v-if="returns.length" class="space-y-4">
            <li v-for="item in returns" :key="item.id" class="rounded-lg border p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">{{ item.type }} · pedido #{{ item.order }}</p>
                    <span class="rounded bg-surface px-2 py-1 font-medium">{{ item.status_label }}</span>
                </div>
                <p class="mt-1 text-ink-muted">{{ item.date }} · {{ item.motive }}</p>
                <ul class="mt-2 list-inside list-disc">
                    <li v-for="line in item.items" :key="line">{{ line }}</li>
                </ul>
                <div v-if="item.label_url || item.reverse_code" class="mt-3 rounded bg-surface p-3">
                    <p v-if="item.reverse_code">Código de postagem: <strong class="tabular-nums">{{ item.reverse_code }}</strong></p>
                    <a v-if="item.label_url" :href="item.label_url" target="_blank" rel="noopener" class="mt-2 inline-flex min-h-11 items-center rounded bg-brand px-5 font-semibold text-brand-contrast hover:bg-brand-hover">Imprimir etiqueta</a>
                    <p class="mt-2 text-ink-muted">Leve o pacote a uma agência dos Correios ou ponto de coleta. O frete é por nossa conta.</p>
                </div>
            </li>
        </ul>
        <div v-else class="rounded-lg bg-surface p-8 text-center">
            <p class="font-semibold">Nenhuma solicitação</p>
            <p class="mt-1 text-sm text-ink-muted">Para trocar ou devolver, abra o pedido entregue em <Link href="/conta/pedidos" class="font-semibold text-brand underline">Pedidos</Link>.</p>
        </div>
    </AccountLayout>
</template>
