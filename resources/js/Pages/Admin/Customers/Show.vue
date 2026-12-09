<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ customer: Object, addresses: Array, orders: Array, consents: Array });
const canLgpd = computed(() => usePage().props.permissions.includes('customers.export_delete'));

const anonymize = () => {
    const typed = prompt('Isto apaga nome, e-mail, CPF, telefone e endereços do cliente. Os pedidos ficam (guarda fiscal). Digite ANONIMIZAR para confirmar.');
    if (typed) router.post(`/admin/clientes/${props.customer.id}/anonimizar`, { confirm: typed });
};
</script>

<template>
    <Head :title="customer.name" />

    <AdminLayout :title="customer.name">
        <div class="grid gap-4 lg:grid-cols-3">
            <Panel title="Dados" class="lg:col-span-1">
                <dl class="space-y-1 text-sm">
                    <div><dt class="inline text-ink-muted">E-mail:</dt> <dd class="inline">{{ customer.email }}</dd></div>
                    <div><dt class="inline text-ink-muted">CPF:</dt> <dd class="inline">{{ customer.cpf || '—' }}</dd></div>
                    <div><dt class="inline text-ink-muted">Celular:</dt> <dd class="inline">{{ customer.phone || '—' }}</dd></div>
                    <div><dt class="inline text-ink-muted">Cliente desde:</dt> <dd class="inline">{{ customer.since }}</dd></div>
                    <div><dt class="inline text-ink-muted">Aceita marketing:</dt> <dd class="inline">{{ customer.marketing ? 'Sim' : 'Não' }}</dd></div>
                    <div><dt class="inline text-ink-muted">Total gasto:</dt> <dd class="inline font-semibold">{{ customer.spent }}</dd></div>
                </dl>
                <div v-if="canLgpd" class="mt-4 flex flex-wrap gap-2 text-sm">
                    <a :href="`/admin/clientes/${customer.id}/exportar`" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">Exportar dados (JSON)</a>
                    <button type="button" class="min-h-10 rounded border border-danger px-3 font-medium text-danger" @click="anonymize">Anonimizar</button>
                </div>
            </Panel>

            <Panel title="Pedidos" class="lg:col-span-2">
                <ul class="divide-y text-sm">
                    <li v-for="o in orders" :key="o.id" class="flex justify-between py-2">
                        <Link :href="`/admin/pedidos/${o.id}`" class="font-medium text-brand">#{{ o.number }}</Link>
                        <span>{{ o.date }} · {{ o.status }} · {{ o.total }}</span>
                    </li>
                    <li v-if="!orders.length" class="py-2 text-ink-muted">Nenhum pedido.</li>
                </ul>
            </Panel>

            <Panel title="Endereços">
                <ul class="space-y-2 text-sm">
                    <li v-for="(a, i) in addresses" :key="i">{{ a }}</li>
                    <li v-if="!addresses.length" class="text-ink-muted">Nenhum endereço.</li>
                </ul>
            </Panel>

            <Panel title="Consentimentos (cookies)" class="lg:col-span-2">
                <ul class="divide-y text-sm">
                    <li v-for="(c, i) in consents" :key="i" class="py-2">{{ c.date }} · {{ c.categories || 'só essenciais' }} · versão {{ c.version }}</li>
                    <li v-if="!consents.length" class="py-2 text-ink-muted">Nenhum registro.</li>
                </ul>
            </Panel>
        </div>
    </AdminLayout>
</template>
