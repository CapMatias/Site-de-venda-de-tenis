<script setup>
import Panel from '@/Components/Admin/Panel.vue';
import InputError from '@/Components/InputError.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    coupons: Array, promotions: Array, banners: Array, home: Object, shelfOptions: Object,
    promoProducts: Array, brands: Array, categories: Array,
});

const tab = ref(props.promoProducts.length ? 'promocoes' : 'cupons');
const tabs = { cupons: 'Cupons', promocoes: 'Promoções', banners: 'Banners', home: 'Home e avisos' };
const keep = { preserveScroll: true };

// Cupons
const blankCoupon = { id: null, code: '', type: 'percent', value: '', min_order: '', max_uses: '', uses_per_user: '', first_purchase_only: false, is_active: true, starts_at: '', ends_at: '', brands: [], categories: [], products: [] };
const coupon = useForm({ ...blankCoupon });
const productIds = ref('');
const editCoupon = (c) => {
    Object.assign(coupon, { ...blankCoupon, ...c });
    productIds.value = c.products.join(', ');
};
const saveCoupon = () => {
    coupon.transform((d) => ({ ...d, products: productIds.value.split(',').map((s) => parseInt(s, 10)).filter(Boolean) }));
    const done = { ...keep, onSuccess: () => { coupon.reset(); productIds.value = ''; } };
    coupon.id ? coupon.put(`/admin/cupons/${coupon.id}`, done) : coupon.post('/admin/cupons', done);
};
const destroyCoupon = (c) => confirm(`Excluir o cupom ${c.code}?`) && router.delete(`/admin/cupons/${c.id}`, keep);
const couponValue = (c) => (c.type === 'percent' ? `${c.value}%` : c.type === 'fixed' ? `R$ ${Number(c.value).toFixed(2).replace('.', ',')}` : 'Frete grátis');

// Promoções
const promo = useForm({ name: '', percent: 10, products: props.promoProducts.map((p) => p.id), starts_at: '', ends_at: '' });
const savePromo = () => promo.post('/admin/promocoes', { ...keep, onSuccess: () => promo.reset() });
const endPromo = (p) => confirm(`Encerrar "${p.name}" e restaurar os preços?`) && router.post(`/admin/promocoes/${p.id}/encerrar`, {}, keep);
const promoStatus = { scheduled: 'Agendada', active: 'Ativa', ended: 'Encerrada' };

// Banners
const blankBanner = { id: null, title: '', url: '', position: 0, is_active: true, starts_at: '', ends_at: '', desktop: null, mobile: null };
const banner = useForm({ ...blankBanner });
const editBanner = (b) => Object.assign(banner, { ...blankBanner, ...b, desktop: null, mobile: null });
const saveBanner = () => banner.post(banner.id ? `/admin/banners/${banner.id}` : '/admin/banners', { ...keep, forceFormData: true, onSuccess: () => banner.reset() });
const destroyBanner = (b) => confirm(`Excluir o banner "${b.title}"?`) && router.delete(`/admin/banners/${b.id}`, keep);

// Home
const home = useForm({ announcements: [...props.home.announcements, '', '', ''].slice(0, 5), shelves: [...props.home.shelves] });
const saveHome = () => home.put('/admin/home', keep);
</script>

<template>
    <Head title="Marketing" />

    <AdminLayout title="Marketing">
        <nav class="mb-4 flex flex-wrap gap-2 text-sm" aria-label="Seções">
            <button v-for="(label, key) in tabs" :key="key" type="button" class="min-h-10 rounded px-3 font-medium" :class="tab === key ? 'bg-brand text-brand-contrast' : 'border bg-bg'" :aria-pressed="tab === key" @click="tab = key">{{ label }}</button>
        </nav>

        <div v-if="tab === 'cupons'" class="grid gap-4 lg:grid-cols-2">
            <Panel :title="coupon.id ? `Editar ${coupon.code}` : 'Novo cupom'">
                <form class="grid grid-cols-2 gap-2 text-sm" @submit.prevent="saveCoupon">
                    <label class="col-span-2">Código <input v-model="coupon.code" required class="mt-1 w-full rounded border-line uppercase" /></label>
                    <InputError class="col-span-2" :message="coupon.errors.code" />
                    <label>Tipo
                        <select v-model="coupon.type" class="mt-1 w-full rounded border-line">
                            <option value="percent">Percentual</option><option value="fixed">Valor fixo (R$)</option><option value="free_shipping">Frete grátis</option>
                        </select>
                    </label>
                    <label v-if="coupon.type !== 'free_shipping'">{{ coupon.type === 'percent' ? 'Desconto (%)' : 'Desconto (R$)' }}
                        <input v-model="coupon.value" type="number" step="0.01" min="0" class="mt-1 w-full rounded border-line" />
                    </label>
                    <InputError class="col-span-2" :message="coupon.errors.value" />
                    <label>Pedido mínimo (R$) <input v-model="coupon.min_order" type="number" step="0.01" min="0" class="mt-1 w-full rounded border-line" /></label>
                    <label>Limite total de usos <input v-model="coupon.max_uses" type="number" min="1" class="mt-1 w-full rounded border-line" /></label>
                    <label>Usos por cliente <input v-model="coupon.uses_per_user" type="number" min="1" class="mt-1 w-full rounded border-line" /></label>
                    <span />
                    <label>Início <input v-model="coupon.starts_at" type="datetime-local" class="mt-1 w-full rounded border-line" /></label>
                    <label>Fim <input v-model="coupon.ends_at" type="datetime-local" class="mt-1 w-full rounded border-line" /></label>
                    <InputError class="col-span-2" :message="coupon.errors.ends_at" />
                    <label>Só marcas
                        <select v-model="coupon.brands" multiple class="mt-1 h-24 w-full rounded border-line"><option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option></select>
                    </label>
                    <label>Só categorias
                        <select v-model="coupon.categories" multiple class="mt-1 h-24 w-full rounded border-line"><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select>
                    </label>
                    <label class="col-span-2">Só produtos (IDs separados por vírgula) <input v-model="productIds" class="mt-1 w-full rounded border-line" /></label>
                    <InputError class="col-span-2" :message="coupon.errors['products.0']" />
                    <label class="flex items-center gap-2"><input v-model="coupon.first_purchase_only" type="checkbox" class="rounded" /> Só primeira compra</label>
                    <label class="flex items-center gap-2"><input v-model="coupon.is_active" type="checkbox" class="rounded" /> Ativo</label>
                    <div class="col-span-2 flex gap-2">
                        <button type="submit" :disabled="coupon.processing" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">Salvar cupom</button>
                        <button v-if="coupon.id" type="button" class="min-h-10 rounded border px-4" @click="coupon.reset(); productIds = ''">Cancelar</button>
                    </div>
                </form>
            </Panel>
            <Panel title="Cupons">
                <ul class="divide-y text-sm">
                    <li v-for="c in coupons" :key="c.id" class="flex items-center justify-between gap-2 py-2">
                        <span><strong>{{ c.code }}</strong> · {{ couponValue(c) }} · {{ c.used_count }}{{ c.max_uses ? `/${c.max_uses}` : '' }} usos<span v-if="!c.is_active" class="text-ink-muted"> · inativo</span></span>
                        <span class="space-x-3">
                            <button type="button" class="min-h-10 font-medium text-brand" @click="editCoupon(c)">Editar</button>
                            <button type="button" class="min-h-10 font-medium text-danger" @click="destroyCoupon(c)">Excluir</button>
                        </span>
                    </li>
                    <li v-if="!coupons.length" class="py-2 text-ink-muted">Nenhum cupom.</li>
                </ul>
            </Panel>
        </div>

        <div v-else-if="tab === 'promocoes'" class="grid gap-4 lg:grid-cols-2">
            <Panel title="Nova promoção">
                <p v-if="!promo.products.length" class="text-sm text-ink-muted">Selecione os produtos em <a href="/admin/produtos" class="text-brand underline">Produtos</a> e use "Criar promoção".</p>
                <form v-else class="grid grid-cols-2 gap-2 text-sm" @submit.prevent="savePromo">
                    <p class="col-span-2">{{ promoProducts.map((p) => p.name).join(', ') }}</p>
                    <InputError class="col-span-2" :message="promo.errors.products" />
                    <label class="col-span-2">Nome <input v-model="promo.name" required class="mt-1 w-full rounded border-line" /></label>
                    <label>Desconto sobre o preço "de" (%) <input v-model.number="promo.percent" type="number" min="1" max="90" class="mt-1 w-full rounded border-line" /></label>
                    <span />
                    <label>Início <input v-model="promo.starts_at" type="datetime-local" required class="mt-1 w-full rounded border-line" /></label>
                    <label>Fim <input v-model="promo.ends_at" type="datetime-local" required class="mt-1 w-full rounded border-line" /></label>
                    <InputError class="col-span-2" :message="promo.errors.ends_at || promo.errors.percent" />
                    <button type="submit" :disabled="promo.processing" class="col-span-2 min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">Agendar promoção</button>
                </form>
            </Panel>
            <Panel title="Promoções">
                <ul class="divide-y text-sm">
                    <li v-for="p in promotions" :key="p.id" class="flex items-center justify-between gap-2 py-2">
                        <span><strong>{{ p.name }}</strong> · {{ p.percent }}% · {{ p.colors }} cores · {{ p.period }} · {{ promoStatus[p.status] }}</span>
                        <button v-if="p.status !== 'ended'" type="button" class="min-h-10 font-medium text-danger" @click="endPromo(p)">Encerrar</button>
                    </li>
                    <li v-if="!promotions.length" class="py-2 text-ink-muted">Nenhuma promoção.</li>
                </ul>
            </Panel>
        </div>

        <div v-else-if="tab === 'banners'" class="grid gap-4 lg:grid-cols-2">
            <Panel :title="banner.id ? 'Editar banner' : 'Novo banner'">
                <form class="grid grid-cols-2 gap-2 text-sm" @submit.prevent="saveBanner">
                    <label class="col-span-2">Título (texto alternativo) <input v-model="banner.title" required class="mt-1 w-full rounded border-line" /></label>
                    <label class="col-span-2">Link (ex.: /ofertas) <input v-model="banner.url" class="mt-1 w-full rounded border-line" /></label>
                    <InputError class="col-span-2" :message="banner.errors.title || banner.errors.url" />
                    <label>Imagem desktop (1920×600) <input type="file" accept="image/*" class="mt-1 w-full" @input="banner.desktop = $event.target.files[0]" /></label>
                    <label>Imagem celular (opcional) <input type="file" accept="image/*" class="mt-1 w-full" @input="banner.mobile = $event.target.files[0]" /></label>
                    <InputError class="col-span-2" :message="banner.errors.desktop || banner.errors.mobile" />
                    <label>Início <input v-model="banner.starts_at" type="datetime-local" class="mt-1 w-full rounded border-line" /></label>
                    <label>Fim <input v-model="banner.ends_at" type="datetime-local" class="mt-1 w-full rounded border-line" /></label>
                    <label>Ordem <input v-model.number="banner.position" type="number" min="0" class="mt-1 w-full rounded border-line" /></label>
                    <label class="flex items-center gap-2"><input v-model="banner.is_active" type="checkbox" class="rounded" /> Ativo</label>
                    <button type="submit" :disabled="banner.processing" class="col-span-2 min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast">Salvar banner</button>
                </form>
            </Panel>
            <Panel title="Banners">
                <ul class="divide-y text-sm">
                    <li v-for="b in banners" :key="b.id" class="flex items-center justify-between gap-2 py-2">
                        <span class="flex items-center gap-2"><img :src="b.image_desktop" alt="" class="h-10 w-24 rounded object-cover" /> {{ b.title }}<span v-if="!b.is_active" class="text-ink-muted"> · inativo</span></span>
                        <span class="space-x-3">
                            <button type="button" class="min-h-10 font-medium text-brand" @click="editBanner(b)">Editar</button>
                            <button type="button" class="min-h-10 font-medium text-danger" @click="destroyBanner(b)">Excluir</button>
                        </span>
                    </li>
                    <li v-if="!banners.length" class="py-2 text-ink-muted">Nenhum banner.</li>
                </ul>
            </Panel>
        </div>

        <Panel v-else title="Barra de avisos e vitrines da Home">
            <form class="grid gap-4 text-sm lg:grid-cols-2" @submit.prevent="saveHome">
                <fieldset>
                    <legend class="font-medium">Mensagens da barra do topo (vazias são ignoradas)</legend>
                    <input v-for="(m, i) in home.announcements" :key="i" v-model="home.announcements[i]" maxlength="90" :aria-label="`Mensagem ${i + 1}`" class="mt-2 w-full rounded border-line" />
                </fieldset>
                <fieldset>
                    <legend class="font-medium">Vitrines exibidas na Home</legend>
                    <label v-for="(label, key) in shelfOptions" :key="key" class="mt-2 flex items-center gap-2"><input v-model="home.shelves" type="checkbox" :value="key" class="rounded" /> {{ label }}</label>
                </fieldset>
                <button type="submit" :disabled="home.processing" class="min-h-10 rounded bg-brand px-4 font-semibold text-brand-contrast lg:col-span-2">Salvar</button>
            </form>
        </Panel>
    </AdminLayout>
</template>
