<script setup>
import { Link, router } from '@inertiajs/vue3';
import { Clock, Search, TrendingUp, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

// Header search with suggestions after 2 characters, 250 ms debounce (docs/03 §3.4).
const props = defineProps({
    id: { type: String, required: true },
});

const RECENT_KEY = 'recent-searches';
const query = ref(typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('q') ?? '' : '');
const open = ref(false);
const loading = ref(false);
const result = ref({});
const recent = ref([]);
let timer;
let controller;

const listId = computed(() => `${props.id}-suggestions`);
const hasProducts = computed(() => (result.value.products ?? []).length > 0);

function loadRecent() {
    try {
        recent.value = JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]');
    } catch {
        recent.value = [];
    }
}

function saveRecent(term) {
    recent.value = [term, ...recent.value.filter((t) => t !== term)].slice(0, 5);
    localStorage.setItem(RECENT_KEY, JSON.stringify(recent.value));
}

async function fetchSuggestions() {
    controller?.abort();
    controller = new AbortController();
    loading.value = true;
    try {
        const response = await fetch(`/busca/sugestoes?q=${encodeURIComponent(query.value.trim())}`, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });
        if (response.ok) {
            result.value = await response.json();
        }
    } catch {
        // aborted or offline: keep the previous suggestions
    } finally {
        loading.value = false;
    }
}

watch(query, (value) => {
    clearTimeout(timer);
    if (!open.value) return;
    timer = setTimeout(fetchSuggestions, value.trim().length >= 2 ? 250 : 0);
});

function onFocus() {
    loadRecent();
    open.value = true;
    fetchSuggestions();
}

function close() {
    open.value = false;
}

function submit(term = query.value) {
    const q = term.trim();
    if (!q) return;
    saveRecent(q);
    close();
    router.get('/busca', { q });
}

function onFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) close();
}

onBeforeUnmount(() => {
    clearTimeout(timer);
    controller?.abort();
});
</script>

<template>
    <div class="relative w-full" @focusout="onFocusOut" @keydown.esc="close">
        <form role="search" @submit.prevent="submit()">
            <label :for="id" class="sr-only">Buscar tênis</label>
            <input
                :id="id"
                v-model="query"
                type="search"
                autocomplete="off"
                placeholder="Buscar tênis, marcas..."
                role="combobox"
                :aria-expanded="open"
                :aria-controls="listId"
                class="w-full rounded-full border-line bg-surface py-2 pl-4 pr-10 placeholder:text-ink-muted focus:border-brand focus:ring-brand"
                @focus="onFocus"
            />
            <button type="submit" class="absolute right-0 top-0 flex h-full w-10 items-center justify-center" aria-label="Buscar">
                <Search class="h-5 w-5 text-ink-muted" :stroke-width="1.75" />
            </button>
        </form>

        <div
            v-if="open"
            :id="listId"
            class="absolute left-0 right-0 top-full z-50 mt-2 max-h-[70vh] overflow-y-auto rounded-lg border bg-bg p-4 shadow-card"
        >
            <template v-if="query.trim().length < 2">
                <div v-if="recent.length" class="mb-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Buscas recentes</p>
                    <ul class="mt-2">
                        <li v-for="term in recent" :key="term">
                            <button type="button" class="flex min-h-10 w-full items-center gap-2 text-left text-sm hover:text-brand" @click="submit(term)">
                                <Clock class="h-4 w-4 text-ink-muted" :stroke-width="1.75" /> {{ term }}
                            </button>
                        </li>
                    </ul>
                </div>
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Mais buscados</p>
                <ul class="mt-2 flex flex-wrap gap-2">
                    <li v-for="term in result.popular ?? []" :key="term">
                        <button type="button" class="inline-flex min-h-9 items-center gap-1 rounded-full border px-3 text-sm hover:border-brand" @click="submit(term)">
                            <TrendingUp class="h-3.5 w-3.5" :stroke-width="1.75" /> {{ term }}
                        </button>
                    </li>
                </ul>
            </template>

            <template v-else>
                <p v-if="loading && !hasProducts" class="text-sm text-ink-muted" aria-live="polite">Buscando…</p>
                <div v-if="(result.terms ?? []).length || (result.categories ?? []).length || (result.brands ?? []).length" class="mb-3 space-y-1">
                    <button
                        v-for="term in result.terms ?? []"
                        :key="`t-${term}`"
                        type="button"
                        class="flex min-h-9 w-full items-center gap-2 text-left text-sm hover:text-brand"
                        @click="submit(term)"
                    >
                        <Search class="h-4 w-4 text-ink-muted" :stroke-width="1.75" /> {{ term }}
                    </button>
                    <Link
                        v-for="item in [...(result.categories ?? []), ...(result.brands ?? [])]"
                        :key="item.url"
                        :href="item.url"
                        class="flex min-h-9 items-center text-sm font-medium hover:text-brand"
                        @click="close"
                    >
                        {{ item.label }}
                    </Link>
                </div>
                <ul v-if="hasProducts" class="space-y-2" aria-label="Produtos sugeridos">
                    <li v-for="product in result.products" :key="product.url">
                        <Link :href="product.url" class="flex items-center gap-3 rounded p-1 hover:bg-surface" @click="close">
                            <img v-if="product.image" :src="product.image.url" alt="" width="56" height="56" class="h-14 w-14 rounded bg-surface object-cover" />
                            <span class="flex-1 text-sm">
                                <span class="line-clamp-2">{{ product.name }}</span>
                                <span class="price text-sm">{{ product.price }}</span>
                            </span>
                        </Link>
                    </li>
                </ul>
                <p v-else-if="!loading" class="text-sm text-ink-muted">Nenhum tênis encontrado para “{{ query }}”.</p>
                <button type="button" class="mt-3 inline-flex min-h-10 items-center text-sm font-semibold text-brand hover:underline" @click="submit()">
                    Ver todos os resultados
                </button>
            </template>

            <button type="button" class="absolute right-2 top-2 inline-flex h-9 w-9 items-center justify-center md:hidden" aria-label="Fechar sugestões" @click="close">
                <X class="h-4 w-4" :stroke-width="1.75" />
            </button>
        </div>
    </div>
</template>
