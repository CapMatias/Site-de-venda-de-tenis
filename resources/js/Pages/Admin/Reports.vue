<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ reports: Object, from: String, to: String });
const from = ref(props.from);
const to = ref(props.to);
const url = (key) => `/admin/relatorios/${key}?${new URLSearchParams({ from: from.value, to: to.value })}`;
</script>

<template>
    <Head title="Relatórios" />

    <AdminLayout title="Relatórios">
        <Panel title="Período">
            <div class="flex flex-wrap gap-3 text-sm">
                <label>De <input v-model="from" type="date" class="rounded border-line text-sm" /></label>
                <label>até <input v-model="to" type="date" class="rounded border-line text-sm" /></label>
            </div>
            <p class="mt-2 text-sm text-ink-muted">Os arquivos CSV abrem no Excel e no Google Planilhas (separador ";").</p>
        </Panel>

        <ul class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="(label, key) in reports" :key="key">
                <a :href="url(key)" class="flex min-h-12 items-center justify-between rounded-lg border bg-bg px-4 text-sm font-medium hover:border-brand">
                    {{ label }} <span class="text-brand">Baixar CSV</span>
                </a>
            </li>
        </ul>
    </AdminLayout>
</template>
