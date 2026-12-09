<script setup>
import Pagination from '@/Components/Admin/Pagination.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps({ reviews: Object, status: String });
const tabs = { pending: 'Pendentes', approved: 'Publicadas', rejected: 'Recusadas' };
const replies = reactive(Object.fromEntries(props.reviews.data.map((r) => [r.id, r.store_reply ?? ''])));
const moderate = (r, action) => router.post(`/admin/avaliacoes/${r.id}`, { action, store_reply: replies[r.id] }, { preserveScroll: true });
</script>

<template>
    <Head title="Avaliações" />

    <AdminLayout title="Avaliações">
        <nav class="flex gap-2 text-sm" aria-label="Filtrar por status">
            <Link v-for="(label, key) in tabs" :key="key" :href="`/admin/avaliacoes?status=${key}`" class="min-h-10 rounded px-3 py-2 font-medium" :class="status === key ? 'bg-brand text-brand-contrast' : 'border bg-bg'">{{ label }}</Link>
        </nav>

        <ul class="mt-4 space-y-3">
            <li v-for="r in reviews.data" :key="r.id" class="rounded-lg border bg-bg p-4 text-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <a :href="r.product_url" target="_blank" class="font-semibold text-brand">{{ r.product }}</a>
                    <span class="text-ink-muted">{{ r.author }} · {{ r.date }}</span>
                </div>
                <p class="mt-1" :aria-label="`${r.rating} de 5 estrelas`">{{ '★'.repeat(r.rating) }}{{ '☆'.repeat(5 - r.rating) }} <strong>{{ r.title }}</strong></p>
                <p class="mt-1 whitespace-pre-line">{{ r.body }}</p>
                <div v-if="r.photos.length" class="mt-2 flex gap-2">
                    <a v-for="p in r.photos" :key="p" :href="p" target="_blank"><img :src="p" alt="Foto enviada pelo cliente" class="h-20 w-20 rounded object-cover" /></a>
                </div>
                <label :for="`reply-${r.id}`" class="mt-3 block font-medium">Resposta pública da loja (opcional)</label>
                <textarea :id="`reply-${r.id}`" v-model="replies[r.id]" rows="2" maxlength="1000" class="mt-1 w-full rounded border-line text-sm" />
                <div class="mt-2 flex gap-2">
                    <button type="button" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast" @click="moderate(r, 'approve')">{{ status === 'approved' ? 'Salvar resposta' : 'Publicar' }}</button>
                    <button v-if="status !== 'rejected'" type="button" class="min-h-10 rounded border px-4 font-medium text-danger" @click="moderate(r, 'reject')">Recusar</button>
                </div>
            </li>
            <li v-if="!reviews.data.length" class="rounded-lg border bg-bg p-6 text-center text-sm text-ink-muted">Nada por aqui.</li>
        </ul>
        <Pagination :paginator="reviews" />
    </AdminLayout>
</template>
