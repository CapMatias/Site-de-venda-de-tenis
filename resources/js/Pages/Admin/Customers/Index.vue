<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ customers: Object, filters: Object });
const q = ref(props.filters.q ?? '');
const search = () => router.get('/admin/clientes', q.value ? { q: q.value } : {}, { preserveState: true });
</script>

<template>
    <Head title="Clientes" />

    <AdminLayout title="Clientes">
        <form class="flex gap-2 text-sm" @submit.prevent="search">
            <input v-model="q" type="search" placeholder="Nome, e-mail ou CPF" aria-label="Buscar cliente" class="w-72 rounded border-line text-sm" />
            <button type="submit" class="min-h-10 rounded border bg-bg px-3 font-medium">Buscar</button>
        </form>

        <div class="mt-4 overflow-x-auto rounded-lg border bg-bg">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-ink-muted">
                    <tr><th class="p-3">Cliente</th><th class="p-3">Desde</th><th class="p-3 text-right">Pedidos</th><th class="p-3 text-right">Total gasto</th></tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="c in customers.data" :key="c.id">
                        <td class="p-3">
                            <Link :href="`/admin/clientes/${c.id}`" class="font-medium text-brand">{{ c.name }}</Link>
                            <div class="text-ink-muted">{{ c.email }}</div>
                        </td>
                        <td class="p-3">{{ c.since }}</td>
                        <td class="p-3 text-right">{{ c.orders }}</td>
                        <td class="p-3 text-right">{{ c.spent }}</td>
                    </tr>
                    <tr v-if="!customers.data.length"><td colspan="4" class="p-6 text-center text-ink-muted">Nenhum cliente encontrado.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="customers" />
    </AdminLayout>
</template>
