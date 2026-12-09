<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ period: String, from: String, to: String, sales: Object, alerts: Array });

const from = ref(props.from);
const to = ref(props.to);
const go = (period) => router.get('/admin', period === 'custom' ? { period, from: from.value, to: to.value } : { period }, { preserveState: true });
const max = computed(() => Math.max(1, ...(props.sales?.daily ?? []).map((d) => d.cents)));
const periods = [
    { id: 'today', label: 'Hoje' },
    { id: '7', label: '7 dias' },
    { id: '30', label: '30 dias' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AdminLayout title="Dashboard">
        <div class="flex flex-wrap items-end gap-2">
            <button
                v-for="p in periods"
                :key="p.id"
                type="button"
                class="min-h-10 rounded border px-3 text-sm font-medium"
                :class="period === p.id ? 'border-brand bg-brand text-brand-contrast' : 'bg-bg'"
                @click="go(p.id)"
            >
                {{ p.label }}
            </button>
            <label class="text-sm">De <input v-model="from" type="date" class="ml-1 rounded border-line text-sm" /></label>
            <label class="text-sm">até <input v-model="to" type="date" class="ml-1 rounded border-line text-sm" /></label>
            <button type="button" class="min-h-10 rounded border bg-bg px-3 text-sm font-medium" @click="go('custom')">Aplicar</button>
        </div>

        <div v-if="alerts.length" class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            <Link v-for="alert in alerts" :key="alert.label" :href="alert.href" class="flex items-center justify-between rounded-lg border border-warning bg-bg p-3 text-sm hover:shadow-card">
                <span>{{ alert.label }}</span>
                <strong class="tabular-nums">{{ alert.count }}</strong>
            </Link>
        </div>

        <template v-if="sales">
            <dl class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg border bg-bg p-4"><dt class="text-sm text-ink-muted">Faturamento</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ sales.revenue }}</dd></div>
                <div class="rounded-lg border bg-bg p-4"><dt class="text-sm text-ink-muted">Pedidos</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ sales.orders }}</dd></div>
                <div class="rounded-lg border bg-bg p-4"><dt class="text-sm text-ink-muted">Ticket médio</dt><dd class="mt-1 text-2xl font-bold tabular-nums">{{ sales.ticket }}</dd></div>
            </dl>

            <div class="mt-4 grid gap-4 lg:grid-cols-3">
                <Panel title="Vendas por dia" class="lg:col-span-2">
                    <ul v-if="sales.daily.length" class="space-y-1">
                        <li v-for="day in sales.daily" :key="day.day" class="grid grid-cols-[3.5rem_1fr_7rem] items-center gap-2 text-sm">
                            <span class="tabular-nums text-ink-muted">{{ day.day }}</span>
                            <span class="h-3 rounded bg-brand" :style="{ width: `${(day.cents / max) * 100}%` }" aria-hidden="true" />
                            <span class="text-right tabular-nums">{{ day.total }} · {{ day.orders }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-ink-muted">Sem vendas no período.</p>
                </Panel>
                <Panel title="Meios de pagamento">
                    <ul class="space-y-1 text-sm">
                        <li v-for="m in sales.methods" :key="m.method" class="flex justify-between"><span>{{ m.method }}</span><span class="tabular-nums">{{ m.percent }}%</span></li>
                        <li v-if="!sales.methods.length" class="text-ink-muted">—</li>
                    </ul>
                </Panel>
            </div>

            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <Panel v-for="(list, title) in { 'Top produtos': sales.topProducts, 'Top marcas': sales.topBrands, 'Top tamanhos': sales.topSizes }" :key="title" :title="title">
                    <ol class="space-y-1 text-sm">
                        <li v-for="row in list" :key="row.name" class="flex justify-between gap-2"><span class="truncate">{{ row.name }}</span><span class="tabular-nums">{{ row.qty }}</span></li>
                        <li v-if="!list.length" class="text-ink-muted">—</li>
                    </ol>
                </Panel>
            </div>
        </template>
        <p v-else-if="!alerts.length" class="mt-6 text-sm text-ink-muted">Nada pendente por aqui.</p>
    </AdminLayout>
</template>