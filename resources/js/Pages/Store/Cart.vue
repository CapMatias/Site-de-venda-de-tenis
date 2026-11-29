<script setup>
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { maskCep } from '@/masks';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Heart, Minus, Plus, ShoppingBag, Tag, Trash2, Truck, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

// Cart page (docs/03 §3.6). Every number here is computed by the server (CartSummary).
const props = defineProps({
    summary: { type: Object, required: true },
});

const page = usePage();
const signedIn = computed(() => !!page.props.auth.user);
const itemError = computed(() => page.props.errors.quantity ?? page.props.errors.variant_id);

const busy = ref(false);
const options = {
    preserveScroll: true,
    onStart: () => (busy.value = true),
    onFinish: () => (busy.value = false),
};

const setQuantity = (item, quantity) => router.patch(`/carrinho/itens/${item.id}`, { quantity }, options);
const changeSize = (item, variantId) => router.patch(`/carrinho/itens/${item.id}`, { variant_id: Number(variantId) }, options);
const remove = (item) => router.delete(`/carrinho/itens/${item.id}`, options);
const moveToWishlist = (item) => router.post(`/carrinho/itens/${item.id}/favoritos`, {}, options);

const couponForm = useForm({ code: '' });
const applyCoupon = () => couponForm.post('/carrinho/cupom', { preserveScroll: true, onSuccess: () => couponForm.reset() });
const removeCoupon = () => router.delete('/carrinho/cupom', options);

const shippingForm = useForm({ cep: maskCep(props.summary.cep ?? ''), service: null });
function quote() {
    shippingForm.service = null;
    shippingForm.post('/carrinho/frete', { preserveScroll: true });
}
const chooseService = (service) => router.post('/carrinho/frete', { cep: shippingForm.cep, service }, options);
const daysText = (days) => `até ${days} ${days === 1 ? 'dia útil' : 'dias úteis'}`;
</script>

<template>
    <Head title="Carrinho" />

    <StoreLayout>
        <div class="mx-auto max-w-7xl px-4 py-8 lg:px-8">
            <h1 class="font-display text-3xl font-bold">Carrinho</h1>

            <div v-if="!summary.items.length" class="mt-8 rounded-lg bg-surface p-10 text-center">
                <ShoppingBag class="mx-auto h-10 w-10 text-ink-muted" :stroke-width="1.5" aria-hidden="true" />
                <p class="mt-3 text-lg font-semibold">Seu carrinho está vazio.</p>
                <p class="mt-1 text-ink-muted">Que tal dar uma olhada nos lançamentos?</p>
                <Link href="/" class="mt-5 inline-flex min-h-12 items-center rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover">
                    Ver tênis
                </Link>
            </div>

            <div v-else class="mt-6 grid gap-8 lg:grid-cols-[1fr_380px]">
                <section aria-label="Itens do carrinho">
                    <div v-if="summary.free_shipping" class="rounded-lg bg-surface p-4 text-sm">
                        <p v-if="summary.free_shipping.remaining_cents > 0">
                            Faltam <strong>{{ summary.free_shipping.remaining }}</strong> para ganhar frete grátis no PAC.
                        </p>
                        <p v-else class="font-semibold text-success">Você ganhou frete grátis no PAC!</p>
                        <div
                            class="mt-2 h-2 overflow-hidden rounded-full bg-line"
                            role="progressbar"
                            aria-label="Progresso para o frete grátis"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            :aria-valuenow="summary.free_shipping.progress"
                        >
                            <div class="h-full rounded-full bg-success transition-all" :style="{ width: `${summary.free_shipping.progress}%` }" />
                        </div>
                    </div>

                    <p v-if="itemError" class="mt-4 rounded border border-danger p-3 text-sm font-medium text-danger" role="alert">{{ itemError }}</p>

                    <ul class="mt-4 divide-y border-y">
                        <li v-for="item in summary.items" :key="item.id" class="flex gap-4 py-5">
                            <Link :href="item.url" class="shrink-0" :class="{ 'opacity-60': !item.available }">
                                <img
                                    v-if="item.image"
                                    :src="item.image.url"
                                    :alt="item.image.alt"
                                    width="112"
                                    height="112"
                                    class="h-24 w-24 rounded bg-surface object-contain sm:h-28 sm:w-28"
                                />
                            </Link>
                            <div class="min-w-0 flex-1">
                                <div class="flex justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ item.brand }}</p>
                                        <Link :href="item.url" class="font-medium hover:text-brand">{{ item.name }}</Link>
                                        <p class="mt-0.5 text-sm text-ink-muted">Cor: {{ item.color }}</p>
                                    </div>
                                    <p class="shrink-0 text-right font-semibold tabular-nums">
                                        {{ item.total }}
                                        <span v-if="item.quantity > 1" class="block text-xs font-normal text-ink-muted">{{ item.unit_price }} cada</span>
                                    </p>
                                </div>

                                <ul v-if="item.notices.length" class="mt-2 space-y-1 text-sm font-medium text-warning" role="status">
                                    <li v-for="notice in item.notices" :key="notice">{{ notice }}</li>
                                </ul>

                                <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                                    <select
                                        :value="item.variant_id"
                                        class="min-h-11 rounded border-line py-1 pr-8 text-sm focus:border-brand focus:ring-brand"
                                        :aria-label="`Tamanho de ${item.name}`"
                                        :disabled="busy"
                                        @change="changeSize(item, $event.target.value)"
                                    >
                                        <option
                                            v-for="s in item.sizes"
                                            :key="s.variant_id"
                                            :value="s.variant_id"
                                            :disabled="!s.available && s.variant_id !== item.variant_id"
                                        >
                                            Tam. {{ s.size }}{{ s.available ? '' : ' (esgotado)' }}
                                        </option>
                                    </select>

                                    <div class="flex items-center rounded border" role="group" :aria-label="`Quantidade de ${item.name}`">
                                        <button
                                            type="button"
                                            class="inline-flex h-11 w-10 items-center justify-center disabled:text-line"
                                            aria-label="Diminuir quantidade"
                                            :disabled="busy || !item.available || item.quantity <= 1"
                                            @click="setQuantity(item, item.quantity - 1)"
                                        >
                                            <Minus class="h-4 w-4" :stroke-width="2" />
                                        </button>
                                        <span class="w-8 text-center font-semibold tabular-nums" aria-live="polite">{{ item.quantity }}</span>
                                        <button
                                            type="button"
                                            class="inline-flex h-11 w-10 items-center justify-center disabled:text-line"
                                            aria-label="Aumentar quantidade"
                                            :disabled="busy || !item.available || item.quantity >= item.max_quantity"
                                            @click="setQuantity(item, item.quantity + 1)"
                                        >
                                            <Plus class="h-4 w-4" :stroke-width="2" />
                                        </button>
                                    </div>

                                    <button
                                        v-if="signedIn"
                                        type="button"
                                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-brand"
                                        :disabled="busy"
                                        @click="moveToWishlist(item)"
                                    >
                                        <Heart class="h-4 w-4" :stroke-width="1.75" /> Mover para favoritos
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-ink-muted hover:text-danger"
                                        :disabled="busy"
                                        @click="remove(item)"
                                    >
                                        <Trash2 class="h-4 w-4" :stroke-width="1.75" /> Remover
                                    </button>
                                </div>
                            </div>
                        </li>
                    </ul>

                    <Link href="/" class="mt-4 inline-flex min-h-11 items-center text-sm font-semibold text-brand underline">Continuar comprando</Link>
                </section>

                <aside class="h-fit space-y-5 rounded-lg border p-5 lg:sticky lg:top-28" aria-labelledby="resumo">
                    <h2 id="resumo" class="font-display text-xl font-bold">Resumo</h2>

                    <div>
                        <div v-if="summary.coupon" class="flex items-center justify-between gap-2 rounded bg-surface px-3 py-2 text-sm">
                            <span class="flex items-center gap-2">
                                <Tag class="h-4 w-4 shrink-0 text-brand" :stroke-width="1.75" aria-hidden="true" />
                                <span><strong>{{ summary.coupon.code }}</strong> · {{ summary.coupon.label }}</span>
                            </span>
                            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded hover:bg-bg" aria-label="Remover cupom" @click="removeCoupon">
                                <X class="h-4 w-4" :stroke-width="2" />
                            </button>
                        </div>
                        <form v-else novalidate @submit.prevent="applyCoupon">
                            <label for="cupom" class="text-sm font-semibold">Cupom de desconto</label>
                            <div class="mt-1 flex gap-2">
                                <input
                                    id="cupom"
                                    v-model="couponForm.code"
                                    type="text"
                                    autocomplete="off"
                                    autocapitalize="characters"
                                    class="block w-full rounded border-line uppercase focus:border-brand focus:ring-brand"
                                    :aria-invalid="!!couponForm.errors.code"
                                    aria-describedby="cupom-erro"
                                />
                                <button
                                    type="submit"
                                    class="min-h-11 shrink-0 rounded border-2 border-ink px-4 font-semibold hover:bg-surface disabled:opacity-60"
                                    :disabled="couponForm.processing"
                                >
                                    Aplicar
                                </button>
                            </div>
                            <p id="cupom-erro" class="mt-1 text-sm text-danger" aria-live="polite">{{ couponForm.errors.code }}</p>
                        </form>
                        <p v-if="summary.coupon_notice" class="mt-2 text-sm font-medium text-warning" role="status">{{ summary.coupon_notice }}</p>
                    </div>

                    <div>
                        <form novalidate @submit.prevent="quote">
                            <label for="frete-cep" class="flex items-center gap-2 text-sm font-semibold">
                                <Truck class="h-4 w-4 text-brand" :stroke-width="1.75" aria-hidden="true" /> Calcular frete
                            </label>
                            <div class="mt-1 flex gap-2">
                                <input
                                    id="frete-cep"
                                    :value="shippingForm.cep"
                                    type="text"
                                    inputmode="numeric"
                                    autocomplete="postal-code"
                                    placeholder="00000-000"
                                    maxlength="9"
                                    class="block w-full rounded border-line focus:border-brand focus:ring-brand"
                                    :aria-invalid="!!shippingForm.errors.cep"
                                    aria-describedby="frete-ajuda"
                                    @input="shippingForm.cep = maskCep($event.target.value)"
                                />
                                <button
                                    type="submit"
                                    class="min-h-11 shrink-0 rounded border-2 border-ink px-4 font-semibold hover:bg-surface disabled:opacity-60"
                                    :disabled="shippingForm.processing"
                                >
                                    Calcular
                                </button>
                            </div>
                            <p id="frete-ajuda" class="mt-1 text-sm" aria-live="polite">
                                <span v-if="shippingForm.errors.cep" class="text-danger">{{ shippingForm.errors.cep }}</span>
                                <a
                                    href="https://buscacepinter.correios.com.br/app/endereco/index.php"
                                    target="_blank"
                                    rel="noopener"
                                    class="ml-1 font-medium text-brand underline"
                                >Não sei meu CEP</a>
                            </p>
                        </form>

                        <fieldset v-if="summary.shipping?.options.length" class="mt-3 space-y-2">
                            <legend class="sr-only">Opções de entrega</legend>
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
                                    :value="option.service"
                                    :checked="summary.shipping.selected === option.service"
                                    :disabled="busy"
                                    @change="chooseService(option.service)"
                                />
                                <span class="flex-1">
                                    <strong>{{ option.label }}</strong>
                                    <span class="block text-ink-muted">{{ daysText(option.days) }}</span>
                                </span>
                                <span class="font-semibold tabular-nums" :class="{ 'text-success': option.price_cents === 0 }">{{ option.price }}</span>
                            </label>
                        </fieldset>
                        <p v-else-if="summary.shipping" class="mt-2 text-sm text-danger">Não entregamos neste CEP.</p>
                    </div>

                    <dl class="space-y-2 border-t pt-4 text-sm">
                        <div class="flex justify-between">
                            <dt>Subtotal</dt>
                            <dd class="tabular-nums">{{ summary.totals.subtotal }}</dd>
                        </div>
                        <div v-if="summary.totals.discount" class="flex justify-between text-success">
                            <dt>Desconto</dt>
                            <dd class="tabular-nums">− {{ summary.totals.discount }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Frete</dt>
                            <dd class="tabular-nums" :class="{ 'font-semibold text-success': summary.totals.shipping === 'Grátis', 'text-ink-muted': !summary.totals.shipping }">
                                {{ summary.totals.shipping ?? 'Informe o CEP' }}
                            </dd>
                        </div>
                        <div class="flex justify-between border-t pt-3 text-base font-bold">
                            <dt>Total</dt>
                            <dd class="tabular-nums">{{ summary.totals.total }}</dd>
                        </div>
                    </dl>
                    <p class="text-sm">
                        <strong class="text-success">{{ summary.totals.pix }} no Pix</strong>
                        <span class="text-ink-muted"> ({{ summary.totals.pix_percent }}% OFF)</span>
                        <span v-if="summary.totals.installments > 1" class="block text-ink-muted">
                            ou {{ summary.totals.installments }}x de {{ summary.totals.installment }} sem juros
                        </span>
                    </p>

                    <template v-if="summary.has_unavailable">
                        <button type="button" class="flex min-h-12 w-full items-center justify-center rounded bg-brand font-semibold text-brand-contrast opacity-60" disabled>
                            Finalizar compra
                        </button>
                        <p class="text-sm text-danger">Troque ou remova os itens esgotados para continuar.</p>
                    </template>
                    <Link
                        v-else
                        href="/checkout"
                        class="flex min-h-12 items-center justify-center rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover"
                    >
                        Finalizar compra
                    </Link>
                </aside>
            </div>
        </div>
    </StoreLayout>
</template>
