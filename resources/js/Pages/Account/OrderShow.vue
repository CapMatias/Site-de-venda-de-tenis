<script setup>
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    order: Object,
    payment: Object,
    payUrl: String,
    timeline: Array,
    tracking: Array,
    canReturn: Boolean,
    canReview: Boolean,
});
</script>

<template>
    <Head :title="`Pedido ${order.number}`" />

    <AccountLayout :title="`Pedido #${order.number}`">
        <p class="text-sm text-ink-muted">Feito em {{ order.date }} · <strong class="text-ink">{{ order.status_label }}</strong></p>

        <div class="mt-4 flex flex-wrap gap-2">
            <Link v-if="payUrl" :href="payUrl" class="inline-flex min-h-11 items-center rounded bg-brand px-5 font-semibold text-brand-contrast hover:bg-brand-hover">Pagar / 2ª via</Link>
            <a v-if="payment?.boleto_url" :href="payment.boleto_url" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded border px-5 font-semibold">Abrir boleto</a>
            <a v-if="order.tracking_url" :href="order.tracking_url" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded border px-5 font-semibold">Rastrear {{ order.tracking_code }}</a>
            <a v-if="order.invoice_url" :href="order.invoice_url" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center rounded border px-5 font-semibold">Nota fiscal</a>
            <Link v-if="canReturn" :href="`/conta/pedidos/${order.number}/troca`" class="inline-flex min-h-11 items-center rounded border px-5 font-semibold">Trocar ou devolver</Link>
            <Link v-if="canReview" href="/conta/avaliacoes" class="inline-flex min-h-11 items-center rounded border px-5 font-semibold">Avaliar produtos</Link>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-2">
            <section>
                <h2 class="font-display text-lg font-bold">Acompanhamento</h2>
                <ol class="mt-3 space-y-3 border-l-2 border-line pl-4">
                    <li v-for="(event, i) in timeline" :key="`t${i}`">
                        <p class="font-semibold">{{ event.status }}</p>
                        <p class="text-sm text-ink-muted">{{ event.date }}<span v-if="event.note"> · {{ event.note }}</span></p>
                    </li>
                </ol>

                <template v-if="tracking.length">
                    <h3 class="mt-6 font-semibold">Transportadora</h3>
                    <ol class="mt-3 space-y-3 border-l-2 border-line pl-4">
                        <li v-for="(event, i) in tracking" :key="`r${i}`">
                            <p class="text-sm font-medium">{{ event.description }}</p>
                            <p class="text-xs text-ink-muted">{{ event.date }}<span v-if="event.location"> · {{ event.location }}</span></p>
                        </li>
                    </ol>
                </template>
            </section>

            <section>
                <h2 class="font-display text-lg font-bold">Itens</h2>
                <ul class="mt-3 divide-y">
                    <li v-for="item in order.items" :key="item.id" class="flex gap-3 py-3">
                        <img v-if="item.image" :src="item.image" :alt="item.name" width="56" height="56" class="h-14 w-14 shrink-0 rounded bg-surface object-contain" />
                        <div class="flex-1 text-sm">
                            <p class="font-medium">{{ item.name }}</p>
                            <p class="text-ink-muted">{{ item.color }} · Tam. {{ item.size }} · {{ item.quantity }}x</p>
                        </div>
                        <p class="text-sm font-semibold tabular-nums">{{ item.total }}</p>
                    </li>
                </ul>

                <dl class="mt-3 space-y-1 border-t pt-3 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd class="tabular-nums">{{ order.totals.subtotal }}</dd></div>
                    <div v-if="order.totals.discount" class="flex justify-between text-success"><dt>Desconto</dt><dd class="tabular-nums">-{{ order.totals.discount }}</dd></div>
                    <div v-if="order.totals.pix_discount" class="flex justify-between text-success"><dt>Desconto Pix</dt><dd class="tabular-nums">-{{ order.totals.pix_discount }}</dd></div>
                    <div class="flex justify-between"><dt>Frete ({{ order.shipping.label }})</dt><dd class="tabular-nums">{{ order.shipping.price }}</dd></div>
                    <div class="flex justify-between text-base font-bold"><dt>Total</dt><dd class="tabular-nums">{{ order.totals.total }}</dd></div>
                </dl>

                <div class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <h3 class="font-semibold">Entrega</h3>
                        <p class="mt-1 text-ink-muted">
                            {{ order.address.recipient }}<br />
                            {{ order.address.street }}, {{ order.address.number }}<span v-if="order.address.complement"> - {{ order.address.complement }}</span><br />
                            {{ order.address.neighborhood }} · {{ order.address.city }}/{{ order.address.state }}<br />
                            CEP {{ order.address.cep }}
                        </p>
                    </div>
                    <div v-if="payment">
                        <h3 class="font-semibold">Pagamento</h3>
                        <p class="mt-1 text-ink-muted">
                            {{ payment.method }}<span v-if="payment.card_last4"> final {{ payment.card_last4 }}</span><span v-if="payment.installments > 1"> em {{ payment.installments }}x</span><br />
                            {{ payment.status }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </AccountLayout>
</template>
