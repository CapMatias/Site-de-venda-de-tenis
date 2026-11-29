<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center rounded border border-line bg-bg min-h-11 justify-center px-6 text-sm font-semibold text-ink shadow-sm transition duration-150 ease-in-out hover:bg-surface focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2 disabled:opacity-25"
    >
        <slot />
    </button>
</template>
