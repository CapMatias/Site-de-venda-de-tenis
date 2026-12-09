<script setup>
import InputError from '@/Components/InputError.vue';
import RatingStars from '@/Components/Store/RatingStars.vue';
import AccountLayout from '@/Layouts/AccountLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Star } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({ pending: Array, reviews: Array, fits: Array });

const open = ref(null);
const form = useForm({ product_id: null, rating: 0, title: '', body: '', fit: null, photos: [] });

const start = (item) => {
    form.reset();
    form.clearErrors();
    form.product_id = item.product_id;
    open.value = item.product_id;
};

const pickPhotos = (event) => {
    form.photos = Array.from(event.target.files).slice(0, 5);
};

const photoError = () => form.errors.photos || Object.entries(form.errors).find(([key]) => key.startsWith('photos.'))?.[1];

const submit = () => form.post('/conta/avaliacoes', { preserveScroll: true, onSuccess: () => (open.value = null) });
</script>

<template>
    <Head title="Minhas avaliações" />

    <AccountLayout title="Minhas avaliações">
        <section v-if="pending.length">
            <h2 class="font-display text-lg font-bold">Para avaliar</h2>
            <ul class="mt-3 divide-y rounded-lg border">
                <li v-for="item in pending" :key="item.product_id" class="p-4">
                    <div class="flex items-center gap-3">
                        <img v-if="item.image" :src="item.image" :alt="item.name" width="56" height="56" class="h-14 w-14 shrink-0 rounded bg-surface object-contain" />
                        <p class="flex-1 text-sm"><span class="font-medium">{{ item.name }}</span><br /><span class="text-ink-muted">{{ item.color }}</span></p>
                        <button v-if="open !== item.product_id" type="button" class="min-h-11 rounded border px-4 text-sm font-semibold" @click="start(item)">Avaliar</button>
                    </div>

                    <form v-if="open === item.product_id" class="mt-4 space-y-4" @submit.prevent="submit">
                        <fieldset>
                            <legend class="text-sm font-medium">Sua nota</legend>
                            <div class="mt-1 flex gap-1">
                                <button v-for="i in 5" :key="i" type="button" class="p-1" :aria-label="`${i} ${i === 1 ? 'estrela' : 'estrelas'}`" :aria-pressed="form.rating === i" @click="form.rating = i">
                                    <Star class="h-7 w-7" :class="i <= form.rating ? 'text-warning' : 'text-line'" fill="currentColor" :stroke-width="0" />
                                </button>
                            </div>
                            <InputError :message="form.errors.rating" />
                        </fieldset>
                        <div>
                            <label :for="`title-${item.product_id}`" class="text-sm font-medium">Título</label>
                            <input :id="`title-${item.product_id}`" v-model="form.title" maxlength="120" class="mt-1 block w-full rounded border-line" />
                            <InputError :message="form.errors.title" />
                        </div>
                        <div>
                            <label :for="`body-${item.product_id}`" class="text-sm font-medium">Sua opinião</label>
                            <textarea :id="`body-${item.product_id}`" v-model="form.body" rows="4" maxlength="2000" class="mt-1 block w-full rounded border-line" />
                            <InputError :message="form.errors.body" />
                        </div>
                        <fieldset>
                            <legend class="text-sm font-medium">Caimento</legend>
                            <div class="mt-1 flex flex-wrap gap-2">
                                <label v-for="fit in fits" :key="fit.value" class="flex min-h-11 items-center gap-2 rounded border px-3 text-sm">
                                    <input v-model="form.fit" type="radio" :value="fit.value" /> {{ fit.label }}
                                </label>
                            </div>
                        </fieldset>
                        <div>
                            <label :for="`photos-${item.product_id}`" class="text-sm font-medium">Fotos (até 5)</label>
                            <input :id="`photos-${item.product_id}`" type="file" accept="image/jpeg,image/png,image/webp" multiple class="mt-1 block text-sm" @change="pickPhotos" />
                            <InputError :message="photoError()" />
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" :disabled="form.processing" class="min-h-11 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">Enviar avaliação</button>
                            <button type="button" class="min-h-11 rounded px-4 text-sm" @click="open = null">Cancelar</button>
                        </div>
                    </form>
                </li>
            </ul>
        </section>

        <section :class="{ 'mt-8': pending.length }">
            <h2 class="font-display text-lg font-bold">Enviadas</h2>
            <ul v-if="reviews.length" class="mt-3 divide-y rounded-lg border">
                <li v-for="review in reviews" :key="review.id" class="p-4 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <Link :href="review.url" class="font-medium hover:text-brand">{{ review.product }}</Link>
                        <span class="text-ink-muted">{{ review.status_label }}</span>
                    </div>
                    <RatingStars :rating="review.rating" class="mt-1" />
                    <p class="mt-1">{{ review.title }} <span class="text-ink-muted">· {{ review.date }}</span></p>
                </li>
            </ul>
            <p v-else class="mt-3 text-sm text-ink-muted">Você ainda não avaliou nenhum produto. Depois da entrega, os tênis aparecem aqui para avaliar.</p>
        </section>
    </AccountLayout>
</template>
