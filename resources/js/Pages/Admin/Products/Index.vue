<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';

const props = defineProps({ products: Object, filters: Object, brands: Array, categories: Array });
const canManage = computed(() => usePage().props.permissions.includes('products.manage'));

const f = reactive({ q: props.filters.q ?? '', brand: props.filters.brand ?? '', category: props.filters.category ?? '', status: props.filters.status ?? '' });
const apply = () => router.get('/admin/produtos', Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '')), { preserveState: true });

const selected = ref([]);
const bulk = (action) => router.post('/admin/produtos/lote', { ids: selected.value, action }, { preserveScroll: true, onSuccess: () => (selected.value = []) });

const importForm = useForm({ file: null });
const upload = () => importForm.post('/admin/produtos/importar', { forceFormData: true, preserveScroll: true, onSuccess: () => importForm.reset() });
</script>

<template>
    <Head title="Produtos" />

    <AdminLayout title="Produtos">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form class="flex flex-wrap items-end gap-2 text-sm" @submit.prevent="apply">
                <input v-model="f.q" type="search" placeholder="Nome, referência ou SKU" aria-label="Buscar" class="rounded border-line text-sm" />
                <select v-model="f.brand" aria-label="Marca" class="rounded border-line text-sm">
                    <option value="">Todas as marcas</option>
                    <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
                </select>
                <select v-model="f.category" aria-label="Categoria" class="rounded border-line text-sm">
                    <option value="">Todas as categorias</option>
                    <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <select v-model="f.status" aria-label="Status" class="rounded border-line text-sm">
                    <option value="">Todos</option>
                    <option value="active">Ativos</option>
                    <option value="inactive">Inativos</option>
                </select>
                <button type="submit" class="min-h-10 rounded border bg-bg px-3 font-medium">Filtrar</button>
            </form>
            <div v-if="canManage" class="flex flex-wrap gap-2 text-sm">
                <Link href="/admin/catalogo" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">Marcas e categorias</Link>
                <a href="/admin/produtos/exportar" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">Exportar CSV</a>
                <Link href="/admin/produtos/novo" class="inline-flex min-h-10 items-center rounded bg-brand px-4 font-semibold text-brand-contrast hover:bg-brand-hover">Novo produto</Link>
            </div>
        </div>

        <form v-if="canManage" class="mt-3 flex flex-wrap items-center gap-2 text-sm" @submit.prevent="upload">
            <label for="csv" class="font-medium">Importar preços/estoque (CSV por SKU):</label>
            <input id="csv" type="file" accept=".csv,text/csv" @input="importForm.file = $event.target.files[0]" />
            <button type="submit" :disabled="!importForm.file || importForm.processing" class="min-h-10 rounded border bg-bg px-3 font-medium disabled:opacity-50">Importar</button>
        </form>

        <div v-if="selected.length" class="mt-3 flex items-center gap-2 rounded bg-surface p-2 text-sm">
            {{ selected.length }} selecionado(s):
            <button type="button" class="min-h-10 rounded border bg-bg px-3 font-medium" @click="bulk('activate')">Ativar</button>
            <button type="button" class="min-h-10 rounded border bg-bg px-3 font-medium" @click="bulk('deactivate')">Desativar</button>
            <Link :href="`/admin/marketing?promo=${selected.join(',')}`" class="min-h-10 rounded border bg-bg px-3 py-2 font-medium">Criar promoção</Link>
        </div>

        <div class="mt-3 overflow-x-auto rounded-lg border bg-bg">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-ink-muted">
                    <tr><th v-if="canManage" class="w-10 p-2"><span class="sr-only">Selecionar</span></th><th class="p-2">Produto</th><th class="p-2">Marca</th><th class="p-2">Preço</th><th class="p-2">Estoque</th><th class="p-2">Status</th></tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="p in products.data" :key="p.id">
                        <td v-if="canManage" class="p-2"><input v-model="selected" type="checkbox" :value="p.id" :aria-label="`Selecionar ${p.name}`" class="rounded border-line" /></td>
                        <td class="p-2">
                            <div class="flex items-center gap-3">
                                <img v-if="p.image" :src="p.image" alt="" width="40" height="40" class="h-10 w-10 rounded bg-surface object-contain" />
                                <Link v-if="canManage" :href="`/admin/produtos/${p.id}`" class="font-medium hover:text-brand">{{ p.name }}</Link>
                                <a v-else :href="`/produto/${p.slug}`" target="_blank" class="font-medium hover:text-brand">{{ p.name }}</a>
                            </div>
                        </td>
                        <td class="p-2">{{ p.brand }}</td>
                        <td class="p-2 tabular-nums">{{ p.price }}</td>
                        <td class="p-2 tabular-nums" :class="{ 'text-danger': p.stock === 0 }">{{ p.stock }}</td>
                        <td class="p-2">{{ p.active ? 'Ativo' : 'Inativo' }}</td>
                    </tr>
                    <tr v-if="!products.data.length"><td colspan="6" class="p-4 text-center text-ink-muted">Nenhum produto.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="products" />
    </AdminLayout>
</template>