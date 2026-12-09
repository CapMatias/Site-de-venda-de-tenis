<script setup>
import InputError from '@/Components/InputError.vue';
import JsonLd from '@/Components/JsonLd.vue';
import Breadcrumbs from '@/Components/Store/Breadcrumbs.vue';
import TurnstileWidget from '@/Components/Store/TurnstileWidget.vue';
import StoreLayout from '@/Layouts/StoreLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    page: Object, // { slug, title, description, body } — body sanitized on save (App\Support\HtmlSanitizer)
    canonical: String,
    faq: Array,
});

const whatsapp = computed(() => usePage().props.store?.whatsapp);
const faqLd = computed(() => ({
    '@type': 'FAQPage',
    mainEntity: props.faq.map((item) => ({ '@type': 'Question', name: item.q, acceptedAnswer: { '@type': 'Answer', text: item.a } })),
}));

const form = useForm({ name: '', email: '', order: '', message: '', website: '', turnstile: '' });
const send = () => form.post('/contato', { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <Head :title="page.title">
        <meta head-key="description" name="description" :content="page.description" />
        <link head-key="canonical" rel="canonical" :href="canonical" />
        <meta head-key="og:title" property="og:title" :content="page.title" />
        <meta head-key="og:type" property="og:type" content="website" />
    </Head>
    <JsonLd v-if="faq?.length" id="faq" :data="faqLd" />

    <StoreLayout>
        <div class="container-store max-w-3xl py-6">
            <Breadcrumbs :items="[{ label: page.title, url: `/${page.slug}` }]" />
            <h1 class="mt-4 font-display text-2xl font-bold sm:text-3xl">{{ page.title }}</h1>
            <div class="prose-store mt-2 text-ink-muted" v-html="page.body" />

            <template v-if="page.slug === 'contato'">
                <a
                    v-if="whatsapp"
                    :href="`https://wa.me/${whatsapp.number}?text=${encodeURIComponent(whatsapp.message)}`"
                    target="_blank"
                    rel="noopener"
                    class="mt-4 inline-flex min-h-11 items-center rounded border px-4 font-semibold hover:border-brand"
                >
                    Falar no WhatsApp
                </a>

                <form class="mt-8 grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="send">
                    <h2 class="font-display text-xl font-bold sm:col-span-2">Envie uma mensagem</h2>
                    <label class="text-sm font-medium">
                        Nome
                        <input v-model="form.name" type="text" autocomplete="name" required maxlength="120" class="mt-1 w-full rounded border-line" />
                        <InputError :message="form.errors.name" />
                    </label>
                    <label class="text-sm font-medium">
                        E-mail
                        <input v-model="form.email" type="email" autocomplete="email" required maxlength="180" class="mt-1 w-full rounded border-line" />
                        <InputError :message="form.errors.email" />
                    </label>
                    <label class="text-sm font-medium sm:col-span-2">
                        Número do pedido (opcional)
                        <input v-model="form.order" type="text" maxlength="30" class="mt-1 w-full rounded border-line" />
                        <InputError :message="form.errors.order" />
                    </label>
                    <label class="text-sm font-medium sm:col-span-2">
                        Mensagem
                        <textarea v-model="form.message" rows="5" required maxlength="3000" class="mt-1 w-full rounded border-line" />
                        <InputError :message="form.errors.message" />
                    </label>
                    <!-- Honeypot for bots; hidden from people and screen readers -->
                    <input v-model="form.website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="absolute -left-[9999px] h-px w-px" />
                    <div class="sm:col-span-2">
                        <TurnstileWidget v-model="form.turnstile" />
                        <InputError :message="form.errors.turnstile" />
                    </div>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="min-h-11 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60 sm:col-span-2 sm:justify-self-start"
                    >
                        Enviar mensagem
                    </button>
                </form>
            </template>
        </div>
    </StoreLayout>
</template>
