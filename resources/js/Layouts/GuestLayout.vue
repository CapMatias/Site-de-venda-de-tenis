<script setup>
import FlashToast from '@/Components/FlashToast.vue';
import BrandLogo from '@/Components/Store/BrandLogo.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-surface px-4 pt-10 font-sans text-ink sm:justify-center sm:pt-0">
        <BrandLogo />

        <div class="mt-6 w-full overflow-hidden rounded-lg bg-bg px-6 py-6 shadow-card sm:max-w-md">
            <slot />
        </div>

        <FlashToast />
    </div>
</template>
