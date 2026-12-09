<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({ orders: Object, filters: Object, statuses: Array, methods: Array });
const canFulfill = computed(() => usePage().props.permissions.includes('orders.fulfill'));

const f = reactive({ q: '', status: '', method: '', uf: '', from: '', to: '', ...props.filters });
const apply = () => router.get('/admin/pedidos', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), { preserveState: true });

const selected = ref([]);
const printLabels = () => router.post('/admin/pedidos/etiquetas', { ids: selected.value });
</script>

<template>
    <Head title="Pedidos" />

    <AdminLayout title="Pedidos">
        <form class="flex flex-wrap items-end gap-2 text-sm" @submit.prevent="apply">
            <input v-model="f.q" type="search" placeholder="Número, e-mail, nome ou CPF" aria-label="Buscar" class="w-64 rounded border-line text-sm" />
            <select v-model="f.status" aria-label="Status" class="rounded border-line text-sm">
                <option value="">Todos os status</option>
                <option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <select v-model="f.method" aria-label="Pagamento" class="rounded border-line text-sm">
                <option value="">Todos os pagamentos</option>
                <option v-for="m in methods" :key="m.value" :value="m.value">{{ m.label }}</option>
            </select>
            <input v-model="f.uf" maxlength="2" placeholder="UF" aria-label="UF" class="w-16 rounded border-line text-sm uppercase" />
            <label>De <input v-model="f.from" type="date" class="rounded border-line text-sm" /></label>
            <label>até <input v-model="f.to" type="date" class="rounded border-line text-sm" /></label>
            <button type="submit" class="min-h-10 rounded border bg-bg px-3 font-medium">Filtrar</button>
            <Link v-if="canFulfill" href="/admin/pedidos/separacao" class="ml-auto inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">Lista de separação</Link>
        </form>

        <div v-if="canFulfill && selected.length" class="mt-3 flex flex-wrap items-center gap-2 rounded bg-surface p-2 text-sm">
            {{ selected.length }} selecionado(s):
            <button type="button" class="min-h-10 rounded border bg-bg px-3 font-medium" @click="printLabels">Imprimir etiquetas</button>
            <Link :href="`/admin/pedidos/separacao?ids=${selected.join(',')}`" class="min-h-10 rounded border bg-bg px-3 py-2 font-medium">Separação dos selecionados</Link>
        </div>

        <div class="mt-3 overflow-x-auto rounded-lg border bg-bg">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-ink-muted">
                    <tr>
                        <th v-if="canFulfill" class="w-10 p-2"><span class="sr-only">Selecionar</span></th>
                        <th class="p-2">Pedido</th><th class="p-2">Data</th><th class="p-2">Cliente</th><th class="p-2">Total</th><th class="p-2">Pagamento</th><th class="p-2">UF</th><th class="p-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="o in orders.data" :key="o.id">
                        <td v-if="canFulfill" class="p-2"><input v-model="selected" type="checkbox" :value="o.id" :aria-label="`Selecionar pedido ${o.number}`" class="rounded border-line" /></td>
                        <td class="p-2"><Link :href="`/admin/pedidos/${o.id}`" class="font-semibold text-brand hover:underline">#{{ o.number }}</Link></td>
                        <td class="whitespace-nowrap p-2 tabular-nums">{{ o.date }}</td>
                        <td class="p-2">{{ o.customer }}<br /><span class="text-xs text-ink-muted">{{ o.email }}</span></td>
                        <td class="p-2 tabular-nums">{{ o.total }}</td>
                        <td class="p-2">{{ o.method ?? '—' }}</td>
                        <td class="p-2">{{ o.uf }}</td>
                        <td class="p-2">{{ o.status_label }}<span v-if="o.has_label" class="ml-1 text-xs text-ink-muted">· etiqueta</span></td>
                    </tr>
                    <tr v-if="!orders.data.length"><td colspan="8" class="p-4 text-center text-ink-muted">Nenhum pedido.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="orders" />
    </AdminLayout>
</template>