<script setup>
import JsonLd from '@/Components/JsonLd.vue';
import ProductShelf from '@/Components/Store/ProductShelf.vue';
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, CreditCard, QrCode, RefreshCw, Truck } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    banners: Array,
    shelves: Array,
    canonical: String,
});

const page = usePage();

const shortcuts = [
    { label: 'Masculino', href: '/masculino' },
    { label: 'Feminino', href: '/feminino' },
    { label: 'Infantil', href: '/infantil' },
    { label: 'Corrida', href: '/corrida' },
    { label: 'Casual', href: '/casual' },
    { label: 'Treino', href: '/treino' },
];

const benefits = [
    { icon: Truck, title: 'Frete grátis', text: 'Nas compras acima de R$ 299' },
    { icon: CreditCard, title: 'Até 10x sem juros', text: 'No cartão de crédito' },
    { icon: QrCode, title: '5% OFF no Pix', text: 'Aprovação na hora' },
    { icon: RefreshCw, title: 'Troca fácil', text: 'Primeira troca grátis' },
];

// Banner carousel: scroll-snap track, arrows + dots, autoplay paused on hover/focus.
const track = ref(null);
const current = ref(0);
let timer;

function go(index) {
    const count = props.banners.length;
    current.value = (index + count) % count;
    track.value?.scrollTo({ left: track.value.clientWidth * current.value, behavior: 'smooth' });
}

function onScroll() {
    current.value = Math.round(track.value.scrollLeft / track.value.clientWidth);
}

const stop = () => clearInterval(timer);
const play = () => {
    stop();
    if (props.banners.length > 1) timer = setInterval(() => go(current.value + 1), 6000);
};

onMounted(play);
onBeforeUnmount(stop);

const origin = computed(() => new URL(page.props.ziggy.location).origin);
const siteLd = computed(() => ({
    '@graph': [
        {
            '@type': 'Organization',
            name: page.props.brand.legal.company_name,
            url: origin.value,
            email: page.props.brand.contact.email,
        },
        {
            '@type': 'WebSite',
            name: page.props.brand.name,
            url: origin.value,
            potentialAction: {
                '@type': 'SearchAction',
                target: `${origin.value}/busca?q={search_term_string}`,
                'query-input': 'required name=search_term_string',
            },
        },
    ],
}));
</script>

<template>
    <Head title="Tênis para corrida, treino e dia a dia">
        <meta head-key="description" name="description" content="Tênis para corrida, treino e dia a dia com frete pelos Correios, até 10x sem juros e 5% de desconto no Pix." />
        <link head-key="canonical" rel="canonical" :href="canonical" />
        <link v-if="banners.length" head-key="preload-banner" rel="preload" as="image" :href="banners[0].mobile" media="(max-width: 767px)" />
        <link v-if="banners.length" head-key="preload-banner-d" rel="preload" as="image" :href="banners[0].desktop" media="(min-width: 768px)" />
    </Head>
    <JsonLd id="site" :data="siteLd" />

    <StoreLayout>
        <section v-if="banners.length" aria-roledescription="carrossel" aria-label="Destaques" class="relative" @mouseenter="stop" @mouseleave="play" @focusin="stop" @focusout="play">
            <div ref="track" class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none]" @scroll.passive="onScroll">
                <Link
                    v-for="(banner, i) in banners"
                    :key="banner.id"
                    :href="banner.url ?? '/'"
                    class="relative block w-full shrink-0 snap-start"
                    :aria-label="banner.title"
                    aria-roledescription="slide"
                >
                    <picture>
                        <source media="(min-width: 768px)" :srcset="banner.desktop" width="1600" height="600" />
                        <img
                            :src="banner.mobile"
                            :alt="banner.title"
                            width="800"
                            height="1000"
                            :loading="i === 0 ? 'eager' : 'lazy'"
                            :fetchpriority="i === 0 ? 'high' : 'auto'"
                            class="aspect-[4/5] w-full object-cover md:aspect-[8/3]"
                        />
                    </picture>
                    <span class="absolute inset-x-0 bottom-0 p-6 sm:p-10">
                        <span class="block max-w-xl font-display text-3xl font-bold text-bg sm:text-5xl">{{ banner.title }}</span>
                        <span class="mt-4 inline-flex min-h-11 items-center rounded bg-bg px-6 font-semibold text-ink">Confira</span>
                    </span>
                </Link>
            </div>
            <template v-if="banners.length > 1">
                <button type="button" class="absolute left-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-bg shadow-card md:flex" aria-label="Banner anterior" @click="go(current - 1)">
                    <ChevronLeft class="h-5 w-5" :stroke-width="1.75" />
                </button>
                <button type="button" class="absolute right-3 top-1/2 hidden h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-bg shadow-card md:flex" aria-label="Próximo banner" @click="go(current + 1)">
                    <ChevronRight class="h-5 w-5" :stroke-width="1.75" />
                </button>
                <div class="absolute bottom-3 right-4 flex gap-1">
                    <button
                        v-for="(banner, i) in banners"
                        :key="banner.id"
                        type="button"
                        class="flex h-6 w-6 items-center justify-center"
                        :aria-label="`Ir para o banner ${i + 1}`"
                        :aria-current="i === current"
                        @click="go(i)"
                    >
                        <span class="h-2 rounded-full bg-bg transition-all" :class="i === current ? 'w-5' : 'w-2 opacity-60'" />
                    </button>
                </div>
            </template>
        </section>

        <section aria-labelledby="shortcuts" class="container-store pt-10">
            <h2 id="shortcuts" class="font-display text-2xl font-bold">Compre por categoria</h2>
            <ul class="mt-6 grid grid-cols-3 gap-3 lg:grid-cols-6">
                <li v-for="s in shortcuts" :key="s.href">
                    <Link :href="s.href" class="flex aspect-square items-end rounded-lg bg-surface p-4 font-semibold transition-shadow hover:shadow-card">
                        {{ s.label }}
                    </Link>
                </li>
            </ul>
        </section>

        <ProductShelf v-for="shelf in shelves" :key="shelf.title" :title="shelf.title" :url="shelf.url" :products="shelf.products" />

        <section aria-label="Benefícios" class="mt-6 border-y">
            <ul class="container-store grid grid-cols-2 gap-6 py-8 lg:grid-cols-4">
                <li v-for="b in benefits" :key="b.title" class="flex items-start gap-3">
                    <component :is="b.icon" class="mt-0.5 h-6 w-6 shrink-0 text-brand" :stroke-width="1.75" />
                    <div>
                        <p class="font-semibold">{{ b.title }}</p>
                        <p class="text-sm text-ink-muted">{{ b.text }}</p>
                    </div>
                </li>
            </ul>
        </section>
    </StoreLayout>
</template>
