<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    messages: { type: Array, default: () => [] },
});

const current = ref(0);
let timer;

onMounted(() => {
    if (props.messages.length > 1) {
        timer = setInterval(() => {
            current.value = (current.value + 1) % props.messages.length;
        }, 5000);
    }
});

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div v-if="messages.length" class="bg-ink text-center text-xs font-medium text-bg sm:text-sm">
        <p class="container-store py-2" aria-live="polite">{{ messages[current] }}</p>
    </div>
</template>
