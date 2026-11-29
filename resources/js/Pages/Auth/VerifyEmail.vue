<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Confirme seu e-mail" />

        <div class="mb-4 text-sm text-ink-muted">
            Conta criada! Enviamos um link de confirmação para o seu e-mail. Clique nele para ativar a conta. Não recebeu? Podemos enviar outro.
        </div>

        <div
            class="mb-4 text-sm font-medium text-success"
            v-if="verificationLinkSent"
        >
            Enviamos um novo link de confirmação para o e-mail cadastrado.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Reenviar e-mail de confirmação
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="rounded text-sm text-ink-muted underline hover:text-ink focus:outline-none focus:ring-2 focus:ring-brand focus:ring-offset-2"
                    >Sair</Link
                >
            </div>
        </form>
    </GuestLayout>
</template>
