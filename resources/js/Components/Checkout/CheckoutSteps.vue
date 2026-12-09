<script setup>
import { Check } from 'lucide-vue-next';

// Step indicator of the checkout (docs/05 §5.2).
defineProps({ current: { type: Number, required: true } });
const steps = ['Identificação', 'Entrega', 'Pagamento', 'Confirmação'];
</script>

<template>
    <nav aria-label="Etapas da compra">
        <ol class="flex items-center gap-2 text-xs font-medium sm:text-sm">
            <li v-for="(step, index) in steps" :key="step" class="flex flex-1 items-center gap-2" :aria-current="index + 1 === current ? 'step' : undefined">
                <span
                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2"
                    :class="index + 1 < current ? 'border-brand bg-brand text-brand-contrast' : index + 1 === current ? 'border-brand text-brand' : 'border-line text-ink-muted'"
                >
                    <Check v-if="index + 1 < current" class="h-4 w-4" :stroke-width="2.5" aria-hidden="true" />
                    <template v-else>{{ index + 1 }}</template>
                </span>
                <span class="hidden sm:inline" :class="index + 1 === current ? 'text-ink' : 'text-ink-muted'">{{ step }}</span>
                <span v-if="index < steps.length - 1" class="h-px flex-1 bg-line" aria-hidden="true" />
            </li>
        </ol>
    </nav>
</template>
