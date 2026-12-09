<script setup>
import JsonLd from '@/Components/JsonLd.vue';
import Breadcrumbs from '@/Components/Store/Breadcrumbs.vue';
import ColorSwatch from '@/Components/Store/ColorSwatch.vue';
import PriceBlock from '@/Components/Store/PriceBlock.vue';
import ProductShelf from '@/Components/Store/ProductShelf.vue';
import ShippingCalculator from '@/Components/Store/ShippingCalculator.vue';
import RatingStars from '@/Components/Store/RatingStars.vue';
import SizeSelector from '@/Components/Store/SizeSelector.vue';
import TurnstileWidget from '@/Components/Store/TurnstileWidget.vue';
import WishlistButton from '@/Components/Store/WishlistButton.vue';
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { gaItem, track } from '@/analytics';
import { miniCartOpen } from '@/miniCart';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { BadgeCheck, Bell, Minus, Plus, ShieldCheck, Truck, X } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref } from 'vue';

const props = defineProps({
    product: Object,
    selectedColor: String,
    reviews: Object,
    breadcrumbs: Array,
    canonical: String,
    related: Array,
    moreFromBrand: Array,
});

const page = usePage();

// --- Color: switching updates photos, price and sizes without a request, and the URL (?cor=)
const colorSlug = ref(props.selectedColor);
const color = computed(() => props.product.colors.find((c) => c.slug === colorSlug.value) ?? props.product.colors[0]);
const analyticsItem = (extra = {}) => gaItem({ ...props.product, price: color.value.price }, { item_variant: color.value.name, ...extra });
onMounted(() => track('view_item', { currency: 'BRL', value: color.value.price.cents / 100, items: [analyticsItem()] }));
const imageIndex = ref(0);
const image = computed(() => color.value.images[imageIndex.value] ?? color.value.images[0]);

function selectColor(slug) {
    colorSlug.value = slug;
    imageIndex.value = 0;
    size.value = null;
    const url = new URL(window.location.href);
    url.searchParams.set('cor', slug);
    window.history.replaceState(window.history.state, '', url);
}

// --- Zoom (desktop hover)
const zoomOrigin = ref('50% 50%');
const zooming = ref(false);
function onZoomMove(event) {
    const rect = event.currentTarget.getBoundingClientRect();
    zoomOrigin.value = `${((event.clientX - rect.left) / rect.width) * 100}% ${((event.clientY - rect.top) / rect.height) * 100}%`;
}

// --- Mobile swipe gallery: keep the dot indicator in sync
function onSwipe(event) {
    const el = event.currentTarget;
    imageIndex.value = Math.round(el.scrollLeft / el.clientWidth);
}

// --- Size, quantity and buy buttons
const size = ref(null);
const sizeError = ref(false);
const quantity = ref(1);
const notice = ref('');
const adding = ref(false);
const sizeGrid = ref(null);

const lowStock = computed(() => size.value?.low_stock);

function selectSize(s) {
    if (!s.available) {
        openAlert(s);
        return;
    }
    size.value = s;
    sizeError.value = false;
}

// "Comprar" goes to the cart; "Adicionar ao carrinho" opens the mini-cart.
async function buy(goToCart = false) {
    notice.value = '';
    if (!size.value) {
        sizeError.value = true;
        await nextTick();
        sizeGrid.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    router.post(
        '/carrinho/itens',
        { variant_id: size.value.variant_id, quantity: quantity.value, comprar: goToCart },
        {
            preserveScroll: true,
            onStart: () => (adding.value = true),
            onFinish: () => (adding.value = false),
            onSuccess: () => {
                track('add_to_cart', {
                    currency: 'BRL',
                    value: (color.value.price.cents * quantity.value) / 100,
                    items: [analyticsItem({ item_variant: `${color.value.name} / ${size.value.size}`, quantity: quantity.value })],
                });
                if (!goToCart) miniCartOpen.value = true;
            },
            onError: (errors) => (notice.value = errors.quantity ?? errors.variant_id ?? 'Não foi possível adicionar. Tente de novo.'),
        },
    );
}

// --- "Avise-me quando chegar"
const alertOpen = ref(false);
const alertSize = ref(null);
const alertForm = useForm({ variant_id: null, email: '', turnstile: '' });

function openAlert(s) {
    alertSize.value = s;
    alertForm.variant_id = s.variant_id;
    alertForm.email = page.props.auth.user?.email ?? '';
    alertForm.clearErrors();
    alertOpen.value = true;
}

function submitAlert() {
    alertForm.post('/avise-me', {
        preserveScroll: true,
        onSuccess: () => (alertOpen.value = false),
    });
}

// --- Reviews (client-side filter on the loaded page of reviews)
const starFilter = ref(0);
const photosOnly = ref(false);
const visibleReviews = computed(() =>
    props.reviews.items.filter((r) => (!starFilter.value || r.rating === starFilter.value) && (!photosOnly.value || r.photos.length)),
);
const maxBar = computed(() => Math.max(1, ...props.reviews.distribution.map((d) => d.count)));

// --- SEO
const plainDescription = computed(() =>
    (props.product.seo_description ?? props.product.description ?? '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 300),
);
const origin = computed(() => new URL(page.props.ziggy.location).origin);
const absolute = (url) => (url?.startsWith('http') ? url : origin.value + url);

const productLd = computed(() => ({
    '@type': 'Product',
    name: props.product.name,
    sku: props.product.reference,
    description: plainDescription.value,
    image: props.product.colors.flatMap((c) => c.images.map((i) => absolute(i.url))),
    brand: { '@type': 'Brand', name: props.product.brand.name },
    offers: props.product.colors.map((c) => ({
        '@type': 'Offer',
        url: `${props.canonical}?cor=${c.slug}`,
        priceCurrency: 'BRL',
        price: (c.price.cents / 100).toFixed(2),
        availability: c.in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        itemCondition: 'https://schema.org/NewCondition',
    })),
    ...(props.reviews.count > 0
        ? { aggregateRating: { '@type': 'AggregateRating', ratingValue: props.reviews.average, reviewCount: props.reviews.count } }
        : {}),
}));
</script>

<template>
    <Head :title="product.seo_title ?? product.name">
        <meta head-key="description" name="description" :content="plainDescription" />
        <link head-key="canonical" rel="canonical" :href="canonical" />
        <meta head-key="og:type" property="og:type" content="product" />
        <meta head-key="og:title" property="og:title" :content="product.name" />
        <meta head-key="og:description" property="og:description" :content="plainDescription" />
        <meta v-if="color.images[0]" head-key="og:image" property="og:image" :content="absolute(color.images[0].url)" />
        <meta head-key="product:price:amount" property="product:price:amount" :content="(color.price.cents / 100).toFixed(2)" />
        <meta head-key="product:price:currency" property="product:price:currency" content="BRL" />
    </Head>
    <JsonLd id="product" :data="productLd" />

    <StoreLayout>
        <div class="container-store pb-28 pt-6 lg:pb-10">
            <Breadcrumbs :items="breadcrumbs" />

            <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1fr)_420px] lg:gap-12">
                <!-- Gallery -->
                <section aria-label="Fotos do produto">
                    <!-- Mobile: swipe -->
                    <div class="-mx-4 lg:hidden">
                        <div class="flex snap-x snap-mandatory overflow-x-auto" @scroll.passive="onSwipe">
                            <img
                                v-for="(img, i) in color.images"
                                :key="img.url"
                                :src="img.url"
                                :alt="img.alt"
                                width="800"
                                height="800"
                                :loading="i === 0 ? 'eager' : 'lazy'"
                                :fetchpriority="i === 0 ? 'high' : undefined"
                                class="aspect-square w-full shrink-0 snap-center bg-surface object-cover"
                            />
                        </div>
                        <div class="mt-3 flex justify-center gap-2" aria-hidden="true">
                            <span v-for="(img, i) in color.images" :key="img.url" class="h-2 w-2 rounded-full" :class="i === imageIndex ? 'bg-ink' : 'bg-line'" />
                        </div>
                    </div>

                    <!-- Desktop: thumbnails + zoom -->
                    <div class="hidden gap-4 lg:grid lg:grid-cols-[80px_1fr]">
                        <ul class="space-y-3">
                            <li v-for="(img, i) in color.images" :key="img.url">
                                <button
                                    type="button"
                                    class="block overflow-hidden rounded border-2 bg-surface"
                                    :class="i === imageIndex ? 'border-brand' : 'border-transparent hover:border-line'"
                                    :aria-label="`Ver foto ${i + 1}`"
                                    :aria-current="i === imageIndex"
                                    @click="imageIndex = i"
                                    @mouseenter="imageIndex = i"
                                >
                                    <img :src="img.url" alt="" width="80" height="80" class="aspect-square w-full object-cover" />
                                </button>
                            </li>
                        </ul>
                        <div
                            class="relative aspect-square cursor-zoom-in overflow-hidden rounded-lg bg-surface"
                            @mouseenter="zooming = true"
                            @mouseleave="zooming = false"
                            @mousemove="onZoomMove"
                        >
                            <img
                                v-if="image"
                                :src="image.url"
                                :alt="image.alt"
                                width="800"
                                height="800"
                                fetchpriority="high"
                                class="h-full w-full object-cover transition-transform duration-200"
                                :style="{ transformOrigin: zoomOrigin, transform: zooming ? 'scale(2)' : 'scale(1)' }"
                            />
                        </div>
                    </div>
                </section>

                <!-- Buy box -->
                <section aria-labelledby="product-name">
                    <p class="text-sm font-semibold uppercase tracking-wide text-ink-muted">{{ product.brand.name }}</p>
                    <div class="mt-1 flex items-start justify-between gap-3">
                        <h1 id="product-name" class="font-display text-2xl font-bold leading-tight sm:text-3xl">{{ product.name }}</h1>
                        <WishlistButton size="lg" class="shrink-0" :product-id="product.id" :product-slug="product.slug" :product-name="product.name" />
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-sm text-ink-muted">
                        <a v-if="reviews.count" href="#avaliacoes" class="inline-flex items-center gap-2 hover:text-brand">
                            <RatingStars :rating="reviews.average" :count="reviews.count" />
                        </a>
                        <span>Ref.: {{ product.reference }}</span>
                    </div>

                    <PriceBlock :price="color.price" size="product" class="mt-5" />
                    <details class="mt-2 text-sm">
                        <summary class="cursor-pointer font-semibold text-brand">Ver parcelas</summary>
                        <table class="mt-2 w-full max-w-xs text-left">
                            <tbody>
                                <tr v-for="row in color.installment_table" :key="row.count" class="border-b last:border-0">
                                    <td class="py-1.5">{{ row.count }}x</td>
                                    <td class="py-1.5 tabular-nums">{{ row.value }}</td>
                                    <td class="py-1.5 text-ink-muted">sem juros</td>
                                </tr>
                            </tbody>
                        </table>
                    </details>

                    <div class="mt-6">
                        <p class="text-sm font-semibold">Cor: <span class="font-normal">{{ color.name }}</span></p>
                        <ColorSwatch class="mt-2" :colors="product.colors" :model-value="color.slug" @update:model-value="selectColor" />
                    </div>

                    <div ref="sizeGrid" class="mt-6 scroll-mt-32">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold">Tamanho <span class="font-normal text-ink-muted">(numeração BR)</span></p>
                            <p v-if="reviews.fit" class="text-sm text-ink-muted">A maioria diz: <strong class="text-ink">{{ reviews.fit.toLowerCase() }}</strong></p>
                        </div>
                        <SizeSelector class="mt-2" :sizes="color.sizes" :model-value="size" :error="sizeError" @select="selectSize" />
                        <p v-if="sizeError" class="mt-2 text-sm font-medium text-danger" role="alert">Escolha um tamanho para continuar.</p>
                        <p v-else-if="lowStock" class="mt-2 text-sm font-medium text-warning">Últimas unidades neste tamanho!</p>
                        <p v-if="!color.in_stock" class="mt-2 text-sm text-ink-muted">Esta cor está esgotada. Toque em um tamanho para ser avisado quando voltar.</p>
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <div class="flex items-center rounded border" role="group" aria-label="Quantidade">
                            <button type="button" class="inline-flex h-12 w-11 items-center justify-center disabled:text-line" aria-label="Diminuir quantidade" :disabled="quantity <= 1" @click="quantity--">
                                <Minus class="h-4 w-4" :stroke-width="2" />
                            </button>
                            <span class="w-8 text-center font-semibold tabular-nums" aria-live="polite">{{ quantity }}</span>
                            <button
                                type="button"
                                class="inline-flex h-12 w-11 items-center justify-center disabled:text-line"
                                aria-label="Aumentar quantidade"
                                :disabled="quantity >= product.max_quantity"
                                @click="quantity++"
                            >
                                <Plus class="h-4 w-4" :stroke-width="2" />
                            </button>
                        </div>
                        <button type="button" class="min-h-12 flex-1 rounded bg-brand px-6 text-base font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60" :disabled="adding" @click="buy(true)">
                            Comprar
                        </button>
                    </div>
                    <button type="button" class="mt-3 min-h-12 w-full rounded border-2 border-ink font-semibold hover:bg-surface disabled:opacity-60" :disabled="adding" @click="buy(false)">Adicionar ao carrinho</button>
                    <p v-if="notice" class="mt-3 rounded border border-danger p-3 text-sm font-medium text-danger" role="alert">{{ notice }}</p>

                    <ShippingCalculator class="mt-6" :variant-id="size?.variant_id ?? color.sizes[0]?.variant_id" :quantity="quantity" />

                    <ul class="mt-6 space-y-2 text-sm text-ink-muted">
                        <li class="flex items-center gap-2"><Truck class="h-5 w-5 text-brand" :stroke-width="1.75" /> Entrega pelos Correios (PAC e SEDEX) para todo o Brasil.</li>
                        <li class="flex items-center gap-2"><ShieldCheck class="h-5 w-5 text-brand" :stroke-width="1.75" /> 7 dias para devolução por arrependimento.</li>
                    </ul>
                </section>
            </div>

            <!-- Description and specs -->
            <div class="mt-12 grid gap-10 lg:grid-cols-2">
                <section aria-labelledby="descricao">
                    <h2 id="descricao" class="font-display text-xl font-bold">Descrição</h2>
                    <div class="prose-store mt-3 space-y-3 text-ink-muted" v-html="product.description" />
                </section>
                <section v-if="Object.keys(product.specs).length" aria-labelledby="especificacoes">
                    <h2 id="especificacoes" class="font-display text-xl font-bold">Especificações</h2>
                    <table class="mt-3 w-full text-sm">
                        <tbody>
                            <tr v-for="(value, key) in product.specs" :key="key" class="border-b">
                                <th scope="row" class="w-1/3 py-2 pr-4 text-left font-medium">{{ key }}</th>
                                <td class="py-2 text-ink-muted">{{ value }}</td>
                            </tr>
                            <tr class="border-b">
                                <th scope="row" class="py-2 pr-4 text-left font-medium">Gênero</th>
                                <td class="py-2 text-ink-muted">{{ product.gender.label }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>

            <!-- Reviews -->
            <section id="avaliacoes" class="mt-12 scroll-mt-32" aria-labelledby="avaliacoes-titulo">
                <h2 id="avaliacoes-titulo" class="font-display text-xl font-bold">Avaliações</h2>

                <p v-if="!reviews.count" class="mt-3 text-ink-muted">Este tênis ainda não tem avaliações. Quem compra pode avaliar após a entrega.</p>

                <div v-else class="mt-4 grid gap-8 lg:grid-cols-[280px_1fr]">
                    <div>
                        <p class="text-4xl font-bold tabular-nums">{{ reviews.average.toLocaleString('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) }}</p>
                        <RatingStars :rating="reviews.average" size="lg" class="mt-1" />
                        <p class="mt-1 text-sm text-ink-muted">{{ reviews.count }} avaliações</p>
                        <ul class="mt-4 space-y-1">
                            <li v-for="row in reviews.distribution" :key="row.stars">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-2 text-sm"
                                    :aria-pressed="starFilter === row.stars"
                                    @click="starFilter = starFilter === row.stars ? 0 : row.stars"
                                >
                                    <span class="w-8 text-left tabular-nums">{{ row.stars }} ★</span>
                                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-surface">
                                        <span class="block h-full bg-warning" :style="{ width: `${(row.count / maxBar) * 100}%` }" />
                                    </span>
                                    <span class="w-8 text-right tabular-nums text-ink-muted">{{ row.count }}</span>
                                </button>
                            </li>
                        </ul>
                        <p v-if="reviews.fit" class="mt-4 text-sm">Caimento: a maioria diz <strong>{{ reviews.fit.toLowerCase() }}</strong></p>
                        <label v-if="reviews.with_photos" class="mt-4 flex items-center gap-2 text-sm">
                            <input v-model="photosOnly" type="checkbox" class="rounded border-line text-brand focus:ring-brand" /> Somente com fotos
                        </label>
                    </div>

                    <ul class="divide-y">
                        <li v-for="review in visibleReviews" :key="review.id" class="py-5 first:pt-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <RatingStars :rating="review.rating" />
                                <p class="font-semibold">{{ review.title }}</p>
                            </div>
                            <p class="mt-1 text-xs text-ink-muted">
                                {{ review.author }} · {{ review.date }}
                                <span v-if="review.verified" class="ml-2 inline-flex items-center gap-1 font-semibold text-success">
                                    <BadgeCheck class="h-3.5 w-3.5" :stroke-width="2" /> Compra verificada
                                </span>
                            </p>
                            <p class="mt-2 text-sm">{{ review.body }}</p>
                            <p v-if="review.fit" class="mt-1 text-xs text-ink-muted">Caimento: {{ review.fit }}</p>
                            <ul v-if="review.photos.length" class="mt-2 flex gap-2">
                                <li v-for="photo in review.photos" :key="photo.url">
                                    <img :src="photo.url" alt="Foto enviada pelo cliente" width="80" height="80" loading="lazy" class="h-20 w-20 rounded object-cover" />
                                </li>
                            </ul>
                            <button type="button" class="mt-1 inline-flex min-h-11 items-center text-xs text-ink-muted hover:text-brand" @click="router.post(`/avaliacoes/${review.id}/util`, {}, { preserveScroll: true, only: ['reviews'] })">
                                Útil ({{ review.helpful_count }})
                            </button>
                            <div v-if="review.store_reply" class="mt-3 rounded bg-surface p-3 text-sm">
                                <p class="font-semibold">Resposta da loja</p>
                                <p class="mt-1 text-ink-muted">{{ review.store_reply }}</p>
                            </div>
                        </li>
                        <li v-if="!visibleReviews.length" class="py-5 text-sm text-ink-muted">Nenhuma avaliação com esse filtro.</li>
                    </ul>
                </div>
            </section>
        </div>

        <ProductShelf v-if="related?.length" title="Você também pode gostar" :products="related" />
        <ProductShelf v-if="moreFromBrand?.length" :title="`Mais da ${product.brand.name}`" :url="`/marca/${product.brand.slug}`" :products="moreFromBrand" />

        <!-- Mobile fixed buy bar -->
        <div class="fixed inset-x-0 bottom-0 z-30 flex items-center gap-3 border-t bg-bg p-3 lg:hidden">
            <div class="flex-1">
                <p class="price text-lg leading-tight">{{ color.price.formatted }}</p>
                <p class="text-xs font-semibold text-success">{{ color.price.pix_formatted }} no Pix</p>
            </div>
            <button type="button" class="min-h-12 flex-1 rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60" :disabled="adding" @click="buy(true)">Comprar</button>
        </div>

        <Dialog :open="alertOpen" class="relative z-50" @close="alertOpen = false">
            <div class="fixed inset-0 bg-overlay" aria-hidden="true" />
            <div class="fixed inset-0 flex items-end justify-center p-4 sm:items-center">
                <DialogPanel class="w-full max-w-md rounded-lg bg-bg p-6 shadow-card">
                    <div class="flex items-start justify-between gap-4">
                        <DialogTitle class="flex items-center gap-2 text-lg font-semibold">
                            <Bell class="h-5 w-5 text-brand" :stroke-width="1.75" /> Avise-me quando chegar
                        </DialogTitle>
                        <button type="button" class="-mr-2 -mt-2 inline-flex h-11 w-11 items-center justify-center" aria-label="Fechar" @click="alertOpen = false">
                            <X class="h-5 w-5" :stroke-width="1.75" />
                        </button>
                    </div>
                    <p class="mt-2 text-sm text-ink-muted">
                        {{ product.name }} · {{ color.name }} · tamanho {{ alertSize?.size }}. Enviaremos um único e-mail quando voltar ao estoque.
                    </p>
                    <form class="mt-4" @submit.prevent="submitAlert">
                        <label for="alert-email" class="text-sm font-medium">E-mail</label>
                        <input
                            id="alert-email"
                            v-model="alertForm.email"
                            type="email"
                            required
                            autocomplete="email"
                            class="mt-1 w-full rounded border-line focus:border-brand focus:ring-brand"
                            :aria-invalid="!!alertForm.errors.email"
                            aria-describedby="alert-email-error"
                        />
                        <p v-if="alertForm.errors.email" id="alert-email-error" class="mt-1 text-sm text-danger">{{ alertForm.errors.email }}</p>
                        <TurnstileWidget v-model="alertForm.turnstile" class="mt-3" />
                        <p v-if="alertForm.errors.turnstile" class="mt-1 text-sm text-danger">{{ alertForm.errors.turnstile }}</p>
                        <button
                            type="submit"
                            class="mt-4 min-h-11 w-full rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60"
                            :disabled="alertForm.processing"
                        >
                            Quero ser avisado
                        </button>
                    </form>
                </DialogPanel>
            </div>
        </Dialog>

    </StoreLayout>
</template>
