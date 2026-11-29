<script setup>
import { usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

// Shows the server's flash message (success / error) for a few seconds.
const page = usePage();
const message = ref(null);
let timer;

watch(
    () => page.props.flash,
    (flash) => {
        const text = flash?.error ?? flash?.success;
        if (!text) return;
        message.value = { text, error: !!flash.error };
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = null), 5000);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div aria-live="polite" class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex justify-center px-4 lg:bottom-6">
        <p
            v-if="message"
            class="pointer-events-auto flex max-w-md items-start gap-3 rounded px-4 py-3 text-sm shadow-card"
            :class="message.error ? 'bg-danger text-bg' : 'bg-ink text-bg'"
            :role="message.error ? 'alert' : 'status'"
        >
            <span class="flex-1">{{ message.text }}</span>
            <button type="button" class="-m-1 p-1" aria-label="Fechar aviso" @click="message = null">
                <X class="h-4 w-4" :stroke-width="2" />
            </button>
        </p>
    </div>
</template>
