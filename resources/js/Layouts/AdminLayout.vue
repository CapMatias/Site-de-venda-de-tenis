<script setup>
import FlashToast from '@/Components/FlashToast.vue';
import { Dialog, DialogPanel } from '@headlessui/vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Boxes,
    FileText,
    History,
    LayoutDashboard,
    Megaphone,
    Menu,
    MessageSquareText,
    Package,
    RotateCcw,
    Settings,
    ShieldCheck,
    ShoppingCart,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const sidebarOpen = ref(false);

// Visibility only. Real protection is server-side (permission middleware on every admin route).
const allItems = [
    { label: 'Dashboard', href: '/admin', icon: LayoutDashboard, can: [] },
    { label: 'Pedidos', href: '/admin/pedidos', icon: ShoppingCart, can: ['orders.view'] },
    { label: 'Produtos', href: '/admin/produtos', icon: Package, can: ['products.view'] },
    { label: 'Estoque', href: '/admin/estoque', icon: Boxes, can: ['stock.manage'] },
    { label: 'Clientes', href: '/admin/clientes', icon: Users, can: ['customers.view'] },
    { label: 'Marketing', href: '/admin/marketing', icon: Megaphone, can: ['marketing.manage'] },
    { label: 'Avaliações', href: '/admin/avaliacoes', icon: MessageSquareText, can: ['reviews.moderate'] },
    { label: 'Trocas', href: '/admin/trocas', icon: RotateCcw, can: ['returns.approve', 'returns.receive'] },
    { label: 'Relatórios', href: '/admin/relatorios', icon: BarChart3, can: ['reports.view'] },
    { label: 'Equipe', href: '/admin/equipe', icon: ShieldCheck, can: ['users.manage'] },
    { label: 'Páginas', href: '/admin/paginas', icon: FileText, can: ['settings.manage'] },
    { label: 'Configurações', href: '/admin/configuracoes', icon: Settings, can: ['settings.manage'] },
    { label: 'Auditoria', href: '/admin/auditoria', icon: History, can: ['audit.view'] },
];
const items = computed(() => allItems.filter((item) => !item.can.length || item.can.some((p) => page.props.permissions?.includes(p))));

const currentPath = computed(() => page.url.split('?')[0]);
const isActive = (href) => (href === '/admin' ? currentPath.value === href : currentPath.value.startsWith(href));
</script>

<template>
    <div class="min-h-screen bg-surface font-sans text-ink">
        <!-- Mobile sidebar -->
        <Dialog :open="sidebarOpen" class="relative z-50 lg:hidden" @close="sidebarOpen = false">
            <div class="fixed inset-0 bg-overlay" aria-hidden="true" />
            <DialogPanel class="fixed inset-y-0 left-0 w-72 bg-bg p-4">
                <div class="flex items-center justify-between">
                    <span class="font-display font-bold">{{ page.props.brand.name }} · Painel</span>
                    <button type="button" class="inline-flex h-11 w-11 items-center justify-center" aria-label="Fechar menu" @click="sidebarOpen = false">
                        <X class="h-5 w-5" :stroke-width="1.75" />
                    </button>
                </div>
                <nav aria-label="Painel" class="mt-4">
                    <Link
                        v-for="item in items"
                        :key="item.href"
                        :href="item.href"
                        class="flex min-h-11 items-center gap-3 rounded px-3 text-sm font-medium"
                        :class="isActive(item.href) ? 'bg-surface text-brand' : 'hover:bg-surface'"
                    >
                        <component :is="item.icon" class="h-5 w-5" :stroke-width="1.75" /> {{ item.label }}
                    </Link>
                </nav>
            </DialogPanel>
        </Dialog>

        <!-- Desktop sidebar -->
        <aside class="fixed inset-y-0 left-0 hidden w-64 border-r bg-bg lg:block">
            <div class="flex h-16 items-center border-b px-6">
                <Link href="/admin" class="font-display font-bold">{{ page.props.brand.name }} · Painel</Link>
            </div>
            <nav aria-label="Painel" class="space-y-1 p-3">
                <Link
                    v-for="item in items"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-10 items-center gap-3 rounded px-3 text-sm font-medium"
                    :class="isActive(item.href) ? 'bg-surface text-brand' : 'text-ink hover:bg-surface'"
                    :aria-current="isActive(item.href) ? 'page' : undefined"
                >
                    <component :is="item.icon" class="h-5 w-5" :stroke-width="1.75" /> {{ item.label }}
                </Link>
            </nav>
        </aside>

        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b bg-bg px-4 sm:px-6">
                <button type="button" class="-ml-2 inline-flex h-11 w-11 items-center justify-center lg:hidden" aria-label="Abrir menu" @click="sidebarOpen = true">
                    <Menu class="h-6 w-6" :stroke-width="1.75" />
                </button>
                <h1 class="text-lg font-semibold">{{ title }}</h1>
                <div class="ml-auto flex items-center gap-4 text-sm">
                    <span class="hidden text-ink-muted sm:inline">{{ page.props.auth.user?.name }}</span>
                    <Link href="/" class="font-medium hover:text-brand">Ver loja</Link>
                    <Link href="/logout" method="post" as="button" class="min-h-11 font-medium text-ink-muted hover:text-brand">Sair</Link>
                </div>
            </header>

            <main class="p-4 sm:p-6">
                <slot />
            </main>
            <FlashToast />
        </div>
    </div>
</template>
