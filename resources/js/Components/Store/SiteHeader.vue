<script setup>
import { Dialog, DialogPanel, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Heart, Menu, ShoppingBag, User, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { storeMenu } from '@/navigation';
import AnnouncementBar from './AnnouncementBar.vue';
import BrandLogo from './BrandLogo.vue';
import SearchBox from './SearchBox.vue';

const page = usePage();
const drawerOpen = ref(false);

const user = computed(() => page.props.auth.user);
// Cart count is shared by the server from Phase 3 on.
const cartCount = computed(() => page.props.cart?.count ?? 0);
const firstName = computed(() => user.value?.name.split(' ')[0]);

// Mega-menu: gender pages list categories and brands; "Marcas" lists brands.
const megaFor = (href) => ['/masculino', '/feminino', '/infantil', '/marcas'].includes(href);
// Orange text on white fails WCAG AA, so the highlight is an accent underline.
const highlightClass = 'font-bold text-ink underline decoration-accent decoration-2 underline-offset-4';
</script>

<template>
    <header class="sticky top-0 z-40 border-b bg-bg">
        <AnnouncementBar :messages="page.props.brand.announcements" />

        <div class="container-store flex h-14 items-center gap-3 sm:h-16 lg:gap-6">
            <button
                type="button"
                class="-ml-2 inline-flex h-11 w-11 shrink-0 items-center justify-center rounded lg:hidden"
                aria-label="Abrir menu"
                @click="drawerOpen = true"
            >
                <Menu class="h-6 w-6" :stroke-width="1.75" />
            </button>

            <BrandLogo />

            <div class="ml-auto hidden max-w-md flex-1 md:block">
                <SearchBox id="header-search" />
            </div>

            <nav aria-label="Atalhos" class="ml-auto flex shrink-0 items-center md:ml-0">
                <Link
                    :href="user ? '/conta' : '/login'"
                    class="inline-flex h-11 w-11 items-center justify-center rounded hover:text-brand"
                    :aria-label="user ? 'Minha conta' : 'Entrar'"
                >
                    <User class="h-6 w-6" :stroke-width="1.75" />
                </Link>
                <Link href="/favoritos" class="inline-flex h-11 w-11 items-center justify-center rounded hover:text-brand" aria-label="Favoritos">
                    <Heart class="h-6 w-6" :stroke-width="1.75" />
                </Link>
                <Link
                    href="/carrinho"
                    class="relative inline-flex h-11 w-11 items-center justify-center rounded hover:text-brand"
                    :aria-label="`Carrinho, ${cartCount} itens`"
                >
                    <ShoppingBag class="h-6 w-6" :stroke-width="1.75" />
                    <span
                        v-if="cartCount"
                        class="absolute right-1 top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-xs font-semibold text-brand-contrast"
                        aria-hidden="true"
                    >
                        {{ cartCount }}
                    </span>
                </Link>
            </nav>
        </div>

        <!-- Mobile search -->
        <div class="container-store pb-3 md:hidden">
            <SearchBox id="header-search-mobile" />
        </div>

        <!-- Desktop menu with mega-menu (hover or keyboard focus opens the panel) -->
        <nav aria-label="Categorias" class="relative hidden border-t lg:block">
            <ul class="container-store flex h-12 items-center gap-8 text-sm font-medium">
                <li v-for="item in storeMenu" :key="item.href" class="group">
                    <Link
                        :href="item.href"
                        class="flex h-12 items-center transition-colors hover:text-brand"
                        :class="item.highlight ? highlightClass : 'text-ink'"
                    >
                        {{ item.label }}
                    </Link>
                    <div
                        v-if="megaFor(item.href)"
                        class="invisible absolute inset-x-0 top-full z-40 border-y bg-bg opacity-0 shadow-card transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100"
                    >
                        <div class="container-store grid grid-cols-4 gap-8 py-8">
                            <div v-if="item.href !== '/marcas'">
                                <p class="font-semibold">Categorias</p>
                                <ul class="mt-3 space-y-2">
                                    <li v-for="cat in page.props.menu.categories" :key="cat.slug">
                                        <Link :href="`${item.href}?categoria=${cat.slug}`" class="text-ink-muted hover:text-brand">{{ cat.name }}</Link>
                                    </li>
                                    <li><Link :href="item.href" class="font-semibold text-brand hover:underline">Ver tudo</Link></li>
                                </ul>
                            </div>
                            <div :class="item.href === '/marcas' ? 'col-span-4' : 'col-span-3'">
                                <p class="font-semibold">Marcas</p>
                                <ul class="mt-3 grid grid-cols-3 gap-2">
                                    <li v-for="b in page.props.menu.brands" :key="b.slug">
                                        <Link
                                            :href="item.href === '/marcas' ? `/marca/${b.slug}` : `${item.href}?marca=${b.slug}`"
                                            class="text-ink-muted hover:text-brand"
                                        >
                                            {{ b.name }}
                                        </Link>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>
        </nav>

        <!-- Mobile drawer: Headless UI Dialog closes on Esc and traps focus -->
        <TransitionRoot :show="drawerOpen" as="template">
            <Dialog class="relative z-50 lg:hidden" @close="drawerOpen = false">
                <TransitionChild
                    enter="transition-opacity duration-200"
                    enter-from="opacity-0"
                    leave="transition-opacity duration-150"
                    leave-to="opacity-0"
                >
                    <div class="fixed inset-0 bg-overlay" aria-hidden="true" />
                </TransitionChild>

                <TransitionChild
                    enter="transition-transform duration-200"
                    enter-from="-translate-x-full"
                    leave="transition-transform duration-150"
                    leave-to="-translate-x-full"
                >
                    <DialogPanel class="fixed inset-y-0 left-0 flex w-80 max-w-[85vw] flex-col bg-bg shadow-card">
                        <div class="flex h-14 items-center justify-between border-b px-4">
                            <BrandLogo />
                            <button
                                type="button"
                                class="-mr-2 inline-flex h-11 w-11 items-center justify-center rounded"
                                aria-label="Fechar menu"
                                @click="drawerOpen = false"
                            >
                                <X class="h-6 w-6" :stroke-width="1.75" />
                            </button>
                        </div>
                        <ul class="flex-1 overflow-y-auto py-2">
                            <li v-for="item in storeMenu" :key="item.href">
                                <Link
                                    :href="item.href"
                                    class="flex min-h-11 items-center px-4 text-base font-medium hover:bg-surface"
                                    :class="item.highlight ? highlightClass : 'text-ink'"
                                    @click="drawerOpen = false"
                                >
                                    {{ item.label }}
                                </Link>
                            </li>
                        </ul>
                        <div class="border-t p-4">
                            <Link
                                :href="user ? '/conta' : '/login'"
                                class="flex min-h-11 items-center gap-2 font-medium"
                                @click="drawerOpen = false"
                            >
                                <User class="h-5 w-5" :stroke-width="1.75" />
                                {{ user ? `Olá, ${firstName}` : 'Entrar ou cadastrar' }}
                            </Link>
                        </div>
                    </DialogPanel>
                </TransitionChild>
            </Dialog>
        </TransitionRoot>
    </header>
</template>
