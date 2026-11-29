<script setup>
import InputError from '@/Components/InputError.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { maskCpf, maskPhone } from '@/masks';
import { Dialog, DialogPanel, DialogTitle } from '@headlessui/vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Download, ShieldAlert } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({ profile: Object, mustVerifyEmail: Boolean, status: String });

const inputClass = 'mt-1 block w-full rounded border-line focus:border-brand focus:ring-brand read-only:bg-surface';

const data = useForm({
    name: props.profile.name,
    email: props.profile.email,
    cpf: props.profile.cpf ?? '',
    phone: maskPhone(props.profile.phone ?? ''),
    birth_date: props.profile.birth_date ?? '',
    marketing_opt_in: props.profile.marketing_opt_in,
});

function saveData() {
    const payload = props.profile.cpf ? (({ cpf, ...rest }) => rest) : (d) => d;
    data.transform(payload).patch('/conta/dados', { preserveScroll: true });
}

const password = useForm({ current_password: '', password: '', password_confirmation: '' });
function savePassword() {
    password.put(route('password.update'), { preserveScroll: true, onSuccess: () => password.reset() });
}

const deleting = ref(false);
const destroy = useForm({ password: '', confirmation: '' });
function confirmDelete() {
    destroy.delete('/conta/dados', { preserveScroll: true, onFinish: () => destroy.reset() });
}
</script>

<template>
    <Head title="Meus dados" />

    <AccountLayout title="Meus dados">
        <div class="space-y-8">
            <form class="space-y-4 rounded-lg border bg-bg p-5" novalidate @submit.prevent="saveData">
                <h2 class="font-semibold">Dados pessoais</h2>
                <div>
                    <label for="name" class="block text-sm font-medium">Nome completo</label>
                    <input id="name" v-model="data.name" type="text" autocomplete="name" :class="inputClass" />
                    <InputError class="mt-1" :message="data.errors.name" />
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium">E-mail</label>
                    <input id="email" v-model="data.email" type="email" autocomplete="email" :class="inputClass" />
                    <p class="mt-1 text-xs text-ink-muted">Se trocar o e-mail, enviaremos um novo link de confirmação.</p>
                    <InputError class="mt-1" :message="data.errors.email" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="cpf" class="block text-sm font-medium">CPF</label>
                        <input
                            id="cpf"
                            :value="data.cpf"
                            type="text"
                            inputmode="numeric"
                            placeholder="000.000.000-00"
                            :readonly="!!profile.cpf"
                            :class="inputClass"
                            @input="data.cpf = maskCpf($event.target.value)"
                        />
                        <InputError class="mt-1" :message="data.errors.cpf" />
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium">Celular</label>
                        <input id="phone" :value="data.phone" type="tel" inputmode="numeric" autocomplete="tel-national" :class="inputClass" @input="data.phone = maskPhone($event.target.value)" />
                        <InputError class="mt-1" :message="data.errors.phone" />
                    </div>
                    <div>
                        <label for="birth_date" class="block text-sm font-medium">Nascimento</label>
                        <input id="birth_date" v-model="data.birth_date" type="date" autocomplete="bday" :class="inputClass" />
                        <InputError class="mt-1" :message="data.errors.birth_date" />
                    </div>
                </div>
                <fieldset class="border-t pt-4">
                    <legend class="font-semibold">Comunicação</legend>
                    <label class="mt-2 flex items-start gap-3 text-sm">
                        <input v-model="data.marketing_opt_in" type="checkbox" class="mt-0.5 h-5 w-5 rounded border-line text-brand focus:ring-brand" />
                        <span>Quero receber ofertas e novidades por e-mail. E-mails sobre os seus pedidos são sempre enviados.</span>
                    </label>
                </fieldset>
                <button type="submit" class="min-h-11 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60" :disabled="data.processing">
                    Salvar dados
                </button>
            </form>

            <form class="space-y-4 rounded-lg border bg-bg p-5" novalidate @submit.prevent="savePassword">
                <h2 class="font-semibold">{{ profile.has_password ? 'Trocar senha' : 'Criar senha' }}</h2>
                <p v-if="!profile.has_password" class="text-sm text-ink-muted">Você entra com o Google. Crie uma senha se quiser entrar também com e-mail.</p>
                <div v-if="profile.has_password">
                    <label for="current_password" class="block text-sm font-medium">Senha atual</label>
                    <input id="current_password" v-model="password.current_password" type="password" autocomplete="current-password" :class="inputClass" />
                    <InputError class="mt-1" :message="password.errors.current_password" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="new_password" class="block text-sm font-medium">Nova senha</label>
                        <input id="new_password" v-model="password.password" type="password" autocomplete="new-password" :class="inputClass" />
                        <InputError class="mt-1" :message="password.errors.password" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium">Confirme a nova senha</label>
                        <input id="password_confirmation" v-model="password.password_confirmation" type="password" autocomplete="new-password" :class="inputClass" />
                    </div>
                </div>
                <button type="submit" class="min-h-11 rounded border-2 border-ink px-6 font-semibold hover:bg-surface disabled:opacity-60" :disabled="password.processing">
                    Salvar senha
                </button>
            </form>

            <section class="rounded-lg border bg-bg p-5">
                <h2 class="font-semibold">Privacidade</h2>
                <p class="mt-1 text-sm text-ink-muted">Seus direitos pela LGPD: baixar uma cópia dos seus dados ou excluir a conta.</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="/conta/dados/exportar" class="inline-flex min-h-11 items-center gap-2 rounded border px-5 font-semibold hover:bg-surface">
                        <Download class="h-4 w-4" :stroke-width="2" /> Baixar meus dados
                    </a>
                    <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded border border-danger px-5 font-semibold text-danger hover:bg-surface" @click="deleting = true">
                        Excluir minha conta
                    </button>
                </div>
            </section>
        </div>

        <Dialog :open="deleting" class="relative z-50" @close="deleting = false">
            <div class="fixed inset-0 bg-overlay" aria-hidden="true" />
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <DialogPanel class="w-full max-w-md rounded-lg bg-bg p-6 shadow-card">
                    <DialogTitle class="flex items-center gap-2 text-lg font-semibold">
                        <ShieldAlert class="h-5 w-5 text-danger" :stroke-width="2" /> Excluir conta
                    </DialogTitle>
                    <p class="mt-2 text-sm text-ink-muted">
                        Seus dados pessoais, endereços e favoritos serão apagados e não será possível recuperar a conta.
                        Pedidos já feitos ficam guardados de forma anônima pelo prazo exigido pela lei fiscal.
                    </p>
                    <form class="mt-4" @submit.prevent="confirmDelete">
                        <template v-if="profile.has_password">
                            <label for="delete-password" class="block text-sm font-medium">Digite sua senha para confirmar</label>
                            <input id="delete-password" v-model="destroy.password" type="password" autocomplete="current-password" :class="inputClass" />
                            <InputError class="mt-1" :message="destroy.errors.password" />
                        </template>
                        <template v-else>
                            <label for="delete-confirmation" class="block text-sm font-medium">Digite EXCLUIR para confirmar</label>
                            <input id="delete-confirmation" v-model="destroy.confirmation" type="text" autocomplete="off" :class="inputClass" />
                            <InputError class="mt-1" :message="destroy.errors.confirmation" />
                        </template>
                        <div class="mt-5 flex gap-3">
                            <button type="submit" class="min-h-11 flex-1 rounded bg-danger font-semibold text-bg disabled:opacity-60" :disabled="destroy.processing">Excluir definitivamente</button>
                            <button type="button" class="min-h-11 flex-1 rounded border font-semibold" @click="deleting = false">Cancelar</button>
                        </div>
                    </form>
                </DialogPanel>
            </div>
        </Dialog>
    </AccountLayout>
</template>
