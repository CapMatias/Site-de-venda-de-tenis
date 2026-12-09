<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import RichText from '@/Components/Admin/RichText.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ pages: Array, current: Object });
const form = useForm({ title: props.current.title, seo_description: props.current.seo_description ?? '', body: props.current.body });
const save = () => form.put(`/admin/paginas/${props.current.slug}`, { preserveScroll: true });
</script>

<template>
    <Head title="Páginas" />

    <AdminLayout title="Páginas institucionais">
        <div class="grid gap-4 lg:grid-cols-[16rem_1fr]">
            <nav aria-label="Páginas" class="rounded-lg border bg-bg p-2 text-sm">
                <Link
                    v-for="p in pages"
                    :key="p.slug"
                    :href="`/admin/paginas/${p.slug}`"
                    class="block rounded px-3 py-2"
                    :class="p.slug === current.slug ? 'bg-surface font-semibold text-brand' : 'hover:bg-surface'"
                    :aria-current="p.slug === current.slug ? 'page' : undefined"
                >
                    {{ p.title }}
                    <span class="block text-xs font-normal text-ink-muted">Atualizada em {{ p.updated }}</span>
                </Link>
            </nav>

            <form :key="current.slug" class="space-y-4" @submit.prevent="save">
                <Panel :title="`/${current.slug}`">
                    <template #actions>
                        <a :href="`/${current.slug}`" target="_blank" rel="noopener" class="text-sm font-medium text-brand">Ver na loja</a>
                    </template>
                    <div class="space-y-3 text-sm">
                        <label class="block">
                            Título
                            <input v-model="form.title" required maxlength="120" class="mt-1 w-full rounded border-line" />
                            <InputError :message="form.errors.title" />
                        </label>
                        <label class="block">
                            Descrição para o Google (até 160 caracteres)
                            <input v-model="form.seo_description" maxlength="160" class="mt-1 w-full rounded border-line" />
                            <InputError :message="form.errors.seo_description" />
                        </label>
                        <div>
                            <RichText v-model="form.body" label="Texto da página" class="mt-1" />
                            <InputError :message="form.errors.body" />
                        </div>
                        <p class="text-ink-muted">
                            Códigos trocados automaticamente: {loja} {empresa} {cnpj} {endereco} {email} {arrependimento} {troca} {defeito}.
                            <template v-if="current.slug === 'faq'">Na FAQ, cada título (H2) é uma pergunta.</template>
                            Políticas de privacidade, cookies e termos devem ser revisadas por um advogado.
                        </p>
                    </div>
                </Panel>
                <button type="submit" :disabled="form.processing" class="min-h-10 rounded bg-brand px-6 font-semibold text-brand-contrast">Salvar página</button>
            </form>
        </div>
    </AdminLayout>
</template>
