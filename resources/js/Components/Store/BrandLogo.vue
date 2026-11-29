<script setup>
import { Link, usePage } from '@inertiajs/vue3';

// Text logo until the client delivers the real one.
const page = usePage();
</script>

<template>
    <Link href="/" class="min-w-0 truncate font-display text-lg font-bold tracking-tight text-ink sm:text-2xl">
        {{ page.props.brand.name }}
    </Link>
</template>
