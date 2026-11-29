<script setup>
import { reactive, watch } from 'vue';

// Desktop: applies on every change. Mobile (instant=false): applies on "Aplicar" (docs/03 §3.3).
const props = defineProps({
    facets: { type: Object, required: true },
    filters: { type: Object, required: true }, // current URL params
    instant: { type: Boolean, default: true },
});

const emit = defineEmits(['apply']);

const MULTI = ['tamanho', 'genero', 'categoria', 'marca', 'cor'];
const TITLES = { tamanho: 'Tamanho', genero: 'Gênero', categoria: 'Categoria', marca: 'Marca', cor: 'Cor', desconto: 'Desconto' };

const state = reactive({});

function load() {
    for (const group of MULTI) state[group] = props.filters[group] ? props.filters[group].split(',') : [];
    state.desconto = props.filters.desconto ?? '';
    state.disponivel = props.filters.disponivel === '1';
    state.preco_min = props.filters.preco_min ?? '';
    state.preco_max = props.filters.preco_max ?? '';
}
load();
watch(() => props.filters, load);

function toQuery() {
    const query = {};
    for (const group of MULTI) if (state[group].length) query[group] = state[group].join(',');
    if (state.desconto) query.desconto = state.desconto;
    if (state.disponivel) query.disponivel = '1';
    if (state.preco_min !== '') query.preco_min = state.preco_min;
    if (state.preco_max !== '') query.preco_max = state.preco_max;
    if (props.filters.ordem) query.ordem = props.filters.ordem;
    return query;
}

function toggle(group, value) {
    const list = state[group];
    const i = list.indexOf(value);
    i === -1 ? list.push(value) : list.splice(i, 1);
    changed();
}

function changed() {
    if (props.instant) emit('apply', toQuery());
}

function clear() {
    for (const group of MULTI) state[group] = [];
    Object.assign(state, { desconto: '', disponivel: false, preco_min: '', preco_max: '' });
    changed();
}

defineExpose({ apply: () => emit('apply', toQuery()), clear });

const isOn = (group, value) => state[group]?.includes(value);
const disabled = (group, option) => option.count === 0 && !isOn(group, option.value);
</script>

<template>
    <div class="space-y-6 text-sm">
        <label class="flex min-h-11 cursor-pointer items-center gap-3 font-medium">
            <input v-model="state.disponivel" type="checkbox" class="h-5 w-5 rounded border-line text-brand focus:ring-brand" @change="changed" />
            Somente disponíveis
            <span class="text-ink-muted">({{ facets.disponivel?.[0]?.count ?? 0 }})</span>
        </label>

        <fieldset v-if="facets.tamanho?.length">
            <legend class="font-semibold">{{ TITLES.tamanho }}</legend>
            <div class="mt-3 grid grid-cols-5 gap-2">
                <button
                    v-for="option in facets.tamanho"
                    :key="option.value"
                    type="button"
                    :aria-pressed="isOn('tamanho', option.value)"
                    :disabled="disabled('tamanho', option)"
                    :title="`${option.count} produtos`"
                    class="flex h-11 items-center justify-center rounded border font-medium tabular-nums disabled:cursor-not-allowed disabled:text-line"
                    :class="isOn('tamanho', option.value) ? 'border-2 border-brand text-brand' : 'hover:border-ink'"
                    @click="toggle('tamanho', option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
        </fieldset>

        <fieldset v-for="group in ['genero', 'categoria', 'marca']" v-show="facets[group]?.length" :key="group">
            <legend class="font-semibold">{{ TITLES[group] }}</legend>
            <ul class="mt-2">
                <li v-for="option in facets[group] ?? []" :key="option.value">
                    <label class="flex min-h-10 cursor-pointer items-center gap-3" :class="disabled(group, option) ? 'text-ink-muted' : ''">
                        <input
                            type="checkbox"
                            :checked="isOn(group, option.value)"
                            :disabled="disabled(group, option)"
                            class="h-5 w-5 rounded border-line text-brand focus:ring-brand"
                            @change="toggle(group, option.value)"
                        />
                        <span class="flex-1">{{ option.label }}</span>
                        <span class="text-ink-muted">{{ option.count }}</span>
                    </label>
                </li>
            </ul>
        </fieldset>

        <fieldset v-if="facets.cor?.length">
            <legend class="font-semibold">{{ TITLES.cor }}</legend>
            <ul class="mt-2 grid grid-cols-2 gap-x-2">
                <li v-for="option in facets.cor" :key="option.value">
                    <label class="flex min-h-10 cursor-pointer items-center gap-2" :class="disabled('cor', option) ? 'text-ink-muted' : ''">
                        <input
                            type="checkbox"
                            class="sr-only"
                            :checked="isOn('cor', option.value)"
                            :disabled="disabled('cor', option)"
                            @change="toggle('cor', option.value)"
                        />
                        <span
                            class="h-6 w-6 shrink-0 rounded-full border"
                            :class="isOn('cor', option.value) ? 'ring-2 ring-brand ring-offset-2' : ''"
                            :style="{ backgroundColor: option.hex }"
                            aria-hidden="true"
                        />
                        <span class="flex-1 truncate">{{ option.label }}</span>
                        <span class="text-ink-muted">{{ option.count }}</span>
                    </label>
                </li>
            </ul>
        </fieldset>

        <fieldset>
            <legend class="font-semibold">Preço (R$)</legend>
            <div class="mt-3 flex items-center gap-2">
                <label class="sr-only" for="preco-min">Preço mínimo</label>
                <input id="preco-min" v-model="state.preco_min" type="number" min="0" inputmode="numeric" placeholder="Mín." class="w-full rounded border-line focus:border-brand focus:ring-brand" @change="changed" />
                <span aria-hidden="true">–</span>
                <label class="sr-only" for="preco-max">Preço máximo</label>
                <input id="preco-max" v-model="state.preco_max" type="number" min="0" inputmode="numeric" placeholder="Máx." class="w-full rounded border-line focus:border-brand focus:ring-brand" @change="changed" />
            </div>
        </fieldset>

        <fieldset v-if="facets.desconto?.length">
            <legend class="font-semibold">{{ TITLES.desconto }}</legend>
            <ul class="mt-2">
                <li v-for="option in facets.desconto" :key="option.value">
                    <label class="flex min-h-10 cursor-pointer items-center gap-3" :class="disabled('desconto', option) ? 'text-ink-muted' : ''">
                        <input
                            v-model="state.desconto"
                            type="radio"
                            name="desconto"
                            :value="option.value"
                            :disabled="option.count === 0 && state.desconto !== option.value"
                            class="h-5 w-5 border-line text-brand focus:ring-brand"
                            @change="changed"
                        />
                        <span class="flex-1">{{ option.label }}</span>
                        <span class="text-ink-muted">{{ option.count }}</span>
                    </label>
                </li>
            </ul>
        </fieldset>
    </div>
</template>
