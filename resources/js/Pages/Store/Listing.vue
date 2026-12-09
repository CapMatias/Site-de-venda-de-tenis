<script setup>
import Breadcrumbs from '@/Components/Store/Breadcrumbs.vue';
import FilterPanel from '@/Components/Store/FilterPanel.vue';
import ProductCard from '@/Components/Store/ProductCard.vue';
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/vue';
import { Head, router } from '@inertiajs/vue3';
import { SlidersHorizontal, X } from 'lucide-vue-next';
import { gaItem, track } from '@/analytics';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    title: String,
    path: String,
    term: String,
    breadcrumbs: Array,
    canonical: String,
    noindex: Boolean,
    products: Array,
    pagination: Object,
    filters: [Object, Array], // PHP empty array arrives as []
    facets: Object,
    sorts: Array,
    suggestions: Array,
});

const filters = computed(() => (Array.isArray(props.filters) ? {} : props.filters));

const trackList = () =>
    track('view_item_list', { item_list_name: props.title, items: props.products.map((p, index) => gaItem(p, { index })) });
onMounted(() => {
    trackList();
    watch(() => props.products, trackList);
});
const mobileOpen = ref(false);
const mobilePanel = ref(null);
const loadingMore = ref(false);

const description = computed(() => `${props.title}: ${props.pagination.total} modelos com frete pelos Correios, até 10x sem juros e desconto no Pix.`);

function visit(query) {
    router.get(props.path, props.term ? { q: props.term, ...query } : query, {
        preserveState: true,
        preserveScroll: true,
    });
}

function applyMobile(query) {
    mobileOpen.value = false;
    visit(query);
}

function sortBy(event) {
    const { ordem, ...rest } = filters.value;
    visit(event.target.value === 'relevancia' ? rest : { ...rest, ordem: event.target.value });
}

function loadMore() {
    loadingMore.value = true;
    router.get(props.pagination.next_url, {}, {
        only: ['products', 'pagination'],
        preserveState: true,
        preserveScroll: true,
        onFinish: () => (loadingMore.value = false),
    });
}

// Active filter chips (removable)
const chips = computed(() => {
    const list = [];
    for (const group of ['tamanho', 'genero', 'categoria', 'marca', 'cor']) {
        for (const value of filters.value[group]?.split(',') ?? []) {
            const option = props.facets?.[group]?.find((o) => o.value === value);
            list.push({ group, value, label: group === 'tamanho' ? `Tam. ${value}` : (option?.label ?? value) });
        }
    }
    if (filters.value.desconto) list.push({ group: 'desconto', value: filters.value.desconto, label: `${filters.value.desconto}%+ off` });
    if (filters.value.disponivel) list.push({ group: 'disponivel', value: '1', label: 'Disponíveis' });
    if (filters.value.preco_min || filters.value.preco_max) {
        list.push({ group: 'preco', value: '', label: `R$ ${filters.value.preco_min || 0} – ${filters.value.preco_max || '…'}` });
    }
    return list;
});

function removeChip(chip) {
    const query = { ...filters.value };
    if (chip.group === 'preco') {
        delete query.preco_min;
        delete query.preco_max;
    } else if (['tamanho', 'genero', 'categoria', 'marca', 'cor'].includes(chip.group)) {
        const rest = query[chip.group].split(',').filter((v) => v !== chip.value);
        rest.length ? (query[chip.group] = rest.join(',')) : delete query[chip.group];
    } else {
        delete query[chip.group];
    }
    visit(query);
}

function clearAll() {
    visit(filters.value.ordem ? { ordem: filters.value.ordem } : {});
}
</script>

<template>
    <Head :title="title">
        <meta head-key="description" name="description" :content="description" />
        <link head-key="canonical" rel="canonical" :href="canonical" />
        <meta v-if="noindex" head-key="robots" name="robots" content="noindex, follow" />
        <meta head-key="og:title" property="og:title" :content="title" />
        <meta head-key="og:type" property="og:type" content="website" />
    </Head>

    <StoreLayout>
        <div class="container-store py-6">
            <Breadcrumbs :items="breadcrumbs" />

            <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-display text-2xl font-bold sm:text-3xl">{{ title }}</h1>
                    <p class="mt-1 text-sm text-ink-muted" aria-live="polite">
                        {{ pagination.total }} {{ pagination.total === 1 ? 'produto' : 'produtos' }}
                    </p>
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <button
                        type="button"
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded border px-4 font-medium lg:hidden"
                        @click="mobileOpen = true"
                    >
                        <SlidersHorizontal class="h-4 w-4" :stroke-width="1.75" /> Filtrar
                        <span v-if="chips.length" class="rounded-full bg-brand px-2 text-xs text-brand-contrast">{{ chips.length }}</span>
                    </button>
                    <label for="ordem" class="sr-only">Ordenar por</label>
                    <select
                        id="ordem"
                        :value="filters.ordem ?? 'relevancia'"
                        class="min-h-11 flex-1 rounded border-line text-sm focus:border-brand focus:ring-brand sm:flex-none"
                        @change="sortBy"
                    >
                        <option v-for="sort in sorts" :key="sort.value" :value="sort.value">{{ sort.label }}</option>
                    </select>
                </div>
            </div>

            <ul v-if="chips.length" class="mt-4 flex flex-wrap gap-2" aria-label="Filtros aplicados">
                <li v-for="chip in chips" :key="chip.group + chip.value">
                    <button
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1 rounded-full bg-surface px-3 text-sm font-medium hover:bg-line"
                        :aria-label="`Remover filtro ${chip.label}`"
                        @click="removeChip(chip)"
                    >
                        {{ chip.label }} <X class="h-3.5 w-3.5" :stroke-width="2" />
                    </button>
                </li>
                <li>
                    <button type="button" class="min-h-9 px-2 text-sm font-semibold text-brand hover:underline" @click="clearAll">Limpar tudo</button>
                </li>
            </ul>

            <div class="mt-6 grid gap-8 lg:grid-cols-[260px_1fr]">
                <aside class="hidden lg:block" aria-label="Filtros">
                    <FilterPanel v-if="facets" :facets="facets" :filters="filters" @apply="visit" />
                </aside>

                <section aria-label="Produtos">
                    <h2 class="sr-only">Produtos</h2>
                    <ul v-if="products.length" class="grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 xl:grid-cols-4">
                        <li v-for="(product, i) in products" :key="product.id">
                            <ProductCard :product="product" :eager="i < 4" />
                        </li>
                    </ul>

                    <div v-else class="rounded-lg bg-surface p-8 text-center">
                        <p class="text-lg font-semibold">Nenhum tênis encontrado</p>
                        <p class="mt-1 text-ink-muted">Tente remover alguns filtros ou buscar por outro termo.</p>
                        <button v-if="chips.length" type="button" class="mt-4 min-h-11 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover" @click="clearAll">
                            Limpar filtros
                        </button>
                        <div v-if="suggestions.length" class="mt-8 text-left">
                            <p class="font-semibold">Talvez você goste</p>
                            <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                <li v-for="product in suggestions" :key="product.id"><ProductCard :product="product" /></li>
                            </ul>
                        </div>
                    </div>

                    <div v-if="pagination.next_url" class="mt-10 text-center">
                        <p class="text-sm text-ink-muted">Você viu {{ products.length }} de {{ pagination.total }} produtos</p>
                        <button
                            type="button"
                            class="mt-3 inline-flex min-h-11 items-center rounded border-2 border-ink px-8 font-semibold hover:bg-surface disabled:opacity-60"
                            :disabled="loadingMore"
                            @click="loadMore"
                        >
                            {{ loadingMore ? 'Carregando…' : 'Carregar mais' }}
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <Dialog :open="mobileOpen" class="relative z-50 lg:hidden" @close="mobileOpen = false">
            <DialogPanel class="fixed inset-0 flex flex-col bg-bg">
                <div class="flex h-14 items-center justify-between border-b px-4">
                    <DialogTitle class="font-semibold">Filtrar</DialogTitle>
                    <button type="button" class="inline-flex h-11 w-11 items-center justify-center" aria-label="Fechar filtros" @click="mobileOpen = false">
                        <X class="h-5 w-5" :stroke-width="1.75" />
                    </button>
                </div>
                <div class="flex-1 overflow-y-auto p-4">
                    <FilterPanel v-if="facets" ref="mobilePanel" :facets="facets" :filters="filters" :instant="false" @apply="applyMobile" />
                </div>
                <div class="flex gap-3 border-t p-4">
                    <button type="button" class="min-h-11 flex-1 rounded border font-semibold" @click="mobilePanel?.clear()">Limpar</button>
                    <button type="button" class="min-h-11 flex-1 rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover" @click="mobilePanel?.apply()">
                        Aplicar
                    </button>
                </div>
            </DialogPanel>
        </Dialog>
    </StoreLayout>
</template>
