<script setup>
import CepInput from '@/Components/CepInput.vue';
import CheckoutSteps from '@/Components/Checkout/CheckoutSteps.vue';
import InputError from '@/Components/InputError.vue';
import CheckoutLayout from '@/Layouts/CheckoutLayout.vue';
import { maskCpf, maskPhone } from '@/masks';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Loader2, MapPin, Pencil, Plus } from 'lucide-vue-next';
import { track } from '@/analytics';
import { computed, onMounted, ref } from 'vue';

// Checkout steps 1–2 and review (docs/05 §5.2). Totals come computed from the server.
const props = defineProps({
    identity: { type: Object, required: true },
    addresses: { type: Array, required: true },
    addressId: { type: Number, default: null },
    summary: { type: Object, required: true },
    states: { type: Array, required: true },
});

const page = usePage();
const errors = computed(() => page.props.errors);
const inputClass = 'mt-1 block w-full rounded border-line focus:border-brand focus:ring-brand';

// 1. Identificação: CPF and mobile are required by the payment gateway.
const identityDone = computed(() => !!(props.identity.cpf && props.identity.phone));
const editingIdentity = ref(!identityDone.value);
const identityForm = useForm({ cpf: '', phone: maskPhone(props.identity.phone ?? '') });
function saveIdentity() {
    identityForm
        .transform((data) => (props.identity.cpf ? { phone: data.phone } : data))
        .patch('/checkout/identificacao', { preserveScroll: true, onSuccess: () => (editingIdentity.value = false) });
}

// 2. Entrega: saved address or a new one, then PAC or SEDEX.
const busy = ref(false);
const analytics = () => ({
    currency: 'BRL',
    value: props.summary.totals.total_cents / 100,
    items: props.summary.items.map((i) => ({ item_name: i.name, item_variant: `${i.color} / ${i.size}`, quantity: i.quantity })),
});
onMounted(() => track('begin_checkout', analytics()));
function choose(data) {
    if (data.service) track('add_shipping_info', { ...analytics(), shipping_tier: data.service });
    router.post(
        '/checkout/entrega',
        { address_id: props.addressId, service: props.summary.shipping?.selected ?? null, ...data },
        { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) },
    );
}

const addingAddress = ref(props.addresses.length === 0);
const addressForm = useForm({
    recipient: props.identity.name, cep: '', street: '', number: '', complement: '',
    neighborhood: '', city: '', state: '', ibge_code: null, is_default: props.addresses.length === 0,
});
function onCepFound(data) {
    Object.assign(addressForm, {
        street: data.street || addressForm.street,
        neighborhood: data.neighborhood || addressForm.neighborhood,
        city: data.city,
        state: data.state,
        ibge_code: data.ibge_code,
    });
    document.getElementById('numero')?.focus();
}
function saveAddress() {
    addressForm.post('/conta/enderecos', {
        preserveScroll: true,
        onSuccess: () => {
            addingAddress.value = false;
            addressForm.reset();
            const newest = Math.max(...props.addresses.map((a) => a.id));
            if (Number.isFinite(newest)) choose({ address_id: newest, service: null });
        },
    });
}

const daysText = (days) => `até ${days} ${days === 1 ? 'dia útil' : 'dias úteis'}`;

// 3. Ir para o pagamento: creates the order and reserves the stock.
const canContinue = computed(
    () => identityDone.value && !editingIdentity.value && props.addressId && props.summary.shipping?.options.length && !props.summary.has_unavailable,
);
const placing = ref(false);
const placeOrder = () =>
    router.post('/checkout/pedido', {}, { onStart: () => (placing.value = true), onFinish: () => (placing.value = false) });
</script>

<template>
    <Head title="Finalizar compra">
        <meta name="description" content="Finalize sua compra com segurança: identificação, entrega e pagamento." />
    </Head>

    <CheckoutLayout>
        <CheckoutSteps :current="identityDone && !editingIdentity ? 2 : 1" />

        <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px] lg:items-start">
            <div class="space-y-6">
                <!-- 1. Identificação -->
                <section class="rounded-lg bg-bg p-5 shadow-sm" aria-labelledby="etapa-identificacao">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="etapa-identificacao" class="font-display text-lg font-bold">1. Identificação</h2>
                        <button
                            v-if="identityDone && !editingIdentity"
                            type="button"
                            class="inline-flex min-h-11 items-center gap-1 text-sm font-semibold text-brand"
                            @click="editingIdentity = true"
                        >
                            <Pencil class="h-4 w-4" :stroke-width="1.75" /> Alterar celular
                        </button>
                    </div>
                    <p class="mt-2 text-sm">{{ identity.name }} · {{ identity.email }}</p>
                    <p v-if="identityDone && !editingIdentity" class="text-sm text-ink-muted">CPF {{ identity.cpf }} · Celular {{ maskPhone(identity.phone) }}</p>

                    <form v-else class="mt-4 grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="saveIdentity">
                        <p class="text-sm text-ink-muted sm:col-span-2">Precisamos do CPF e do celular para emitir o pagamento e a nota fiscal.</p>
                        <div v-if="!identity.cpf">
                            <label for="cpf" class="text-sm font-medium">CPF</label>
                            <input
                                id="cpf"
                                :value="identityForm.cpf"
                                type="text"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="000.000.000-00"
                                :class="inputClass"
                                :aria-invalid="!!identityForm.errors.cpf"
                                @input="identityForm.cpf = maskCpf($event.target.value)"
                            />
                            <InputError class="mt-1" :message="identityForm.errors.cpf" />
                        </div>
                        <div>
                            <label for="celular" class="text-sm font-medium">Celular com DDD</label>
                            <input
                                id="celular"
                                :value="identityForm.phone"
                                type="tel"
                                autocomplete="tel-national"
                                placeholder="(11) 91234-5678"
                                :class="inputClass"
                                :aria-invalid="!!identityForm.errors.phone"
                                @input="identityForm.phone = maskPhone($event.target.value)"
                            />
                            <InputError class="mt-1" :message="identityForm.errors.phone" />
                        </div>
                        <div class="sm:col-span-2">
                            <button
                                type="submit"
                                class="min-h-12 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                                :disabled="identityForm.processing"
                            >
                                Continuar
                            </button>
                        </div>
                    </form>
                </section>

                <!-- 2. Entrega -->
                <section class="rounded-lg bg-bg p-5 shadow-sm" aria-labelledby="etapa-entrega">
                    <h2 id="etapa-entrega" class="font-display text-lg font-bold">2. Entrega</h2>

                    <template v-if="identityDone && !editingIdentity">
                        <fieldset v-if="addresses.length" class="mt-4 space-y-2">
                            <legend class="sr-only">Endereço de entrega</legend>
                            <label
                                v-for="address in addresses"
                                :key="address.id"
                                class="flex cursor-pointer gap-3 rounded border p-3 text-sm"
                                :class="address.id === addressId ? 'border-brand' : ''"
                            >
                                <input
                                    type="radio"
                                    name="endereco"
                                    class="mt-0.5 text-brand focus:ring-brand"
                                    :checked="address.id === addressId"
                                    :disabled="busy"
                                    @change="choose({ address_id: address.id, service: null })"
                                />
                                <span>
                                    <strong>{{ address.label || address.recipient }}</strong><br />
                                    {{ address.street }}, {{ address.number }}<span v-if="address.complement"> – {{ address.complement }}</span><br />
                                    <span class="text-ink-muted">{{ address.neighborhood }} · {{ address.city }}/{{ address.state }} · CEP {{ address.cep }}</span>
                                </span>
                            </label>
                        </fieldset>
                        <InputError class="mt-2" :message="errors.address_id" />

                        <button
                            v-if="!addingAddress"
                            type="button"
                            class="mt-3 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-brand"
                            @click="addingAddress = true"
                        >
                            <Plus class="h-4 w-4" :stroke-width="2" /> Novo endereço
                        </button>

                        <form v-else class="mt-4 grid gap-4 rounded border p-4 sm:grid-cols-6" novalidate @submit.prevent="saveAddress">
                            <p class="flex items-center gap-2 font-semibold sm:col-span-6"><MapPin class="h-4 w-4 text-brand" :stroke-width="2" /> Novo endereço</p>
                            <div class="sm:col-span-3">
                                <label for="destinatario" class="text-sm font-medium">Quem vai receber</label>
                                <input id="destinatario" v-model="addressForm.recipient" type="text" autocomplete="name" :class="inputClass" />
                                <InputError class="mt-1" :message="addressForm.errors.recipient" />
                            </div>
                            <div class="sm:col-span-3">
                                <CepInput id="checkout-cep" v-model="addressForm.cep" :error="addressForm.errors.cep" @found="onCepFound" />
                            </div>
                            <div class="sm:col-span-4">
                                <label for="rua" class="text-sm font-medium">Rua</label>
                                <input id="rua" v-model="addressForm.street" type="text" autocomplete="address-line1" :class="inputClass" />
                                <InputError class="mt-1" :message="addressForm.errors.street" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="numero" class="text-sm font-medium">Número</label>
                                <input id="numero" v-model="addressForm.number" type="text" inputmode="numeric" :class="inputClass" />
                                <InputError class="mt-1" :message="addressForm.errors.number" />
                            </div>
                            <div class="sm:col-span-3">
                                <label for="complemento" class="text-sm font-medium">Complemento (opcional)</label>
                                <input id="complemento" v-model="addressForm.complement" type="text" autocomplete="address-line2" :class="inputClass" />
                            </div>
                            <div class="sm:col-span-3">
                                <label for="bairro" class="text-sm font-medium">Bairro</label>
                                <input id="bairro" v-model="addressForm.neighborhood" type="text" :class="inputClass" />
                                <InputError class="mt-1" :message="addressForm.errors.neighborhood" />
                            </div>
                            <div class="sm:col-span-4">
                                <label for="cidade" class="text-sm font-medium">Cidade</label>
                                <input id="cidade" v-model="addressForm.city" type="text" autocomplete="address-level2" :class="inputClass" />
                                <InputError class="mt-1" :message="addressForm.errors.city" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="uf" class="text-sm font-medium">UF</label>
                                <select id="uf" v-model="addressForm.state" :class="inputClass">
                                    <option value="" disabled>UF</option>
                                    <option v-for="state in states" :key="state" :value="state">{{ state }}</option>
                                </select>
                                <InputError class="mt-1" :message="addressForm.errors.state" />
                            </div>
                            <div class="flex gap-3 sm:col-span-6">
                                <button
                                    type="submit"
                                    class="min-h-12 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                                    :disabled="addressForm.processing"
                                >
                                    Salvar endereço
                                </button>
                                <button v-if="addresses.length" type="button" class="min-h-12 px-4 font-semibold text-ink-muted" @click="addingAddress = false">Cancelar</button>
                            </div>
                        </form>

                        <fieldset v-if="summary.shipping?.options.length" class="mt-5 space-y-2">
                            <legend class="text-sm font-semibold">Forma de envio</legend>
                            <label
                                v-for="option in summary.shipping.options"
                                :key="option.service"
                                class="flex cursor-pointer items-center gap-3 rounded border p-3 text-sm"
                                :class="summary.shipping.selected === option.service ? 'border-brand' : ''"
                            >
                                <input
                                    type="radio"
                                    name="frete"
                                    class="text-brand focus:ring-brand"
                                    :checked="summary.shipping.selected === option.service"
                                    :disabled="busy"
                                    @change="choose({ service: option.service })"
                                />
                                <span class="flex-1"><strong>{{ option.label }}</strong> <span class="text-ink-muted">· {{ daysText(option.days) }}</span></span>
                                <span class="font-semibold tabular-nums" :class="{ 'text-success': option.price_cents === 0 }">{{ option.price }}</span>
                            </label>
                        </fieldset>
                        <p v-else-if="summary.shipping" class="mt-4 text-sm text-danger">Não entregamos neste CEP. Escolha outro endereço.</p>
                        <InputError class="mt-2" :message="errors.shipping" />
                    </template>
                    <p v-else class="mt-2 text-sm text-ink-muted">Complete a identificação para escolher a entrega.</p>
                </section>
            </div>

            <!-- Resumo + 3. Pagamento -->
            <aside class="space-y-4 rounded-lg bg-bg p-5 shadow-sm lg:sticky lg:top-6" aria-labelledby="resumo">
                <h2 id="resumo" class="font-display text-lg font-bold">Resumo</h2>
                <ul class="divide-y text-sm">
                    <li v-for="item in summary.items" :key="item.id" class="flex gap-3 py-2">
                        <img v-if="item.image" :src="item.image.url" :alt="item.image.alt" width="56" height="56" class="h-14 w-14 shrink-0 rounded bg-surface object-contain" />
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-2 font-medium">{{ item.name }}</p>
                            <p class="text-ink-muted">{{ item.color }} · Tam. {{ item.size }} · Qtd. {{ item.quantity }}</p>
                        </div>
                        <p class="font-semibold tabular-nums">{{ item.total }}</p>
                    </li>
                </ul>
                <dl class="space-y-1.5 border-t pt-3 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd class="tabular-nums">{{ summary.totals.subtotal }}</dd></div>
                    <div v-if="summary.coupon" class="flex justify-between text-success">
                        <dt>Cupom {{ summary.coupon.code }}</dt>
                        <dd class="tabular-nums">− {{ summary.totals.discount ?? 'frete grátis' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt>Frete</dt>
                        <dd class="tabular-nums" :class="{ 'font-semibold text-success': summary.totals.shipping === 'Grátis' }">{{ summary.totals.shipping ?? '—' }}</dd>
                    </div>
                    <div class="flex justify-between border-t pt-2 text-base font-bold"><dt>Total</dt><dd class="tabular-nums">{{ summary.totals.total }}</dd></div>
                </dl>
                <p class="text-sm">
                    <strong class="text-success">{{ summary.totals.pix }} no Pix</strong>
                    <span class="text-ink-muted"> ({{ summary.totals.pix_percent }}% OFF)</span>
                    <span v-if="summary.totals.installments > 1" class="block text-ink-muted">ou {{ summary.totals.installments }}x de {{ summary.totals.installment }} sem juros</span>
                </p>
                <InputError :message="errors.cart || errors.cpf" />
                <button
                    type="button"
                    class="flex min-h-12 w-full items-center justify-center gap-2 rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                    :disabled="!canContinue || placing"
                    @click="placeOrder"
                >
                    <Loader2 v-if="placing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    Ir para o pagamento
                </button>
                <p class="text-center text-xs text-ink-muted">Seus itens ficam reservados enquanto você paga.</p>
                <Link href="/carrinho" class="block text-center text-sm font-semibold text-brand underline">Voltar ao carrinho</Link>
            </aside>
        </div>
    </CheckoutLayout>
</template>
