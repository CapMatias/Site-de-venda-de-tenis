<script setup>
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ variants: Object, filters: Object, reasons: Object, threshold: Number });

const q = ref(props.filters.q ?? '');
const go = (view) => router.get('/admin/estoque', { ...(q.value ? { q: q.value } : {}), ...(view ? { view } : {}) }, { preserveState: true });
const views = [
    { id: null, label: 'Todos' },
    { id: 'baixo', label: `Estoque baixo (≤ ${props.threshold})` },
    { id: 'parados', label: 'Parados há 60 dias' },
    { id: 'avise-me', label: 'Mais pedidos no avise-me' },
];

const adjusting = ref(null);
const form = useForm({ delta: '', reason: 'entrada', note: '' });
const open = (v) => {
    adjusting.value = v;
    form.reset();
    form.clearErrors();
};
const submit = () => form.post(`/admin/estoque/${adjusting.value.id}`, { preserveScroll: true, onSuccess: () => (adjusting.value = null) });

const history = ref(null);
const showHistory = async (v) => {
    history.value = { variant: v, rows: null };
    const response = await fetch(`/admin/estoque/${v.id}/historico`, { headers: { Accept: 'application/json' } });
    history.value.rows = await response.json();
};
</script>

<template>
    <Head title="Estoque" />

    <AdminLayout title="Estoque">
        <form class="flex flex-wrap gap-2 text-sm" @submit.prevent="go(filters.view)">
            <input v-model="q" type="search" placeholder="SKU ou produto" aria-label="Buscar" class="rounded border-line text-sm" />
            <button type="submit" class="min-h-10 rounded border bg-bg px-3 font-medium">Buscar</button>
        </form>
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            <button
                v-for="v in views"
                :key="v.label"
                type="button"
                class="min-h-10 rounded border px-3 font-medium"
                :class="filters.view === v.id ? 'border-brand bg-brand text-brand-contrast' : 'bg-bg'"
                @click="go(v.id)"
            >
                {{ v.label }}
            </button>
        </div>

        <div class="mt-3 overflow-x-auto rounded-lg border bg-bg">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-ink-muted">
                    <tr><th class="p-2">SKU</th><th class="p-2">Produto</th><th class="p-2">Tam.</th><th class="p-2">Estoque</th><th class="p-2">Reservado</th><th class="p-2">Disponível</th><th class="p-2">Avise-me</th><th class="p-2"></th></tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="v in variants.data" :key="v.id">
                        <td class="p-2 font-mono text-xs">{{ v.sku }}</td>
                        <td class="p-2">{{ v.product }} <span class="text-ink-muted">· {{ v.color }}</span></td>
                        <td class="p-2">{{ v.size }}</td>
                        <td class="p-2 tabular-nums">{{ v.stock }}</td>
                        <td class="p-2 tabular-nums">{{ v.reserved }}</td>
                        <td class="p-2 font-semibold tabular-nums" :class="{ 'text-danger': v.available <= threshold }">{{ v.available }}</td>
                        <td class="p-2 tabular-nums">{{ v.alerts || '—' }}</td>
                        <td class="whitespace-nowrap p-2 text-right">
                            <button type="button" class="min-h-10 px-2 font-medium text-brand" @click="open(v)">Ajustar</button>
                            <button type="button" class="min-h-10 px-2 font-medium text-brand" @click="showHistory(v)">Histórico</button>
                        </td>
                    </tr>
                    <tr v-if="!variants.data.length"><td colspan="8" class="p-4 text-center text-ink-muted">Nada por aqui.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="variants" />

        <Modal :show="!!adjusting" max-width="md" @close="adjusting = null">
            <form v-if="adjusting" class="p-5" @submit.prevent="submit">
                <h2 class="font-semibold">Ajustar {{ adjusting.sku }}</h2>
                <p class="text-sm text-ink-muted">Estoque atual: {{ adjusting.stock }}. Use número negativo para baixar.</p>
                <label for="delta" class="mt-3 block text-sm font-medium">Quantidade (+/−)</label>
                <input id="delta" v-model.number="form.delta" type="number" class="mt-1 block w-full rounded border-line" />
                <InputError :message="form.errors.delta" />
                <label for="reason" class="mt-3 block text-sm font-medium">Motivo</label>
                <select id="reason" v-model="form.reason" class="mt-1 block w-full rounded border-line">
                    <option v-for="(label, key) in reasons" :key="key" :value="key">{{ label }}</option>
                </select>
                <label for="note" class="mt-3 block text-sm font-medium">Observação</label>
                <input id="note" v-model="form.note" maxlength="120" class="mt-1 block w-full rounded border-line" />
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="min-h-10 px-3 text-sm" @click="adjusting = null">Cancelar</button>
                    <button type="submit" :disabled="form.processing" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">Salvar ajuste</button>
                </div>
            </form>
        </Modal>

        <Modal :show="!!history" max-width="lg" @close="history = null">
            <div v-if="history" class="p-5">
                <h2 class="font-semibold">Movimentações de {{ history.variant.sku }}</h2>
                <p v-if="!history.rows" class="mt-3 text-sm text-ink-muted">Carregando…</p>
                <ul v-else class="mt-3 max-h-96 divide-y overflow-y-auto text-sm">
                    <li v-for="(m, i) in history.rows" :key="i" class="flex justify-between gap-2 py-2">
                        <span>{{ m.date }} · {{ m.reason }}<span v-if="m.user"> · {{ m.user }}</span><Link v-if="m.order_id" :href="`/admin/pedidos/${m.order_id}`" class="ml-1 text-brand underline">pedido</Link></span>
                        <strong class="tabular-nums" :class="m.delta < 0 ? 'text-danger' : 'text-success'">{{ m.delta > 0 ? '+' : '' }}{{ m.delta }}</strong>
                    </li>
                    <li v-if="!history.rows.length" class="py-2 text-ink-muted">Sem movimentações.</li>
                </ul>
            </div>
        </Modal>
    </AdminLayout>
</template>