<script setup>
import BrandLogo from '@/Components/Store/BrandLogo.vue';
import { usePage } from '@inertiajs/vue3';
import { Lock } from 'lucide-vue-next';

// Checkout has its own layout: no store menu and no WhatsApp button (docs/05 §5.2).
const page = usePage();
</script>

<template>
    <div class="flex min-h-screen flex-col bg-surface font-sans text-ink">
        <header class="border-b bg-bg">
            <div class="container-store flex h-14 items-center justify-between sm:h-16">
                <BrandLogo />
                <p class="flex items-center gap-2 text-sm font-medium text-success">
                    <Lock class="h-4 w-4" :stroke-width="1.75" /> Compra segura
                </p>
            </div>
        </header>

        <main class="container-store flex-1 py-6 sm:py-10">
            <slot />
        </main>

        <footer class="border-t bg-bg">
            <p class="container-store py-4 text-xs text-ink-muted">
                {{ page.props.brand.legal.company_name }} · CNPJ {{ page.props.brand.legal.cnpj }} ·
                {{ page.props.brand.legal.address }}
            </p>
        </footer>
    </div>
</template>
