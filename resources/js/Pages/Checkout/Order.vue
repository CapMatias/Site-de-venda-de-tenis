<script setup>
import CardBrick from '@/Components/Checkout/CardBrick.vue';
import CheckoutSteps from '@/Components/Checkout/CheckoutSteps.vue';
import WalletBrick from '@/Components/Checkout/WalletBrick.vue';
import { track } from '@/analytics';
import CheckoutLayout from '@/Layouts/CheckoutLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Clock, Copy, Loader2, XCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

// Checkout steps 3–4 (docs/04): choose how to pay, then Pix/boleto instructions or the confirmation.
const props = defineProps({
    order: { type: Object, required: true },
    payment: { type: Object, default: null },
    canPay: { type: Boolean, required: true },
    cardAttemptsLeft: { type: Number, required: true },
    mercadoPago: { type: Object, required: true },
});

const page = usePage();
const error = computed(() => page.props.errors.method);

const paid = computed(() => props.order.status === 'paid');
const canceled = computed(() => props.order.status === 'canceled');
const waiting = computed(
    () => props.order.status === 'pending_payment' && ['pending', 'in_process', 'approved'].includes(props.payment?.status),
);

const methods = computed(() => [
    { id: 'pix', label: 'Pix', hint: `${props.order.totals.pix_total} · ${props.order.totals.pix_percent}% OFF · aprovação na hora` },
    {
        id: 'card',
        label: 'Cartão de crédito ou débito',
        hint: props.order.totals.installments > 1 ? `até ${props.order.totals.installments}x de ${props.order.totals.installment} sem juros` : props.order.totals.card_total,
    },
    { id: 'boleto', label: 'Boleto', hint: `${props.order.totals.card_total} · vence em 3 dias úteis` },
    { id: 'wallet', label: 'Conta Mercado Pago', hint: 'Saldo, cartões salvos ou crédito Mercado Pago' },
]);
const method = ref('pix');
const showOptions = ref(!waiting.value);
const total = computed(() => (waiting.value || paid.value ? props.order.totals.total : method.value === 'pix' ? props.order.totals.pix_total : props.order.totals.card_total));

const sending = ref(false);
const analytics = () => ({
    currency: 'BRL',
    value: props.order.totals.total_cents / 100,
    items: props.order.items.map((i) => ({ item_name: i.name, item_variant: `${i.color} / ${i.size}`, quantity: i.quantity })),
});
function pay(data) {
    track('add_payment_info', { ...analytics(), payment_type: data.method });
    return new Promise((resolve) => {
        router.post(`/checkout/pedido/${props.order.number}/pagamento`, data, {
            preserveScroll: true,
            onStart: () => (sending.value = true),
            onFinish: () => {
                sending.value = false;
                resolve();
            },
        });
    });
}
const payCard = (formData, additionalData) =>
    pay({
        method: additionalData?.paymentTypeId === 'debit_card' ? 'debit_card' : 'credit_card',
        token: formData.token,
        installments: formData.installments,
        payment_method_id: formData.payment_method_id,
        issuer_id: formData.issuer_id,
    });

// Pix countdown and status polling every 5 s while the payment is open (docs/04).
const now = ref(Date.now());
let clock = null;
let poll = null;
async function checkStatus() {
    const response = await fetch(`/checkout/pedido/${props.order.number}/status`, { headers: { Accept: 'application/json' } });
    if (!response.ok) return;
    const body = await response.json();
    if (body.status !== props.order.status || body.payment !== props.payment?.status) router.reload({ preserveScroll: true });
}
onMounted(() => {
    // purchase once per order, even if the confirmation page is reloaded
    watch(
        paid,
        (isPaid) => {
            const key = `purchase-${props.order.number}`;
            if (!isPaid || localStorage.getItem(key)) return;
            localStorage.setItem(key, '1');
            track('purchase', { transaction_id: props.order.number, ...analytics() });
        },
        { immediate: true },
    );
    clock = setInterval(() => (now.value = Date.now()), 1000);
    watch(
        waiting,
        (isWaiting) => {
            clearInterval(poll);
            poll = isWaiting ? setInterval(checkStatus, 5000) : null;
            if (!isWaiting) showOptions.value = true;
        },
        { immediate: true },
    );
});
onBeforeUnmount(() => {
    clearInterval(clock);
    clearInterval(poll);
});

const remaining = computed(() => {
    if (!props.payment?.expires_at) return null;
    const seconds = Math.max(0, Math.floor((new Date(props.payment.expires_at) - now.value) / 1000));
    return `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
});
const dueDate = computed(() => (props.payment?.expires_at ? new Date(props.payment.expires_at).toLocaleDateString('pt-BR') : ''));

const copied = ref('');
async function copy(text, what) {
    await navigator.clipboard.writeText(text);
    copied.value = what;
    setTimeout(() => (copied.value = ''), 2500);
}
</script>

<template>
    <Head :title="`Pedido ${order.number}`" />

    <CheckoutLayout>
        <CheckoutSteps :current="paid || waiting ? 4 : 3" />

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px] lg:items-start">
            <div class="space-y-6">
                <section v-if="paid" class="rounded-lg bg-bg p-6 text-center shadow-sm" role="status">
                    <CheckCircle2 class="mx-auto h-12 w-12 text-success" :stroke-width="1.75" aria-hidden="true" />
                    <h1 class="mt-3 font-display text-2xl font-bold">Pagamento aprovado!</h1>
                    <p class="mt-2 text-ink-muted">Pedido <strong class="text-ink">#{{ order.number }}</strong> confirmado. Enviamos os detalhes para {{ order.email }}.</p>
                    <Link :href="`/conta/pedidos/${order.number}`" class="mt-5 inline-flex min-h-12 items-center rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover">
                        Acompanhar pedido
                    </Link>
                </section>

                <section v-else-if="canceled" class="rounded-lg bg-bg p-6 text-center shadow-sm" role="status">
                    <XCircle class="mx-auto h-12 w-12 text-danger" :stroke-width="1.75" aria-hidden="true" />
                    <h1 class="mt-3 font-display text-2xl font-bold">Pedido cancelado</h1>
                    <p class="mt-2 text-ink-muted">O pagamento não foi concluído a tempo, então os itens voltaram ao estoque.</p>
                    <Link href="/" class="mt-5 inline-flex min-h-12 items-center rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover">Voltar à loja</Link>
                </section>

                <template v-else>
                    <section v-if="waiting" class="rounded-lg bg-bg p-6 shadow-sm" aria-live="polite">
                        <p class="text-sm text-ink-muted">Pedido #{{ order.number }}</p>

                        <template v-if="payment.method === 'pix' && payment.status === 'pending'">
                            <h1 class="mt-1 font-display text-2xl font-bold">Pague {{ order.totals.total }} com Pix</h1>
                            <p class="mt-1 text-sm">
                                O código expira em <strong class="tabular-nums">{{ remaining }}</strong>. Assim que o pagamento cair, esta página atualiza sozinha.
                            </p>
                            <img
                                v-if="payment.pix_qr_base64"
                                :src="`data:image/png;base64,${payment.pix_qr_base64}`"
                                alt="QR code do Pix"
                                width="220"
                                height="220"
                                class="mx-auto mt-4 h-56 w-56"
                            />
                            <label for="pix-copia-cola" class="mt-4 block text-sm font-semibold">Pix copia e cola</label>
                            <div class="mt-1 flex gap-2">
                                <input id="pix-copia-cola" :value="payment.pix_qr_code" readonly class="block w-full truncate rounded border-line bg-surface text-sm" />
                                <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded bg-brand px-4 font-semibold text-brand-contrast hover:bg-brand-hover" @click="copy(payment.pix_qr_code, 'pix')">
                                    <Copy class="h-4 w-4" :stroke-width="2" /> {{ copied === 'pix' ? 'Copiado!' : 'Copiar' }}
                                </button>
                            </div>
                        </template>

                        <template v-else-if="payment.method === 'boleto' && payment.status === 'pending'">
                            <h1 class="mt-1 font-display text-2xl font-bold">Boleto gerado</h1>
                            <p class="mt-1 text-sm">Pague {{ order.totals.total }} até {{ dueDate }}. A confirmação do banco leva até 3 dias úteis. Também enviamos o boleto por e-mail.</p>
                            <label for="linha-digitavel" class="mt-4 block text-sm font-semibold">Linha digitável</label>
                            <div class="mt-1 flex gap-2">
                                <input id="linha-digitavel" :value="payment.boleto_barcode" readonly class="block w-full truncate rounded border-line bg-surface text-sm tabular-nums" />
                                <button type="button" class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded bg-brand px-4 font-semibold text-brand-contrast hover:bg-brand-hover" @click="copy(payment.boleto_barcode, 'boleto')">
                                    <Copy class="h-4 w-4" :stroke-width="2" /> {{ copied === 'boleto' ? 'Copiado!' : 'Copiar' }}
                                </button>
                            </div>
                            <a v-if="payment.boleto_url" :href="payment.boleto_url" target="_blank" rel="noopener" class="mt-3 inline-flex min-h-11 items-center font-semibold text-brand underline">Abrir boleto (PDF)</a>
                        </template>

                        <template v-else-if="payment.status === 'in_process'">
                            <h1 class="mt-1 flex items-center gap-2 font-display text-2xl font-bold"><Clock class="h-6 w-6 text-warning" :stroke-width="1.75" /> Pagamento em análise</h1>
                            <p class="mt-1 text-sm">O Mercado Pago está analisando o pagamento, o que pode levar até 2 dias úteis. Avisamos por e-mail assim que terminar.</p>
                        </template>

                        <template v-else>
                            <h1 class="mt-1 flex items-center gap-2 font-display text-2xl font-bold"><Loader2 class="h-6 w-6 animate-spin text-brand" aria-hidden="true" /> Confirmando o pagamento…</h1>
                            <p class="mt-1 text-sm">Isso leva só alguns segundos. Esta página atualiza sozinha.</p>
                        </template>

                        <button v-if="canPay && !showOptions" type="button" class="mt-5 inline-flex min-h-11 items-center text-sm font-semibold text-brand underline" @click="showOptions = true">
                            Pagar de outro jeito
                        </button>
                    </section>

                    <section v-if="canPay && showOptions" class="rounded-lg bg-bg p-5 shadow-sm" aria-labelledby="como-pagar">
                        <h2 id="como-pagar" class="font-display text-lg font-bold">3. Como você quer pagar?</h2>
                        <p v-if="error" class="mt-3 rounded border border-danger p-3 text-sm font-medium text-danger" role="alert">{{ error }}</p>

                        <fieldset class="mt-4 space-y-2">
                            <legend class="sr-only">Meio de pagamento</legend>
                            <div v-for="option in methods" :key="option.id" class="rounded border" :class="method === option.id ? 'border-brand' : ''">
                                <label class="flex cursor-pointer items-center gap-3 p-3 text-sm">
                                    <input v-model="method" type="radio" name="meio" :value="option.id" class="text-brand focus:ring-brand" />
                                    <span><strong>{{ option.label }}</strong><span class="block text-ink-muted">{{ option.hint }}</span></span>
                                </label>

                                <div v-if="method === option.id" class="border-t p-4">
                                    <template v-if="option.id === 'pix'">
                                        <button
                                            type="button"
                                            class="flex min-h-12 w-full items-center justify-center gap-2 rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                                            :disabled="sending"
                                            @click="pay({ method: 'pix' })"
                                        >
                                            <Loader2 v-if="sending" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                            Gerar Pix de {{ order.totals.pix_total }}
                                        </button>
                                    </template>

                                    <template v-else-if="option.id === 'boleto'">
                                        <button
                                            type="button"
                                            class="flex min-h-12 w-full items-center justify-center gap-2 rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                                            :disabled="sending"
                                            @click="pay({ method: 'boleto' })"
                                        >
                                            <Loader2 v-if="sending" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                            Gerar boleto de {{ order.totals.card_total }}
                                        </button>
                                    </template>

                                    <template v-else-if="!mercadoPago.public_key">
                                        <p class="text-sm text-ink-muted">Este meio de pagamento está indisponível no momento. Escolha Pix ou boleto.</p>
                                    </template>

                                    <template v-else-if="option.id === 'card'">
                                        <p v-if="cardAttemptsLeft === 0" class="text-sm text-danger">Você atingiu o limite de tentativas com cartão neste pedido. Pague com Pix ou boleto.</p>
                                        <CardBrick
                                            v-else
                                            :public-key="mercadoPago.public_key"
                                            :amount="order.totals.card_total_cents / 100"
                                            :max-installments="order.totals.installments"
                                            :payer="mercadoPago.payer"
                                            :on-pay="payCard"
                                        />
                                    </template>

                                    <WalletBrick v-else :public-key="mercadoPago.public_key" :order-number="order.number" />
                                </div>
                            </div>
                        </fieldset>
                    </section>
                </template>
            </div>

            <aside class="space-y-4 rounded-lg bg-bg p-5 shadow-sm lg:sticky lg:top-6" aria-labelledby="resumo">
                <h2 id="resumo" class="font-display text-lg font-bold">Pedido #{{ order.number }}</h2>
                <ul class="divide-y text-sm">
                    <li v-for="item in order.items" :key="item.id" class="flex gap-3 py-2">
                        <img v-if="item.image" :src="item.image" :alt="item.name" width="56" height="56" class="h-14 w-14 shrink-0 rounded bg-surface object-contain" />
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-2 font-medium">{{ item.name }}</p>
                            <p class="text-ink-muted">{{ item.color }} · Tam. {{ item.size }} · Qtd. {{ item.quantity }}</p>
                        </div>
                        <p class="font-semibold tabular-nums">{{ item.total }}</p>
                    </li>
                </ul>
                <p class="text-sm text-ink-muted">
                    {{ order.shipping.label }} ({{ order.shipping.days === 1 ? 'até 1 dia útil' : `até ${order.shipping.days} dias úteis` }}) para
                    {{ order.address.street }}, {{ order.address.number }} · {{ order.address.city }}/{{ order.address.state }}
                </p>
                <dl class="space-y-1.5 border-t pt-3 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd class="tabular-nums">{{ order.totals.subtotal }}</dd></div>
                    <div v-if="order.totals.discount" class="flex justify-between text-success"><dt>Cupom</dt><dd class="tabular-nums">− {{ order.totals.discount }}</dd></div>
                    <div class="flex justify-between">
                        <dt>Frete</dt>
                        <dd class="tabular-nums" :class="{ 'font-semibold text-success': order.shipping.price === 'Grátis' }">{{ order.shipping.price }}</dd>
                    </div>
                    <div v-if="(waiting || paid) && order.totals.pix_discount" class="flex justify-between text-success">
                        <dt>Desconto Pix</dt><dd class="tabular-nums">− {{ order.totals.pix_discount }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 text-base font-bold"><dt>Total</dt><dd class="tabular-nums">{{ total }}</dd></div>
                </dl>
            </aside>
        </div>
    </CheckoutLayout>
</template>
