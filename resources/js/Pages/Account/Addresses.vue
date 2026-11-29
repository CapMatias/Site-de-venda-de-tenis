<script setup>
import CepInput from '@/Components/CepInput.vue';
import InputError from '@/Components/InputError.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { MapPin, Plus } from 'lucide-vue-next';
import { nextTick, ref } from 'vue';

const props = defineProps({ addresses: Array, states: Array, max: Number });

const editing = ref(null); // null = closed, 'new' or address id
const locked = ref({ street: false, neighborhood: false, city: false, state: false });
const numberInput = ref(null);

const blank = () => ({
    label: '', recipient: '', cep: '', street: '', number: '', complement: '',
    neighborhood: '', city: '', state: '', ibge_code: null, is_default: false,
});
const form = useForm(blank());

function unlockAll() {
    locked.value = { street: false, neighborhood: false, city: false, state: false };
}

function open(address = null) {
    form.clearErrors();
    unlockAll();
    if (address) {
        Object.assign(form, { ...blank(), ...address, cep: address.cep.replace(/(\d{5})(\d{3})/, '$1-$2') });
        editing.value = address.id;
    } else {
        Object.assign(form, blank());
        form.is_default = props.addresses.length === 0;
        editing.value = 'new';
    }
}

async function onCepFound(data) {
    Object.assign(form, {
        street: data.street || form.street,
        neighborhood: data.neighborhood || form.neighborhood,
        city: data.city,
        state: data.state,
        ibge_code: data.ibge_code,
    });
    // City-wide CEP: street and neighborhood stay editable.
    locked.value = { street: !data.generic, neighborhood: !data.generic && !!data.neighborhood, city: true, state: true };
    await nextTick();
    numberInput.value?.focus();
}

function save() {
    const options = { preserveScroll: true, onSuccess: () => (editing.value = null) };
    editing.value === 'new' ? form.post('/conta/enderecos', options) : form.put(`/conta/enderecos/${editing.value}`, options);
}

function remove(address) {
    if (confirm(`Excluir o endereço "${address.label || address.street}"?`)) {
        router.delete(`/conta/enderecos/${address.id}`, { preserveScroll: true });
    }
}

const formatCep = (cep) => cep.replace(/(\d{5})(\d{3})/, '$1-$2');
const inputClass = 'mt-1 block w-full rounded border-line focus:border-brand focus:ring-brand read-only:bg-surface';
</script>

<template>
    <Head title="Endereços" />

    <AccountLayout title="Endereços">
        <ul class="grid gap-4 sm:grid-cols-2">
            <li v-for="address in addresses" :key="address.id" class="flex flex-col rounded-lg border bg-bg p-5">
                <div class="flex items-start justify-between gap-2">
                    <p class="flex items-center gap-2 font-semibold"><MapPin class="h-4 w-4 text-brand" :stroke-width="2" /> {{ address.label || 'Endereço' }}</p>
                    <span v-if="address.is_default" class="rounded-sm bg-surface px-2 py-0.5 text-xs font-semibold text-success">Padrão</span>
                </div>
                <p class="mt-2 text-sm">{{ address.recipient }}</p>
                <p class="text-sm text-ink-muted">
                    {{ address.street }}, {{ address.number }}<span v-if="address.complement"> – {{ address.complement }}</span><br />
                    {{ address.neighborhood }} · {{ address.city }}/{{ address.state }} · CEP {{ formatCep(address.cep) }}
                </p>
                <div class="mt-4 flex flex-wrap gap-3 text-sm font-semibold">
                    <button type="button" class="min-h-9 text-brand hover:underline" @click="open(address)">Editar</button>
                    <button v-if="!address.is_default" type="button" class="min-h-9 text-brand hover:underline" @click="router.post(`/conta/enderecos/${address.id}/padrao`, {}, { preserveScroll: true })">
                        Tornar padrão
                    </button>
                    <button type="button" class="min-h-9 text-danger hover:underline" @click="remove(address)">Excluir</button>
                </div>
            </li>
        </ul>

        <p v-if="!addresses.length && editing === null" class="rounded-lg bg-surface p-6 text-sm text-ink-muted">Você ainda não tem endereços salvos.</p>

        <button
            v-if="editing === null && addresses.length < max"
            type="button"
            class="mt-6 inline-flex min-h-11 items-center gap-2 rounded border-2 border-ink px-5 font-semibold hover:bg-surface"
            @click="open()"
        >
            <Plus class="h-4 w-4" :stroke-width="2" /> Adicionar endereço
        </button>

        <form v-if="editing !== null" class="mt-6 space-y-4 rounded-lg border bg-bg p-5" novalidate @submit.prevent="save">
            <h2 class="font-semibold">{{ editing === 'new' ? 'Novo endereço' : 'Editar endereço' }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <CepInput id="address-cep" v-model="form.cep" :error="form.errors.cep" @found="onCepFound" @failed="unlockAll" />
                </div>
                <div>
                    <label for="label" class="block text-sm font-medium">Apelido (opcional)</label>
                    <input id="label" v-model="form.label" type="text" placeholder="Casa, Trabalho…" :class="inputClass" />
                </div>
            </div>
            <div>
                <label for="recipient" class="block text-sm font-medium">Destinatário</label>
                <input id="recipient" v-model="form.recipient" type="text" autocomplete="name" :class="inputClass" />
                <InputError class="mt-1" :message="form.errors.recipient" />
            </div>
            <div>
                <label for="street" class="block text-sm font-medium">Rua</label>
                <input id="street" v-model="form.street" type="text" autocomplete="address-line1" :readonly="locked.street" :class="inputClass" />
                <InputError class="mt-1" :message="form.errors.street" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="number" class="block text-sm font-medium">Número</label>
                    <input id="number" ref="numberInput" v-model="form.number" type="text" :class="inputClass" />
                    <InputError class="mt-1" :message="form.errors.number" />
                </div>
                <div>
                    <label for="complement" class="block text-sm font-medium">Complemento</label>
                    <input id="complement" v-model="form.complement" type="text" autocomplete="address-line2" :class="inputClass" />
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-[1fr_1fr_100px]">
                <div>
                    <label for="neighborhood" class="block text-sm font-medium">Bairro</label>
                    <input id="neighborhood" v-model="form.neighborhood" type="text" :readonly="locked.neighborhood" :class="inputClass" />
                    <InputError class="mt-1" :message="form.errors.neighborhood" />
                </div>
                <div>
                    <label for="city" class="block text-sm font-medium">Cidade</label>
                    <input id="city" v-model="form.city" type="text" autocomplete="address-level2" :readonly="locked.city" :class="inputClass" />
                    <InputError class="mt-1" :message="form.errors.city" />
                </div>
                <div>
                    <label for="state" class="block text-sm font-medium">UF</label>
                    <select id="state" v-model="form.state" :disabled="locked.state" :class="inputClass">
                        <option value="" disabled>UF</option>
                        <option v-for="uf in states" :key="uf" :value="uf">{{ uf }}</option>
                    </select>
                    <InputError class="mt-1" :message="form.errors.state" />
                </div>
            </div>
            <label class="flex min-h-11 items-center gap-3 text-sm">
                <input v-model="form.is_default" type="checkbox" class="h-5 w-5 rounded border-line text-brand focus:ring-brand" />
                Usar como endereço padrão
            </label>
            <div class="flex gap-3">
                <button type="submit" class="min-h-11 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60" :disabled="form.processing">Salvar</button>
                <button type="button" class="min-h-11 rounded border px-6 font-semibold" @click="editing = null">Cancelar</button>
            </div>
        </form>
    </AccountLayout>
</template>
