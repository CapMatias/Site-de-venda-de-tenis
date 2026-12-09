<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ returns: Object, status: String, statuses: Array });
const can = (p) => usePage().props.permissions.includes(p);
const canApprove = computed(() => can('returns.approve'));
const canReceive = computed(() => can('returns.receive'));
const canRefund = computed(() => can('orders.refund'));

const filter = (status) => router.get('/admin/trocas', { status }, { preserveState: true });
const act = (r, path, data = {}, question = null) => {
    if (question && !confirm(question)) return;
    router.post(`/admin/trocas/${r.id}/${path}`, data, { preserveScroll: true });
};
const reject = (r) => {
    const reason = prompt('Motivo da recusa (vai para o cliente):');
    if (reason) act(r, 'recusar', { reason });
};
</script>

<template>
    <Head title="Trocas e devoluções" />

    <AdminLayout title="Trocas e devoluções">
        <select :value="status" aria-label="Filtrar status" class="rounded border-line text-sm" @change="filter($event.target.value)">
            <option value="open">Em aberto</option>
            <option value="all">Todas</option>
            <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>

        <ul class="mt-3 space-y-3">
            <li v-for="r in returns.data" :key="r.id" class="rounded-lg border bg-bg p-4 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="font-semibold">
                        {{ r.type }} #{{ r.id }} · <Link :href="`/admin/pedidos/${r.order.id}`" class="text-brand underline">pedido #{{ r.order.number }}</Link> · {{ r.order.customer }}
                    </p>
                    <span class="rounded bg-surface px-2 py-1 font-medium">{{ r.status_label }}</span>
                </div>
                <p class="mt-1 text-ink-muted">{{ r.date }} · {{ r.motive }} · valor {{ r.value }}</p>
                <p class="mt-1 whitespace-pre-line">{{ r.reason }}</p>
                <ul class="mt-2 list-inside list-disc"><li v-for="line in r.items" :key="line">{{ line }}</li></ul>
                <p v-if="r.label_url" class="mt-2"><a :href="r.label_url" target="_blank" rel="noopener" class="text-brand underline">Etiqueta reversa</a><span v-if="r.reverse_code"> · {{ r.reverse_code }}</span></p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <template v-if="canApprove && r.status === 'requested'">
                        <button type="button" class="min-h-10 rounded bg-brand px-3 font-semibold text-brand-contrast" @click="act(r, 'aprovar')">Aprovar e enviar etiqueta</button>
                        <button type="button" class="min-h-10 rounded border px-3 font-medium text-danger" @click="reject(r)">Recusar</button>
                    </template>
                    <button v-if="canApprove && ['approved', 'label_issued'].includes(r.status)" type="button" class="min-h-10 rounded border px-3 font-medium" @click="act(r, 'etiqueta')">Reenviar etiqueta</button>
                    <button v-if="canReceive && ['approved', 'label_issued', 'in_transit'].includes(r.status)" type="button" class="min-h-10 rounded border px-3 font-medium" @click="act(r, 'receber', {}, 'Confirmar que os produtos chegaram? Eles voltam ao estoque.')">Confirmar recebimento</button>
                    <template v-if="canApprove && r.status === 'received'">
                        <button v-if="r.is_exchange" type="button" class="min-h-10 rounded bg-brand px-3 font-semibold text-brand-contrast" @click="act(r, 'concluir', { action: 'exchange' }, 'Criar o pedido de troca?')">Gerar pedido de troca</button>
                        <button v-if="canRefund" type="button" class="min-h-10 rounded border px-3 font-medium" @click="act(r, 'concluir', { action: 'refund' }, `Estornar ${r.value}?`)">Estornar {{ r.value }}</button>
                    </template>
                </div>
            </li>
            <li v-if="!returns.data.length" class="rounded-lg border bg-bg p-6 text-center text-ink-muted">Nenhuma solicitação.</li>
        </ul>
        <Pagination :paginator="returns" />
    </AdminLayout>
</template>