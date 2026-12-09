<script setup>
import { applyConsent } from '@/analytics';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

// docs/08: categories necessary / performance / marketing; reopened by the footer link.
const page = usePage();
const consent = computed(() => page.props.store?.consent);
// Open during SSR too: opening on mount made the banner the late LCP element.
const open = ref(!consent.value);
const custom = ref(false);
const prefs = ref({ performance: false, marketing: false });
const saving = ref(false);

const reopen = () => {
    prefs.value = { performance: !!consent.value?.performance, marketing: !!consent.value?.marketing };
    custom.value = true;
    open.value = true;
};

onMounted(() => {
    window.addEventListener('cookie-preferences', reopen);
});
onBeforeUnmount(() => window.removeEventListener('cookie-preferences', reopen));

const save = (choice) => {
    saving.value = true;
    router.post('/cookies/consentimento', choice, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            open.value = false;
            applyConsent(page.props.store);
        },
        onFinish: () => (saving.value = false),
    });
};
</script>

<template>
    <section
        v-if="open"
        role="dialog"
        aria-labelledby="cookie-title"
        class="fixed inset-x-0 bottom-0 z-50 border-t bg-bg p-4 shadow-card sm:bottom-4 sm:left-4 sm:right-auto sm:max-w-md sm:rounded-lg sm:border"
    >
        <h2 id="cookie-title" class="font-semibold">Sua privacidade</h2>
        <p class="mt-1 text-sm text-ink-muted">
            Usamos cookies necessários para a loja funcionar. Com a sua permissão, também usamos cookies de desempenho (Google Analytics) e
            de marketing (Meta). <Link href="/cookies" class="underline">Política de cookies</Link>
        </p>
        <fieldset v-if="custom" class="mt-3 space-y-2 text-sm">
            <legend class="sr-only">Categorias de cookies</legend>
            <label class="flex items-center gap-2"><input type="checkbox" checked disabled class="rounded" /> Necessários (sempre ativos)</label>
            <label class="flex items-center gap-2"><input v-model="prefs.performance" type="checkbox" class="rounded" /> Desempenho</label>
            <label class="flex items-center gap-2"><input v-model="prefs.marketing" type="checkbox" class="rounded" /> Marketing</label>
        </fieldset>
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            <button type="button" :disabled="saving" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast" @click="save({ performance: true, marketing: true })">
                Aceitar todos
            </button>
            <button type="button" :disabled="saving" class="min-h-10 rounded border px-4 font-semibold" @click="save({ performance: false, marketing: false })">
                Recusar opcionais
            </button>
            <button v-if="!custom" type="button" class="min-h-10 px-2 font-semibold underline" @click="custom = true">Personalizar</button>
            <button v-else type="button" :disabled="saving" class="min-h-10 rounded border px-4 font-semibold" @click="save(prefs)">Salvar escolhas</button>
        </div>
    </section>
</template>
