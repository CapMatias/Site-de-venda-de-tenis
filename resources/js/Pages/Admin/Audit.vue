<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({ logs: Object, filters: Object, users: Array });
const f = reactive({ user: props.filters.user ?? '', action: props.filters.action ?? '', from: props.filters.from ?? '', to: props.filters.to ?? '' });
const apply = () => router.get('/admin/auditoria', Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '')), { preserveState: true });
const show = (value) => (value ? JSON.stringify(value) : '—');
</script>

<template>
    <Head title="Auditoria" />

    <AdminLayout title="Auditoria">
        <form class="flex flex-wrap items-end gap-2 text-sm" @submit.prevent="apply">
            <label>Pessoa
                <select v-model="f.user" class="ml-1 rounded border-line text-sm">
                    <option value="">Todas</option>
                    <option v-for="u in users" :key="u.id" :value="u.id">{{ u.name }}</option>
                </select>
            </label>
            <label>Ação <input v-model="f.action" placeholder="ex.: product, order.refund" class="ml-1 rounded border-line text-sm" /></label>
            <label>De <input v-model="f.from" type="date" class="ml-1 rounded border-line text-sm" /></label>
            <label>até <input v-model="f.to" type="date" class="ml-1 rounded border-line text-sm" /></label>
            <button type="submit" class="min-h-10 rounded border bg-bg px-3 font-medium">Filtrar</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-lg border bg-bg">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-ink-muted">
                    <tr><th class="p-2">Data</th><th class="p-2">Pessoa</th><th class="p-2">Ação</th><th class="p-2">Registro</th><th class="p-2">Antes</th><th class="p-2">Depois</th><th class="p-2">IP</th></tr>
                </thead>
                <tbody class="divide-y align-top">
                    <tr v-for="log in logs.data" :key="log.id">
                        <td class="whitespace-nowrap p-2 tabular-nums">{{ log.date }}</td>
                        <td class="p-2">{{ log.user }}</td>
                        <td class="p-2 font-mono text-xs">{{ log.action }}</td>
                        <td class="p-2">{{ log.subject ?? '—' }}</td>
                        <td class="max-w-xs break-all p-2 font-mono text-xs">{{ show(log.before) }}</td>
                        <td class="max-w-xs break-all p-2 font-mono text-xs">{{ show(log.after) }}</td>
                        <td class="p-2 text-xs">{{ log.ip }}</td>
                    </tr>
                    <tr v-if="!logs.data.length"><td colspan="7" class="p-4 text-center text-ink-muted">Nenhum registro.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="logs" />
    </AdminLayout>
</template>