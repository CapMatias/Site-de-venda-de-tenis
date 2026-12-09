<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({ orders: Array });
</script>

<template>
    <Head title="Lista de separação" />

    <div class="mx-auto max-w-3xl p-6 font-sans text-ink print:p-0">
        <div class="mb-4 flex items-center justify-between print:hidden">
            <Link href="/admin/pedidos" class="font-medium text-brand">← Pedidos</Link>
            <button type="button" class="min-h-11 rounded bg-brand px-5 font-semibold text-brand-contrast" onclick="window.print()">Imprimir</button>
        </div>
        <h1 class="text-xl font-bold">Lista de separação · {{ orders.length }} pedido(s)</h1>
        <p v-if="!orders.length" class="mt-4 text-ink-muted">Nenhum pedido pago aguardando separação.</p>
        <section v-for="o in orders" :key="o.number" class="mt-4 break-inside-avoid border-t pt-3">
            <h2 class="font-semibold">#{{ o.number }} · {{ o.customer }} · {{ o.service }}</h2>
            <table class="mt-2 w-full text-left text-sm">
                <thead><tr class="text-ink-muted"><th class="w-8"></th><th>SKU</th><th>Produto</th><th>Tam.</th><th class="text-right">Qtd.</th></tr></thead>
                <tbody>
                    <tr v-for="i in o.items" :key="i.sku" class="border-t">
                        <td class="py-1"><span class="inline-block h-4 w-4 border border-ink" aria-hidden="true" /></td>
                        <td class="font-mono text-xs">{{ i.sku }}</td>
                        <td>{{ i.name }} · {{ i.color }}</td>
                        <td class="font-semibold">{{ i.size }}</td>
                        <td class="text-right font-semibold">{{ i.quantity }}</td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>