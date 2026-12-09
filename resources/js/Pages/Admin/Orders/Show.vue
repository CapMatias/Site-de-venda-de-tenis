<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({ order: Object, payments: Array, events: Array, tracking: Array });
const can = (p) => usePage().props.permissions.includes(p);
const status = computed(() => props.order.status);
const opts = { preserveScroll: true };
const post = (path, data = {}, question = null) => (!question || confirm(question)) && router.post(`/admin/pedidos/${props.order.id}/${path}`, data, opts);

const trackingForm = useForm({ tracking_code: props.order.tracking_code ?? '' });
const invoiceForm = useForm({ invoice_number: props.order.invoice.invoice_number ?? '', invoice_key: props.order.invoice.invoice_key ?? '', invoice_url: props.order.invoice.invoice_url ?? '', invoice_file: null });
const noteForm = useForm({ note: '' });
const refundForm = useForm({ amount: '', reason: '' });
const cancelForm = useForm({ reason: '' });

const refundable = computed(() => props.payments.find((p) => p.refundable !== null)?.refundable);
const cancel = () => confirm(['paid', 'preparing'].includes(status.value) ? 'Cancelar e estornar o valor total? O estoque volta.' : 'Cancelar este pedido?') && cancelForm.post(`/admin/pedidos/${props.order.id}/cancelar`, opts);
const refund = () => confirm(`Estornar ${refundForm.amount ? `R$ ${refundForm.amount}` : 'o valor total disponível'}?`) && refundForm.post(`/admin/pedidos/${props.order.id}/estorno`, { ...opts, onSuccess: () => refundForm.reset() });
</script>

<template>
    <Head :title="`Pedido ${order.number}`" />

    <AdminLayout :title="`Pedido #${order.number}`">
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
            <Link href="/admin/pedidos" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">← Pedidos</Link>
            <span class="rounded bg-surface px-3 py-2 font-semibold">{{ order.status_label }}</span>
            <span class="text-ink-muted">{{ order.date }}</span>
            <a v-if="order.customer.whatsapp" :href="order.customer.whatsapp" target="_blank" rel="noopener" class="ml-auto inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">WhatsApp do cliente</a>
            <button type="button" class="min-h-10 rounded border bg-bg px-3 font-medium" @click="post('email', {}, 'Reenviar o último e-mail do pedido ao cliente?')">Reenviar e-mail</button>
        </div>

        <div class="grid gap-4 xl:grid-cols-[1fr_380px]">
            <div class="space-y-4">
                <Panel title="Itens">
                    <ul class="divide-y text-sm">
                        <li v-for="i in order.items" :key="i.id" class="flex items-center gap-3 py-2">
                            <img v-if="i.image" :src="i.image" alt="" width="48" height="48" class="h-12 w-12 rounded bg-surface object-contain" />
                            <div class="flex-1"><p class="font-medium">{{ i.name }}</p><p class="text-ink-muted">{{ i.color }} · Tam. {{ i.size }} · <span class="font-mono text-xs">{{ i.sku }}</span></p></div>
                            <p class="tabular-nums">{{ i.quantity }} × {{ i.unit }}</p>
                        </li>
                    </ul>
                    <dl class="mt-3 grid grid-cols-2 gap-1 border-t pt-3 text-sm">
                        <dt>Subtotal</dt><dd class="text-right tabular-nums">{{ order.totals.subtotal }}</dd>
                        <dt>Desconto<span v-if="order.totals.coupon"> ({{ order.totals.coupon }})</span></dt><dd class="text-right tabular-nums">-{{ order.totals.discount }}</dd>
                        <dt>Desconto Pix</dt><dd class="text-right tabular-nums">-{{ order.totals.pix_discount }}</dd>
                        <dt>Frete {{ order.shipping.label }} ({{ order.shipping.days }} dias){{ order.shipping.fallback ? ' · tabela de contingência' : '' }}</dt><dd class="text-right tabular-nums">{{ order.shipping.price }}</dd>
                        <dt class="font-bold">Total</dt><dd class="text-right font-bold tabular-nums">{{ order.totals.total }}</dd>
                    </dl>
                </Panel>

                <Panel title="Pagamentos">
                    <ul class="divide-y text-sm">
                        <li v-for="p in payments" :key="p.id" class="py-2">
                            <p class="font-medium">{{ p.method }} · {{ p.amount }} · {{ p.status }}</p>
                            <p class="text-ink-muted">Mercado Pago <span class="font-mono">{{ p.provider_id }}</span><span v-if="p.card"> · {{ p.card }}</span><span v-if="p.installments > 1"> · {{ p.installments }}x</span></p>
                            <p v-for="(r, i) in p.refunds" :key="i" class="text-danger">Estorno {{ r.amount }} em {{ r.date }} · {{ r.reason }}</p>
                        </li>
                        <li v-if="!payments.length" class="py-2 text-ink-muted">Sem pagamentos.</li>
                    </ul>
                    <form v-if="can('orders.refund') && refundable" class="mt-3 grid gap-2 border-t pt-3 sm:grid-cols-[8rem_1fr_auto]" @submit.prevent="refund">
                        <input v-model="refundForm.amount" type="number" step="0.01" min="0.01" :max="refundable" :placeholder="refundable" aria-label="Valor do estorno (vazio = total)" class="rounded border-line text-sm" />
                        <input v-model="refundForm.reason" placeholder="Motivo do estorno" aria-label="Motivo do estorno" class="rounded border-line text-sm" />
                        <button type="submit" :disabled="refundForm.processing" class="min-h-10 rounded border px-3 text-sm font-semibold text-danger">Estornar</button>
                        <InputError class="sm:col-span-3" :message="refundForm.errors.amount || refundForm.errors.reason" />
                    </form>
                </Panel>

                <Panel title="Linha do tempo">
                    <ol class="space-y-2 text-sm">
                        <li v-for="(e, i) in events" :key="i" :class="{ 'rounded bg-surface p-2': e.internal }">
                            <p><span class="font-medium">{{ e.status }}</span> · <span class="text-ink-muted">{{ e.date }}{{ e.user ? ` · ${e.user}` : '' }}{{ e.internal ? ' · interno' : '' }}</span></p>
                            <p v-if="e.note">{{ e.note }}</p>
                        </li>
                    </ol>
                    <form class="mt-3 flex gap-2 border-t pt-3" @submit.prevent="noteForm.post(`/admin/pedidos/${order.id}/nota`, { ...opts, onSuccess: () => noteForm.reset() })">
                        <input v-model="noteForm.note" placeholder="Nota interna (o cliente não vê)" aria-label="Nota interna" class="flex-1 rounded border-line text-sm" />
                        <button type="submit" class="min-h-10 rounded border px-3 text-sm font-medium">Salvar nota</button>
                    </form>
                </Panel>
            </div>

            <div class="space-y-4">
                <Panel title="Cliente">
                    <p class="text-sm font-medium">{{ order.customer.name }}</p>
                    <p class="text-sm text-ink-muted">{{ order.customer.email }}<br />CPF {{ order.customer.cpf ?? '—' }} · {{ order.customer.phone ?? 'sem telefone' }}</p>
                    <Link v-if="can('customers.view')" :href="`/admin/clientes/${order.customer.id}`" class="mt-1 inline-block text-sm text-brand underline">Ver cliente</Link>
                    <p class="mt-3 text-sm">
                        {{ order.address.recipient }}<br />{{ order.address.street }}, {{ order.address.number }}<span v-if="order.address.complement"> - {{ order.address.complement }}</span><br />
                        {{ order.address.neighborhood }} · {{ order.address.city }}/{{ order.address.state }} · CEP {{ order.address.cep }}
                    </p>
                </Panel>

                <Panel v-if="can('orders.fulfill')" title="Envio">
                    <div class="flex flex-wrap gap-2">
                        <button v-if="status === 'paid'" type="button" class="min-h-10 rounded border px-3 text-sm font-medium" @click="post('separar')">Iniciar separação</button>
                        <button v-if="['paid', 'preparing'].includes(status) && !order.has_label" type="button" class="min-h-10 rounded bg-brand px-3 text-sm font-semibold text-brand-contrast" @click="post('etiqueta', {}, 'Comprar a etiqueta no Melhor Envio (debita o saldo)?')">Gerar etiqueta</button>
                        <a v-if="order.label_url" :href="order.label_url" target="_blank" rel="noopener" class="inline-flex min-h-10 items-center rounded border px-3 text-sm font-medium">Imprimir etiqueta</a>
                        <button v-if="status === 'shipped'" type="button" class="min-h-10 rounded border px-3 text-sm font-medium" @click="post('entregue', {}, 'Marcar como entregue?')">Marcar entregue</button>
                    </div>
                    <form class="mt-3 flex gap-2" @submit.prevent="trackingForm.post(`/admin/pedidos/${order.id}/rastreio`, opts)">
                        <input v-model="trackingForm.tracking_code" placeholder="Código de rastreio" aria-label="Código de rastreio" class="flex-1 rounded border-line text-sm uppercase" />
                        <button type="submit" class="min-h-10 rounded border px-3 text-sm font-medium">{{ ['paid', 'preparing'].includes(status) ? 'Enviar' : 'Corrigir' }}</button>
                    </form>
                    <InputError :message="trackingForm.errors.tracking_code" />
                    <a v-if="order.tracking_url" :href="order.tracking_url" target="_blank" rel="noopener" class="mt-1 inline-block text-sm text-brand underline">Rastrear {{ order.tracking_code }}</a>
                    <ul v-if="tracking.length" class="mt-2 space-y-1 text-xs text-ink-muted">
                        <li v-for="(t, i) in tracking" :key="i">{{ t.date }} · {{ t.description }}<span v-if="t.location"> · {{ t.location }}</span></li>
                    </ul>
                </Panel>

                <Panel v-if="can('orders.fulfill')" title="Nota fiscal">
                    <form class="space-y-2" @submit.prevent="invoiceForm.post(`/admin/pedidos/${order.id}/nota-fiscal`, opts)">
                        <input v-model="invoiceForm.invoice_number" placeholder="Número" aria-label="Número da nota" class="block w-full rounded border-line text-sm" />
                        <input v-model="invoiceForm.invoice_key" placeholder="Chave de acesso (44 dígitos)" aria-label="Chave de acesso" inputmode="numeric" class="block w-full rounded border-line text-sm" />
                        <input v-model="invoiceForm.invoice_url" placeholder="Link do DANFE (https://…)" aria-label="Link do DANFE" class="block w-full rounded border-line text-sm" />
                        <label class="block text-xs text-ink-muted">
                            XML ou PDF da nota (opcional)
                            <input type="file" accept=".xml,.pdf" class="mt-1 block w-full text-sm" @change="invoiceForm.invoice_file = $event.target.files[0] ?? null" />
                        </label>
                        <a v-if="order.invoice.file" :href="order.invoice.file" class="block text-sm text-brand underline">Baixar arquivo anexado</a>
                        <InputError :message="invoiceForm.errors.invoice_number || invoiceForm.errors.invoice_key || invoiceForm.errors.invoice_url || invoiceForm.errors.invoice_file" />
                        <button type="submit" class="min-h-10 rounded border px-3 text-sm font-medium">Salvar nota</button>
                    </form>
                </Panel>

                <Panel v-if="can('orders.cancel') && ['pending_payment', 'paid', 'preparing'].includes(status)" title="Cancelar">
                    <form class="space-y-2" @submit.prevent="cancel">
                        <input v-model="cancelForm.reason" placeholder="Motivo" aria-label="Motivo do cancelamento" class="block w-full rounded border-line text-sm" />
                        <InputError :message="cancelForm.errors.reason" />
                        <button type="submit" :disabled="cancelForm.processing" class="min-h-10 rounded border px-3 text-sm font-semibold text-danger">
                            {{ status === 'pending_payment' ? 'Cancelar pedido' : 'Cancelar com estorno' }}
                        </button>
                    </form>
                </Panel>
            </div>
        </div>
    </AdminLayout>
</template>
