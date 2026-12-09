<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({ brands: Array, categories: Array });

const brand = useForm({ id: null, name: '' });
const saveBrand = () => (brand.id ? brand.put(`/admin/marcas/${brand.id}`, opts(brand)) : brand.post('/admin/marcas', opts(brand)));
const category = useForm({ id: null, name: '', slug: '', parent_id: null, position: 0 });
const saveCategory = () => (category.id ? category.put(`/admin/categorias/${category.id}`, opts(category)) : category.post('/admin/categorias', opts(category)));
const opts = (form) => ({ preserveScroll: true, onSuccess: () => form.reset() });
const edit = (form, row) => Object.assign(form, row);
const destroy = (url, name) => confirm(`Excluir ${name}?`) && router.delete(url, { preserveScroll: true });
const parentName = (id) => props.categories.find((c) => c.id === id)?.name;
</script>

<template>
    <Head title="Marcas e categorias" />

    <AdminLayout title="Marcas e categorias">
        <div class="grid gap-4 lg:grid-cols-2">
            <Panel title="Marcas">
                <form class="mb-3 flex gap-2" @submit.prevent="saveBrand">
                    <label for="brand-name" class="sr-only">Nome da marca</label>
                    <input id="brand-name" v-model="brand.name" placeholder="Nome da marca" class="flex-1 rounded border-line" />
                    <button type="submit" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">{{ brand.id ? 'Salvar' : 'Adicionar' }}</button>
                </form>
                <InputError :message="brand.errors.name" />
                <ul class="divide-y text-sm">
                    <li v-for="b in brands" :key="b.id" class="flex items-center justify-between py-2">
                        <span>{{ b.name }} <span class="text-ink-muted">· {{ b.products_count }} produtos</span></span>
                        <span class="space-x-3">
                            <button type="button" class="min-h-10 font-medium text-brand" @click="edit(brand, { id: b.id, name: b.name })">Editar</button>
                            <button type="button" class="min-h-10 font-medium text-danger" @click="destroy(`/admin/marcas/${b.id}`, b.name)">Excluir</button>
                        </span>
                    </li>
                </ul>
            </Panel>

            <Panel title="Categorias">
                <form class="mb-3 grid grid-cols-2 gap-2" @submit.prevent="saveCategory">
                    <input v-model="category.name" placeholder="Nome" aria-label="Nome da categoria" class="rounded border-line" />
                    <input v-model="category.slug" placeholder="slug (opcional)" aria-label="Slug" class="rounded border-line" />
                    <select v-model="category.parent_id" aria-label="Categoria pai" class="rounded border-line">
                        <option :value="null">Sem categoria pai</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <input v-model.number="category.position" type="number" min="0" aria-label="Ordem no menu" placeholder="Ordem" class="rounded border-line" />
                    <button type="submit" class="col-span-2 min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">{{ category.id ? 'Salvar categoria' : 'Adicionar categoria' }}</button>
                </form>
                <InputError :message="category.errors.name || category.errors.slug" />
                <ul class="divide-y text-sm">
                    <li v-for="c in categories" :key="c.id" class="flex items-center justify-between py-2">
                        <span>{{ c.name }} <span class="text-ink-muted">· /{{ c.slug }}{{ c.parent_id ? ` · em ${parentName(c.parent_id)}` : '' }} · {{ c.products_count }} produtos</span></span>
                        <span class="space-x-3">
                            <button type="button" class="min-h-10 font-medium text-brand" @click="edit(category, { id: c.id, name: c.name, slug: c.slug, parent_id: c.parent_id, position: c.position })">Editar</button>
                            <button type="button" class="min-h-10 font-medium text-danger" @click="destroy(`/admin/categorias/${c.id}`, c.name)">Excluir</button>
                        </span>
                    </li>
                </ul>
            </Panel>
        </div>
    </AdminLayout>
</template>