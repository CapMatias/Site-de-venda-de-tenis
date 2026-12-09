<script setup>
import GoogleButton from '@/Components/GoogleButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import TurnstileWidget from '@/Components/Store/TurnstileWidget.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { maskCpf, maskPhone, passwordScore } from '@/masks';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const form = useForm({
    name: '',
    email: '',
    cpf: '',
    phone: '',
    birth_date: '',
    password: '',
    password_confirmation: '',
    terms: false,
    marketing_opt_in: false, // LGPD: opt-in starts unchecked
    turnstile: '',
});

const strength = computed(() => passwordScore(form.password));
const strengthLabel = computed(() => ['', 'Fraca', 'Razoável', 'Boa', 'Forte'][strength.value]);
const strengthClass = computed(() => ['bg-line', 'bg-danger', 'bg-warning', 'bg-success', 'bg-success'][strength.value]);

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Criar conta" />

        <h1 class="font-display text-2xl font-bold">Criar conta</h1>
        <p class="mt-1 text-sm text-ink-muted">
            Já tem conta? <Link :href="route('login')" class="font-semibold text-brand hover:underline">Entrar</Link>
        </p>

        <div class="mt-6">
            <GoogleButton />
        </div>

        <form class="space-y-4" novalidate @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Nome completo" />
                <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus autocomplete="name" />
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="E-mail" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required autocomplete="email" />
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel for="cpf" value="CPF" />
                    <TextInput
                        id="cpf"
                        :model-value="form.cpf"
                        type="text"
                        inputmode="numeric"
                        placeholder="000.000.000-00"
                        class="mt-1 block w-full"
                        required
                        @update:model-value="form.cpf = maskCpf($event)"
                    />
                    <InputError class="mt-1" :message="form.errors.cpf" />
                </div>
                <div>
                    <InputLabel for="phone" value="Celular" />
                    <TextInput
                        id="phone"
                        :model-value="form.phone"
                        type="tel"
                        inputmode="numeric"
                        placeholder="(11) 91234-5678"
                        class="mt-1 block w-full"
                        required
                        autocomplete="tel-national"
                        @update:model-value="form.phone = maskPhone($event)"
                    />
                    <InputError class="mt-1" :message="form.errors.phone" />
                </div>
            </div>

            <div>
                <InputLabel for="birth_date" value="Data de nascimento (opcional)" />
                <TextInput id="birth_date" v-model="form.birth_date" type="date" class="mt-1 block w-full" autocomplete="bday" />
                <InputError class="mt-1" :message="form.errors.birth_date" />
            </div>

            <div>
                <InputLabel for="password" value="Senha" />
                <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" required autocomplete="new-password" aria-describedby="password-help" />
                <div class="mt-2 flex items-center gap-2" aria-live="polite">
                    <span class="grid flex-1 grid-cols-4 gap-1" aria-hidden="true">
                        <span v-for="i in 4" :key="i" class="h-1.5 rounded-full" :class="i <= strength ? strengthClass : 'bg-line'" />
                    </span>
                    <span v-if="strengthLabel" class="w-16 text-right text-xs font-medium">{{ strengthLabel }}</span>
                </div>
                <p id="password-help" class="mt-1 text-xs text-ink-muted">Mínimo de 8 caracteres, com letras e números.</p>
                <InputError class="mt-1" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Confirme a senha" />
                <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full" required autocomplete="new-password" />
                <InputError class="mt-1" :message="form.errors.password_confirmation" />
            </div>

            <div class="space-y-3 pt-2 text-sm">
                <label class="flex items-start gap-3">
                    <input v-model="form.terms" type="checkbox" class="mt-0.5 h-5 w-5 rounded border-line text-brand focus:ring-brand" required />
                    <span>
                        Li e aceito os <a href="/termos" target="_blank" class="font-semibold text-brand underline">Termos de uso</a> e a
                        <a href="/privacidade" target="_blank" class="font-semibold text-brand underline">Política de privacidade</a>.
                    </span>
                </label>
                <InputError :message="form.errors.terms" />
                <label class="flex items-start gap-3">
                    <input v-model="form.marketing_opt_in" type="checkbox" class="mt-0.5 h-5 w-5 rounded border-line text-brand focus:ring-brand" />
                    <span>Quero receber ofertas e novidades por e-mail. Você pode cancelar quando quiser.</span>
                </label>
            </div>

            <TurnstileWidget v-model="form.turnstile" />
            <InputError :message="form.errors.turnstile" />
            <PrimaryButton class="w-full" :disabled="form.processing">Criar conta</PrimaryButton>
        </form>
    </GuestLayout>
</template>
