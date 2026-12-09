<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Lock } from 'lucide-vue-next';
import { computed } from 'vue';
import { footerLinks, paymentMethods } from '@/navigation';

const page = usePage();
const brand = computed(() => page.props.brand);
const whatsapp = computed(() => page.props.store?.whatsapp);
const cookiePreferences = () => window.dispatchEvent(new Event('cookie-preferences'));
const year = new Date().getFullYear();
const socials = computed(() =>
    [
        { label: 'Instagram', href: brand.value.social.instagram },
        { label: 'TikTok', href: brand.value.social.tiktok },
        { label: 'YouTube', href: brand.value.social.youtube },
    ].filter((s) => s.href),
);
</script>

<template>
    <footer class="mt-16 border-t bg-surface text-sm">
        <div class="container-store grid gap-8 py-10 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-display text-lg font-bold">{{ brand.name }}</p>
                <p class="mt-2 text-ink-muted">{{ brand.tagline }}</p>
                <ul v-if="socials.length" class="mt-4 flex gap-4">
                    <li v-for="s in socials" :key="s.label">
                        <a :href="s.href" target="_blank" rel="noopener" class="font-medium hover:text-brand">{{ s.label }}</a>
                    </li>
                </ul>
            </div>

            <nav aria-labelledby="footer-institutional">
                <h2 id="footer-institutional" class="font-semibold">Institucional</h2>
                <ul class="mt-3 space-y-2">
                    <li v-for="l in footerLinks.institutional" :key="l.href">
                        <Link :href="l.href" class="text-ink-muted hover:text-brand">{{ l.label }}</Link>
                    </li>
                    <li>
                        <button type="button" class="text-ink-muted hover:text-brand" @click="cookiePreferences">Preferências de cookies</button>
                    </li>
                </ul>
            </nav>

            <nav aria-labelledby="footer-help">
                <h2 id="footer-help" class="font-semibold">Ajuda</h2>
                <ul class="mt-3 space-y-2">
                    <li v-for="l in footerLinks.help" :key="l.href">
                        <Link :href="l.href" class="text-ink-muted hover:text-brand">{{ l.label }}</Link>
                    </li>
                </ul>
            </nav>

            <div>
                <h2 class="font-semibold">Atendimento</h2>
                <ul class="mt-3 space-y-2 text-ink-muted">
                    <li>
                        <a :href="`mailto:${brand.contact.email}`" class="hover:text-brand">{{ brand.contact.email }}</a>
                    </li>
                    <li v-if="whatsapp">
                        <a :href="`https://wa.me/${whatsapp.number}`" target="_blank" rel="noopener" class="hover:text-brand">
                            WhatsApp
                        </a>
                    </li>
                    <li>{{ brand.contact.hours }}</li>
                </ul>
            </div>
        </div>

        <div class="border-t">
            <div class="container-store flex flex-col gap-4 py-6 lg:flex-row lg:items-center lg:justify-between">
                <ul class="flex flex-wrap gap-2" aria-label="Formas de pagamento">
                    <li
                        v-for="m in paymentMethods"
                        :key="m"
                        class="rounded-sm border bg-bg px-2 py-1 text-xs font-semibold text-ink-muted"
                    >
                        {{ m }}
                    </li>
                </ul>
                <p class="flex items-center gap-2 text-xs font-medium text-ink-muted">
                    <Lock class="h-4 w-4" :stroke-width="1.75" /> Site seguro · compra protegida
                </p>
            </div>
        </div>

        <!-- Decreto 7.962/2013: company name, CNPJ and address must be visible -->
        <div class="border-t">
            <p class="container-store py-4 text-xs text-ink-muted">
                © {{ year }} {{ brand.legal.company_name }} · CNPJ {{ brand.legal.cnpj }} · {{ brand.legal.address }}
            </p>
        </div>
    </footer>
</template>
