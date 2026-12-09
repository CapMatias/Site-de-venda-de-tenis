<script setup>
import InputError from '@/Components/InputError.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({ qr: String, secret: String, recoveryCodes: Array });

const form = useForm({ code: '' });
const submit = () => form.post('/admin/2fa/configurar', { onFinish: () => form.reset() });
</script>

<template>
    <Head title="Verificação em duas etapas" />

    <GuestLayout>
        <template v-if="recoveryCodes">
            <h1 class="font-display text-2xl font-bold">Pronto! 2FA ativado</h1>
            <p class="mt-2 text-sm text-ink-muted">Guarde estes códigos de recuperação em lugar seguro. Cada um funciona uma vez, se você perder o celular.</p>
            <ul class="mt-4 grid grid-cols-2 gap-2 rounded bg-surface p-4 font-mono text-sm">
                <li v-for="code in recoveryCodes" :key="code">{{ code }}</li>
            </ul>
            <Link href="/admin" class="mt-6 inline-flex min-h-12 w-full items-center justify-center rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover">Ir para o painel</Link>
        </template>

        <template v-else>
            <h1 class="font-display text-2xl font-bold">Ative a verificação em duas etapas</h1>
            <p class="mt-2 text-sm text-ink-muted">Obrigatória para toda a equipe. Leia o QR code com um app autenticador (Google Authenticator, Authy, 1Password) e digite o código de 6 dígitos.</p>
            <div class="mt-4 flex justify-center rounded bg-white p-4" v-html="qr" />
            <p class="mt-2 break-all text-center text-xs text-ink-muted">Sem câmera? Digite a chave: <span class="font-mono">{{ secret }}</span></p>
            <form class="mt-4" @submit.prevent="submit">
                <label for="code" class="text-sm font-medium">Código do app</label>
                <input id="code" v-model="form.code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="mt-1 block w-full rounded border-line text-center text-lg tracking-widest" />
                <InputError :message="form.errors.code" />
                <button type="submit" :disabled="form.processing" class="mt-4 min-h-12 w-full rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">Confirmar</button>
            </form>
        </template>
    </GuestLayout>
</template>