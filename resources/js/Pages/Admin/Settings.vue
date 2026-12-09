<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ groups: Object });
const form = useForm(Object.fromEntries(Object.values(props.groups).flat().map((f) => [f.key, f.value])));
const save = () => form.put('/admin/configuracoes', { preserveScroll: true });
</script>

<template>
    <Head title="Configurações" />

    <AdminLayout title="Configurações">
        <form class="space-y-4" @submit.prevent="save">
            <Panel v-for="(fields, group) in groups" :key="group" :title="group">
                <div class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <label v-for="f in fields" :key="f.key">
                        {{ f.label }}
                        <input v-if="f.kind === 'states'" v-model="form[f.key]" placeholder="SP, RJ" class="mt-1 w-full rounded border-line uppercase" />
                        <input v-else-if="f.kind === 'bool'" v-model="form[f.key]" type="checkbox" class="ml-2 rounded border-line" />
                        <input v-else-if="f.kind === 'text'" v-model="form[f.key]" type="text" class="mt-1 w-full rounded border-line" />
                        <input v-else v-model="form[f.key]" type="number" :step="f.kind === 'money' ? '0.01' : '1'" min="0" required class="mt-1 w-full rounded border-line" />
                        <InputError :message="form.errors[f.key]" />
                    </label>
                </div>
            </Panel>
            <p class="text-sm text-ink-muted">Dados da empresa, SAC, redes sociais e chaves de API ficam no arquivo <code>.env</code> do servidor.</p>
            <button type="submit" :disabled="form.processing" class="min-h-10 rounded bg-brand px-6 font-semibold text-brand-contrast">Salvar configurações</button>
        </form>
    </AdminLayout>
</template>
