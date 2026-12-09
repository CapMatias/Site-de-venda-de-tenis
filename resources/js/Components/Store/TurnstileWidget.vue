<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

// Cloudflare Turnstile (docs/08). Renders nothing until TURNSTILE_* keys are set.
const emit = defineEmits(['update:modelValue']);
const siteKey = usePage().props.store?.turnstile;
const el = ref(null);
let widgetId = null;
let stopListening = null;

const load = () =>
    window.turnstile
        ? Promise.resolve()
        : new Promise((resolve) => {
              const script = document.createElement('script');
              script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
              script.async = true;
              script.onload = resolve;
              document.head.appendChild(script);
          });

onMounted(async () => {
    if (!siteKey) return;
    await load();
    widgetId = window.turnstile.render(el.value, {
        sitekey: siteKey,
        language: 'pt-br',
        callback: (token) => emit('update:modelValue', token),
        'expired-callback': () => emit('update:modelValue', ''),
    });
    // Tokens are single use: get a fresh one after every submit.
    stopListening = router.on('finish', () => {
        emit('update:modelValue', '');
        window.turnstile.reset(widgetId);
    });
});

onBeforeUnmount(() => {
    stopListening?.();
    if (widgetId !== null) window.turnstile?.remove(widgetId);
});
</script>

<template>
    <div v-if="siteKey" ref="el" class="min-h-[65px]" />
</template>
