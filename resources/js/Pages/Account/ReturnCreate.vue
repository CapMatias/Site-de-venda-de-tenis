<script setup>
import InputError from '@/Components/InputError.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const props = defineProps({ order: Object, items: Array, motives: Array, regretDays: Number });

// Per-item selection: quantity 0 means "not included".
const lines = reactive(Object.fromEntries(props.items.map((item) => [item.id, { quantity: 0, desired_variant_id: null }])));
const form = useForm({ motive: props.motives.find((m) => m.open)?.value ?? null, reason: '', items: [] });
const isExchange = computed(() => form.motive === 'exchange');

const submit = () =>
    form
        .transform((data) => ({
            ...data,
            items: Object.entries(lines)
                .filter(([, line]) => line.quantity > 0)
                .map(([id, line]) => ({ order_item_id: Number(id), quantity: line.quantity, desired_variant_id: isExchange.value ? line.desired_variant_id : null })),
        }))
        .post(`/conta/pedidos/${props.order.number}/troca`);
</script>

<template>
    <Head title="Trocar ou devolver" />

    <AccountLayout :title="`Trocar ou devolver · pedido #${order.number}`">
        <p class="text-sm text-ink-muted">Entregue em {{ order.delivered }}. Arrependimento em até {{ regretDays }} dias: aprovação na hora e frete de volta por nossa conta.</p>

        <form class="mt-6 space-y-6" @submit.prevent="submit">
            <fieldset>
                <legend class="font-semibold">Motivo</legend>
                <div class="mt-2 space-y-2">
                    <label v-for="motive in motives" :key="motive.value" class="flex min-h-11 items-center gap-3 rounded border px-3 text-sm" :class="{ 'opacity-50': !motive.open }">
                        <input v-model="form.motive" type="radio" :value="motive.value" :disabled="!motive.open" />
                        <span>{{ motive.label }} <span class="text-ink-muted">(até {{ motive.days }} dias{{ motive.open ? '' : ' · prazo encerrado' }})</span></span>
                    </label>
                </div>
                <InputError :message="form.errors.motive" />
            </fieldset>

            <fieldset>
                <legend class="font-semibold">Itens</legend>
                <ul class="mt-2 divide-y rounded-lg border">
                    <li v-for="item in items" :key="item.id" class="flex flex-wrap items-center gap-3 p-3 text-sm">
                        <img v-if="item.image" :src="item.image" :alt="item.name" width="48" height="48" class="h-12 w-12 rounded bg-surface object-contain" />
                        <p class="min-w-40 flex-1"><span class="font-medium">{{ item.name }}</span><br /><span class="text-ink-muted">{{ item.color }} · Tam. {{ item.size }}</span></p>
                        <label class="flex items-center gap-2">
                            Qtd.
                            <select v-model.number="lines[item.id].quantity" class="rounded border-line text-sm">
                                <option v-for="n in item.max + 1" :key="n" :value="n - 1">{{ n - 1 }}</option>
                            </select>
                        </label>
                        <label v-if="isExchange && lines[item.id].quantity > 0" class="flex w-full items-center gap-2 sm:w-auto">
                            Trocar por
                            <select v-model="lines[item.id].desired_variant_id" class="rounded border-line text-sm">
                                <option :value="null">Decido depois / vale-troca</option>
                                <option v-for="option in item.options" :key="option.id" :value="option.id">{{ option.label }}</option>
                            </select>
                        </label>
                    </li>
                </ul>
                <InputError :message="form.errors.items" />
            </fieldset>

            <div>
                <label for="reason" class="font-semibold">O que aconteceu?</label>
                <textarea id="reason" v-model="form.reason" rows="3" maxlength="500" class="mt-2 block w-full rounded border-line" />
                <InputError :message="form.errors.reason" />
            </div>

            <button type="submit" :disabled="form.processing" class="min-h-12 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">Enviar solicitação</button>
        </form>
    </AccountLayout>
</template>
