<script setup>
import FlashToast from '@/Components/FlashToast.vue';
import CookieBanner from '@/Components/Store/CookieBanner.vue';
import MiniCart from '@/Components/Store/MiniCart.vue';
import SiteFooter from '@/Components/Store/SiteFooter.vue';
import SiteHeader from '@/Components/Store/SiteHeader.vue';
import WhatsAppButton from '@/Components/Store/WhatsAppButton.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col bg-bg font-sans text-ink">
        <a href="#conteudo" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded focus:bg-bg focus:px-4 focus:py-2">
            Pular para o conteúdo
        </a>

        <SiteHeader />

        <main id="conteudo" class="flex-1">
            <slot />
        </main>

        <SiteFooter />

        <FlashToast />
        <MiniCart />

        <WhatsAppButton />
        <CookieBanner />
        <slot name="floating" />
    </div>
</template>
