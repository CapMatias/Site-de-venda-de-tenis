<script setup>
import InputError from '@/Components/InputError.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

const props = defineProps({ color: { type: Object, required: true } });

const form = useForm({ name: props.color.name, hex: props.color.hex ?? '#000000', price: props.color.price, sale_price: props.color.sale_price ?? '', position: props.color.position });
const save = () => form.put(`/admin/cores/${props.color.id}`, { preserveScroll: true });
const destroy = () => confirm(`Excluir a cor ${props.color.name} com fotos e tamanhos?`) && router.delete(`/admin/cores/${props.color.id}`, { preserveScroll: true });

const photos = useForm({ photos: [] });
const upload = (event) => {
    photos.photos = Array.from(event.target.files);
    photos.post(`/admin/cores/${props.color.id}/fotos`, { forceFormData: true, preserveScroll: true, onFinish: () => (event.target.value = '') });
};
const image = (img, data) => router.put(`/admin/fotos/${img.id}`, data, { preserveScroll: true });
const removeImage = (img) => confirm('Remover esta foto?') && router.delete(`/admin/fotos/${img.id}`, { preserveScroll: true });

const range = reactive({ from: 34, to: 44 });
const generate = () => router.post(`/admin/cores/${props.color.id}/grade`, range, { preserveScroll: true });
const grid = useForm({ rows: props.color.variants.map((v) => ({ ...v })) });
const saveGrid = () => grid.put(`/admin/cores/${props.color.id}/grade`, { preserveScroll: true });
const rowError = (i, field) => grid.errors[`rows.${i}.${field}`];
</script>

<template>
    <section class="rounded-lg border bg-bg p-4">
        <form class="grid gap-3 sm:grid-cols-[1fr_6rem_8rem_8rem_auto] sm:items-end" @submit.prevent="save">
            <div>
                <label :for="`c-name-${color.id}`" class="text-sm font-medium">Cor</label>
                <input :id="`c-name-${color.id}`" v-model="form.name" class="mt-1 block w-full rounded border-line" />
                <InputError :message="form.errors.name" />
            </div>
            <div>
                <label :for="`c-hex-${color.id}`" class="text-sm font-medium">Amostra</label>
                <input :id="`c-hex-${color.id}`" v-model="form.hex" type="color" class="mt-1 block h-10 w-full rounded border-line" />
            </div>
            <div>
                <label :for="`c-price-${color.id}`" class="text-sm font-medium">Preço de (R$)</label>
                <input :id="`c-price-${color.id}`" v-model="form.price" type="number" step="0.01" min="0.01" class="mt-1 block w-full rounded border-line" />
                <InputError :message="form.errors.price" />
            </div>
            <div>
                <label :for="`c-sale-${color.id}`" class="text-sm font-medium">Preço por (R$)</label>
                <input :id="`c-sale-${color.id}`" v-model="form.sale_price" type="number" step="0.01" min="0.01" class="mt-1 block w-full rounded border-line" />
                <InputError :message="form.errors.sale_price" />
            </div>
            <div class="flex gap-2">
                <button type="submit" :disabled="form.processing" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast hover:bg-brand-hover">Salvar</button>
                <button type="button" class="inline-flex min-h-10 min-w-10 items-center justify-center rounded border text-danger" :aria-label="`Excluir cor ${color.name}`" @click="destroy">
                    <Trash2 class="h-4 w-4" />
                </button>
            </div>
        </form>

        <h3 class="mt-5 text-sm font-semibold">Fotos</h3>
        <ul class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
            <li v-for="(img, i) in color.images" :key="img.id" class="rounded border p-2">
                <img :src="img.path" :alt="img.alt ?? ''" class="aspect-square w-full rounded bg-surface object-contain" />
                <label :for="`alt-${img.id}`" class="sr-only">Texto alternativo</label>
                <input :id="`alt-${img.id}`" :value="img.alt" placeholder="Texto alternativo" class="mt-2 block w-full rounded border-line text-xs" @change="image(img, { alt: $event.target.value })" />
                <div class="mt-1 flex justify-between">
                    <button type="button" :disabled="i === 0" class="inline-flex h-9 w-9 items-center justify-center disabled:opacity-30" aria-label="Mover para antes" @click="image(img, { move: 'up' })"><ArrowUp class="h-4 w-4" /></button>
                    <button type="button" :disabled="i === color.images.length - 1" class="inline-flex h-9 w-9 items-center justify-center disabled:opacity-30" aria-label="Mover para depois" @click="image(img, { move: 'down' })"><ArrowDown class="h-4 w-4" /></button>
                    <button type="button" class="inline-flex h-9 w-9 items-center justify-center text-danger" aria-label="Remover foto" @click="removeImage(img)"><Trash2 class="h-4 w-4" /></button>
                </div>
            </li>
        </ul>
        <label class="mt-2 inline-flex min-h-10 cursor-pointer items-center rounded border px-3 text-sm font-medium">
            {{ photos.processing ? 'Enviando…' : 'Adicionar fotos' }}
            <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="upload" />
        </label>
        <InputError :message="photos.errors.photos || Object.values(photos.errors)[0]" />

        <div class="mt-5 flex flex-wrap items-end gap-2">
            <h3 class="mr-auto text-sm font-semibold">Grade de tamanhos</h3>
            <label class="text-sm">Do <input v-model.number="range.from" type="number" min="15" max="50" class="w-20 rounded border-line text-sm" /></label>
            <label class="text-sm">ao <input v-model.number="range.to" type="number" min="15" max="50" class="w-20 rounded border-line text-sm" /></label>
            <button type="button" class="min-h-10 rounded border px-3 text-sm font-medium" @click="generate">Gerar tamanhos</button>
        </div>
        <form v-if="grid.rows.length" class="mt-2" @submit.prevent="saveGrid">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-ink-muted">
                        <tr><th class="p-1">Tam.</th><th class="p-1">SKU</th><th class="p-1">EAN</th><th class="p-1">Estoque</th><th class="p-1">Reserv.</th><th class="p-1">Peso (g)</th><th class="p-1">A×L×C (cm)</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, i) in grid.rows" :key="row.id">
                            <td class="p-1 font-semibold">{{ row.size }}</td>
                            <td class="p-1"><input v-model="row.sku" :aria-label="`SKU ${row.size}`" class="w-40 rounded border-line text-sm" /><InputError :message="rowError(i, 'sku')" /></td>
                            <td class="p-1"><input v-model="row.ean" :aria-label="`EAN ${row.size}`" inputmode="numeric" class="w-36 rounded border-line text-sm" /><InputError :message="rowError(i, 'ean')" /></td>
                            <td class="p-1"><input v-model.number="row.stock" :aria-label="`Estoque ${row.size}`" type="number" min="0" class="w-20 rounded border-line text-sm" /></td>
                            <td class="p-1 tabular-nums text-ink-muted">{{ row.reserved }}</td>
                            <td class="p-1"><input v-model.number="row.weight_grams" :aria-label="`Peso ${row.size}`" type="number" class="w-20 rounded border-line text-sm" /></td>
                            <td class="whitespace-nowrap p-1">
                                <input v-model.number="row.height_cm" :aria-label="`Altura ${row.size}`" type="number" class="w-14 rounded border-line text-sm" />
                                <input v-model.number="row.width_cm" :aria-label="`Largura ${row.size}`" type="number" class="w-14 rounded border-line text-sm" />
                                <input v-model.number="row.length_cm" :aria-label="`Comprimento ${row.size}`" type="number" class="w-14 rounded border-line text-sm" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <button type="submit" :disabled="grid.processing" class="mt-2 min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast hover:bg-brand-hover">Salvar grade</button>
        </form>
    </section>
</template>