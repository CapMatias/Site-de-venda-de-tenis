<script setup>
import InputError from '@/Components/InputError.vue';
import Panel from '@/Components/Admin/Panel.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({ members: Array, roles: Array, permissions: Array });
const me = usePage().props.auth.user.id;

const invite = useForm({ name: '', email: '', role: props.roles.find((r) => !r.locked)?.name ?? '' });
const sendInvite = () => invite.post('/admin/equipe', { preserveScroll: true, onSuccess: () => invite.reset('name', 'email') });

const update = (member, data, confirmText) => {
    if (confirmText && !confirm(confirmText)) return;
    router.patch(`/admin/equipe/${member.id}`, data, { preserveScroll: true });
};
const remove = (member) => confirm(`Remover ${member.name} da equipe?`) && router.delete(`/admin/equipe/${member.id}`, { preserveScroll: true });

// Role editor (new role when editing.id is null).
const editing = ref(null);
const roleForm = useForm({ name: '', permissions: [] });
const editRole = (role) => {
    editing.value = role ?? { id: null };
    roleForm.name = role?.name ?? '';
    roleForm.permissions = [...(role?.permissions ?? [])];
    roleForm.clearErrors();
};
const saveRole = () => {
    const options = { preserveScroll: true, onSuccess: () => (editing.value = null) };
    editing.value.id ? roleForm.put(`/admin/perfis/${editing.value.id}`, options) : roleForm.post('/admin/perfis', options);
};
const deleteRole = (role) => confirm(`Excluir o perfil ${role.name}?`) && router.delete(`/admin/perfis/${role.id}`, { preserveScroll: true });
</script>

<template>
    <Head title="Equipe" />

    <AdminLayout title="Equipe e perfis">
        <div class="grid gap-4 xl:grid-cols-[1fr_380px]">
            <Panel title="Pessoas">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-ink-muted">
                            <tr><th class="py-2">Nome</th><th>Perfil</th><th>2FA</th><th class="text-right">Ações</th></tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="member in members" :key="member.id" :class="{ 'opacity-60': !member.active }">
                                <td class="py-2">
                                    <p class="font-medium">{{ member.name }}</p>
                                    <p class="text-xs text-ink-muted">{{ member.email }}{{ member.active ? '' : ' · desativado' }}</p>
                                </td>
                                <td>
                                    <select
                                        :value="member.role"
                                        :disabled="member.id === me"
                                        :aria-label="`Perfil de ${member.name}`"
                                        class="rounded border-line text-sm"
                                        @change="update(member, { role: $event.target.value })"
                                    >
                                        <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                                    </select>
                                </td>
                                <td>{{ member.two_factor ? 'Ativo' : 'Pendente' }}</td>
                                <td class="space-x-2 whitespace-nowrap text-right">
                                    <template v-if="member.id !== me">
                                        <button type="button" class="min-h-10 text-sm font-medium text-brand" @click="update(member, { active: !member.active }, member.active ? `Desativar ${member.name}? As sessões serão encerradas.` : null)">
                                            {{ member.active ? 'Desativar' : 'Reativar' }}
                                        </button>
                                        <button v-if="member.two_factor" type="button" class="min-h-10 text-sm font-medium text-brand" @click="update(member, { reset_two_factor: true }, `Redefinir o 2FA de ${member.name}?`)">Redefinir 2FA</button>
                                        <button type="button" class="min-h-10 text-sm font-medium text-danger" @click="remove(member)">Remover</button>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </Panel>

            <Panel title="Convidar">
                <form class="space-y-3" @submit.prevent="sendInvite">
                    <div>
                        <label for="inv-name" class="text-sm font-medium">Nome</label>
                        <input id="inv-name" v-model="invite.name" class="mt-1 block w-full rounded border-line" />
                        <InputError :message="invite.errors.name" />
                    </div>
                    <div>
                        <label for="inv-email" class="text-sm font-medium">E-mail</label>
                        <input id="inv-email" v-model="invite.email" type="email" class="mt-1 block w-full rounded border-line" />
                        <InputError :message="invite.errors.email" />
                    </div>
                    <div>
                        <label for="inv-role" class="text-sm font-medium">Perfil</label>
                        <select id="inv-role" v-model="invite.role" class="mt-1 block w-full rounded border-line">
                            <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
                        </select>
                    </div>
                    <button type="submit" :disabled="invite.processing" class="min-h-11 w-full rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">Enviar convite</button>
                </form>
            </Panel>
        </div>

        <Panel title="Perfis" class="mt-4">
            <template #actions>
                <button type="button" class="min-h-10 rounded border px-3 text-sm font-medium" @click="editRole(null)">Novo perfil</button>
            </template>
            <ul class="divide-y text-sm">
                <li v-for="role in roles" :key="role.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                    <div>
                        <p class="font-medium">{{ role.name }}</p>
                        <p class="text-xs text-ink-muted">{{ role.locked ? 'Todas as permissões' : `${role.permissions.length} permissões` }}</p>
                    </div>
                    <div v-if="!role.locked" class="space-x-3">
                        <button type="button" class="min-h-10 font-medium text-brand" @click="editRole(role)">Editar</button>
                        <button type="button" class="min-h-10 font-medium text-danger" @click="deleteRole(role)">Excluir</button>
                    </div>
                </li>
            </ul>

            <form v-if="editing" class="mt-4 rounded border p-4" @submit.prevent="saveRole">
                <label for="role-name" class="text-sm font-medium">Nome do perfil</label>
                <input id="role-name" v-model="roleForm.name" class="mt-1 block w-full max-w-sm rounded border-line" />
                <InputError :message="roleForm.errors.name" />
                <fieldset class="mt-3">
                    <legend class="text-sm font-medium">Permissões</legend>
                    <div class="mt-2 grid gap-1 sm:grid-cols-2">
                        <label v-for="p in permissions" :key="p.name" class="flex min-h-9 items-center gap-2 text-sm">
                            <input v-model="roleForm.permissions" type="checkbox" :value="p.name" class="rounded border-line" /> {{ p.label }}
                        </label>
                    </div>
                </fieldset>
                <div class="mt-3 flex gap-2">
                    <button type="submit" :disabled="roleForm.processing" class="min-h-11 rounded bg-brand px-5 font-semibold text-brand-contrast hover:bg-brand-hover">Salvar perfil</button>
                    <button type="button" class="min-h-11 px-3 text-sm" @click="editing = null">Cancelar</button>
                </div>
            </form>
        </Panel>
    </AdminLayout>
</template>