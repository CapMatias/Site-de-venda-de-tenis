<script setup>
import InputError from '@/Components/InputError.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const recovery = ref(false);
const form = useForm({ code: '' });
const submit = () => form.post('/admin/2fa', { onFinish: () => form.reset() });
</script>

<template>
    <Head title="Verificação em duas etapas" />

    <GuestLayout>
        <h1 class="font-display text-2xl font-bold">Confirme que é você</h1>
        <p class="mt-2 text-sm text-ink-muted">{{ recovery ? 'Digite um dos seus códigos de recuperação.' : 'Digite o código de 6 dígitos do seu app autenticador.' }}</p>
        <form class="mt-4" @submit.prevent="submit">
            <label for="code" class="text-sm font-medium">{{ recovery ? 'Código de recuperação' : 'Código' }}</label>
            <input
                id="code"
                v-model="form.code"
                :inputmode="recovery ? 'text' : 'numeric'"
                autocomplete="one-time-code"
                autofocus
                class="mt-1 block w-full rounded border-line text-center text-lg tracking-widest"
            />
            <InputError :message="form.errors.code" />
            <button type="submit" :disabled="form.processing" class="mt-4 min-h-12 w-full rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">Entrar no painel</button>
        </form>
        <button type="button" class="mt-3 min-h-11 text-sm font-medium text-brand underline" @click="recovery = !recovery">
            {{ recovery ? 'Usar o app autenticador' : 'Perdi o celular: usar código de recuperação' }}
        </button>
    </GuestLayout>
</template>