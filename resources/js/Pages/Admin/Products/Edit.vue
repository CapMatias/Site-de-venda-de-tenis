<script setup>
import ColorEditor from '@/Components/Admin/ColorEditor.vue';
import Panel from '@/Components/Admin/Panel.vue';
import RichText from '@/Components/Admin/RichText.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

const props = defineProps({ product: Object, brands: Array, categories: Array, genders: Array });
const p = props.product;

const form = useForm({
    name: p?.name ?? '',
    slug: p?.slug ?? '',
    reference: p?.reference ?? '',
    brand_id: p?.brand_id ?? props.brands[0]?.id,
    category_id: p?.category_id ?? props.categories[0]?.id,
    gender: p?.gender ?? 'unisex',
    description: p?.description ?? '',
    specs: p?.specs ?? [],
    is_active: p?.is_active ?? false,
    is_featured: p?.is_featured ?? false,
    launched_at: p?.launched_at ?? '',
    seo_title: p?.seo_title ?? '',
    seo_description: p?.seo_description ?? '',
    google_category: p?.google_category ?? '',
    ncm: p?.ncm ?? '',
    tax_origin: p?.tax_origin ?? '',
});
const save = () => (p ? form.put(`/admin/produtos/${p.id}`, { preserveScroll: true }) : form.post('/admin/produtos'));
const duplicate = () => confirm('Criar uma cópia inativa deste produto?') && router.post(`/admin/produtos/${p.id}/duplicar`);

const newColor = useForm({ name: '', hex: '#000000', price: '', sale_price: '' });
const addColor = () => newColor.post(`/admin/produtos/${p.id}/cores`, { preserveScroll: true, onSuccess: () => newColor.reset() });
const field = 'mt-1 block w-full rounded border-line';
</script>

<template>
    <Head :title="p ? p.name : 'Novo produto'" />

    <AdminLayout :title="p ? p.name : 'Novo produto'">
        <div class="mb-4 flex flex-wrap gap-2 text-sm">
            <Link href="/admin/produtos" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">← Produtos</Link>
            <a v-if="p" :href="`/produto/${p.slug}`" target="_blank" class="inline-flex min-h-10 items-center rounded border bg-bg px-3 font-medium">Ver na loja</a>
            <button v-if="p" type="button" class="min-h-10 rounded border bg-bg px-3 font-medium" @click="duplicate">Duplicar</button>
        </div>

        <form @submit.prevent="save">
            <Panel title="Dados do produto">
                <div class="grid gap-3 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="name" class="text-sm font-medium">Nome</label>
                        <input id="name" v-model="form.name" :class="field" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <label for="slug" class="text-sm font-medium">Slug (URL)</label>
                        <input id="slug" v-model="form.slug" placeholder="gerado pelo nome" :class="field" />
                        <InputError :message="form.errors.slug" />
                    </div>
                    <div>
                        <label for="reference" class="text-sm font-medium">Referência</label>
                        <input id="reference" v-model="form.reference" :class="field" />
                        <InputError :message="form.errors.reference" />
                    </div>
                    <div>
                        <label for="brand" class="text-sm font-medium">Marca</label>
                        <select id="brand" v-model="form.brand_id" :class="field"><option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option></select>
                    </div>
                    <div>
                        <label for="category" class="text-sm font-medium">Categoria</label>
                        <select id="category" v-model="form.category_id" :class="field"><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    </div>
                    <div>
                        <label for="gender" class="text-sm font-medium">Gênero</label>
                        <select id="gender" v-model="form.gender" :class="field"><option v-for="g in genders" :key="g.value" :value="g.value">{{ g.label }}</option></select>
                    </div>
                    <div>
                        <label for="launched" class="text-sm font-medium">Lançamento</label>
                        <input id="launched" v-model="form.launched_at" type="date" :class="field" />
                    </div>
                    <div class="flex gap-6 md:col-span-2">
                        <label class="flex min-h-10 items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" class="rounded border-line" /> Ativo na loja</label>
                        <label class="flex min-h-10 items-center gap-2 text-sm"><input v-model="form.is_featured" type="checkbox" class="rounded border-line" /> Destaque</label>
                    </div>
                    <div class="md:col-span-2">
                        <span class="text-sm font-medium">Descrição</span>
                        <RichText v-model="form.description" label="Descrição" class="mt-1" />
                        <InputError :message="form.errors.description" />
                    </div>
                </div>
            </Panel>

            <Panel title="Especificações" class="mt-4">
                <div v-for="(row, i) in form.specs" :key="i" class="mb-2 grid grid-cols-[1fr_2fr_auto] gap-2">
                    <input v-model="row.key" placeholder="ex.: Cabedal" :aria-label="`Especificação ${i + 1}`" class="rounded border-line text-sm" />
                    <input v-model="row.value" placeholder="ex.: Tecido respirável" :aria-label="`Valor ${i + 1}`" class="rounded border-line text-sm" />
                    <button type="button" class="min-h-10 px-2 text-sm text-danger" @click="form.specs.splice(i, 1)">Remover</button>
                </div>
                <InputError :message="Object.entries(form.errors).find(([k]) => k.startsWith('specs.'))?.[1]" />
                <button type="button" class="min-h-10 rounded border px-3 text-sm font-medium" @click="form.specs.push({ key: '', value: '' })">Adicionar linha</button>
            </Panel>

            <Panel title="SEO, Google Shopping e fiscal" class="mt-4">
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="seo-title" class="text-sm font-medium">Título SEO <span class="text-ink-muted">(até 70)</span></label>
                        <input id="seo-title" v-model="form.seo_title" maxlength="70" :class="field" />
                    </div>
                    <div>
                        <label for="seo-desc" class="text-sm font-medium">Descrição SEO <span class="text-ink-muted">(até 160)</span></label>
                        <input id="seo-desc" v-model="form.seo_description" maxlength="160" :class="field" />
                    </div>
                    <div>
                        <label for="gcat" class="text-sm font-medium">Categoria do Google</label>
                        <input id="gcat" v-model="form.google_category" placeholder="Vestuário e acessórios > Sapatos" :class="field" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ncm" class="text-sm font-medium">NCM</label>
                            <input id="ncm" v-model="form.ncm" inputmode="numeric" maxlength="8" :class="field" />
                            <InputError :message="form.errors.ncm" />
                        </div>
                        <div>
                            <label for="origin" class="text-sm font-medium">Origem (0–8)</label>
                            <input id="origin" v-model="form.tax_origin" type="number" min="0" max="8" :class="field" />
                        </div>
                    </div>
                </div>
            </Panel>

            <button type="submit" :disabled="form.processing" class="mt-4 min-h-12 rounded bg-brand px-6 font-semibold text-brand-contrast hover:bg-brand-hover disabled:opacity-60">
                {{ p ? 'Salvar produto' : 'Criar produto' }}
            </button>
        </form>

        <template v-if="p">
            <h2 class="mt-8 font-display text-lg font-bold">Cores, fotos e tamanhos</h2>
            <div class="mt-3 space-y-4">
                <ColorEditor v-for="color in p.colors" :key="`${color.id}-${color.variants.length}-${color.images.length}`" :color="color" />
            </div>
            <form class="mt-4 grid gap-3 rounded-lg border border-dashed bg-bg p-4 sm:grid-cols-[1fr_6rem_8rem_8rem_auto] sm:items-end" @submit.prevent="addColor">
                <div>
                    <label for="nc-name" class="text-sm font-medium">Nova cor</label>
                    <input id="nc-name" v-model="newColor.name" :class="field" />
                    <InputError :message="newColor.errors.name" />
                </div>
                <div>
                    <label for="nc-hex" class="text-sm font-medium">Amostra</label>
                    <input id="nc-hex" v-model="newColor.hex" type="color" class="mt-1 block h-10 w-full rounded border-line" />
                </div>
                <div>
                    <label for="nc-price" class="text-sm font-medium">Preço de (R$)</label>
                    <input id="nc-price" v-model="newColor.price" type="number" step="0.01" :class="field" />
                    <InputError :message="newColor.errors.price" />
                </div>
                <div>
                    <label for="nc-sale" class="text-sm font-medium">Preço por (R$)</label>
                    <input id="nc-sale" v-model="newColor.sale_price" type="number" step="0.01" :class="field" />
                    <InputError :message="newColor.errors.sale_price" />
                </div>
                <button type="submit" :disabled="newColor.processing" class="min-h-10 rounded border px-4 font-semibold">Adicionar cor</button>
            </form>
        </template>
    </AdminLayout>
</template>