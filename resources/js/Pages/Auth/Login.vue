<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GoogleButton from '@/Components/GoogleButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Entrar" />

        <h1 class="font-display text-2xl font-bold">Entrar</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Ainda não tem conta? <Link :href="route('register')" class="font-semibold text-brand hover:underline">Criar conta</Link>
        </p>

        <div v-if="status" class="mt-4 rounded bg-surface p-3 text-sm font-medium text-success" role="status">{{ status }}</div>

        <div class="mt-6">
            <GoogleButton />
        </div>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="E-mail" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required autofocus autocomplete="username" />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="password" value="Senha" />
                    <Link v-if="canResetPassword" :href="route('password.request')" class="text-sm font-medium text-brand hover:underline">Esqueci a senha</Link>
                </div>
                <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <label class="flex min-h-11 items-center gap-3 text-sm">
                <Checkbox v-model:checked="form.remember" name="remember" />
                Lembrar de mim
            </label>

            <PrimaryButton class="w-full" :disabled="form.processing">Entrar</PrimaryButton>
        </form>
    </GuestLayout>
</template>
