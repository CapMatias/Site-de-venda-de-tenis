<script setup>
import { miniCartOpen } from '@/miniCart';
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { Link, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { computed } from 'vue';

// Side drawer shown after adding a product (docs/03 §3.6). Data comes from the shared `cart` prop.
const page = usePage();
const cart = computed(() => page.props.cart ?? { count: 0, items: [], subtotal: 'R$ 0,00' });
const close = () => (miniCartOpen.value = false);
</script>

<template>
    <TransitionRoot :show="miniCartOpen" as="template">
        <Dialog class="relative z-50" @close="close">
            <TransitionChild
                as="template"
                enter="duration-200 ease-out"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="duration-150 ease-in"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-overlay" aria-hidden="true" />
            </TransitionChild>

            <div class="fixed inset-y-0 right-0 flex max-w-full">
                <TransitionChild
                    as="template"
                    enter="transform transition duration-200 ease-out"
                    enter-from="translate-x-full"
                    enter-to="translate-x-0"
                    leave="transform transition duration-150 ease-in"
                    leave-from="translate-x-0"
                    leave-to="translate-x-full"
                >
                    <DialogPanel class="flex h-full w-screen max-w-sm flex-col bg-bg shadow-xl">
                        <div class="flex items-center justify-between border-b px-5 py-3">
                            <DialogTitle class="font-display text-lg font-bold">Seu carrinho ({{ cart.count }})</DialogTitle>
                            <button type="button" class="inline-flex h-11 w-11 items-center justify-center rounded hover:bg-surface" aria-label="Fechar carrinho" @click="close">
                                <X class="h-5 w-5" :stroke-width="1.75" />
                            </button>
                        </div>

                        <p v-if="!cart.items.length" class="p-5 text-ink-muted">Seu carrinho está vazio.</p>
                        <ul v-else class="flex-1 divide-y overflow-y-auto px-5">
                            <li v-for="item in cart.items" :key="item.id" class="flex gap-3 py-4">
                                <img
                                    v-if="item.image"
                                    :src="item.image.url"
                                    :alt="item.image.alt"
                                    width="80"
                                    height="80"
                                    class="h-20 w-20 shrink-0 rounded bg-surface object-contain"
                                />
                                <div class="min-w-0 flex-1 text-sm">
                                    <Link :href="item.url" class="line-clamp-2 font-medium hover:text-brand" @click="close">{{ item.name }}</Link>
                                    <p class="mt-1 text-ink-muted">{{ item.color }} · Tam. {{ item.size }} · Qtd. {{ item.quantity }}</p>
                                    <p class="mt-1 font-semibold tabular-nums">{{ item.total }}</p>
                                </div>
                            </li>
                        </ul>

                        <div v-if="cart.items.length" class="border-t p-5">
                            <p class="flex justify-between font-semibold">
                                <span>Subtotal</span>
                                <span class="tabular-nums">{{ cart.subtotal }}</span>
                            </p>
                            <Link
                                href="/checkout"
                                class="mt-4 flex min-h-12 items-center justify-center rounded bg-brand font-semibold text-brand-contrast hover:bg-brand-hover"
                                @click="close"
                            >
                                Finalizar compra
                            </Link>
                            <Link
                                href="/carrinho"
                                class="mt-3 flex min-h-12 items-center justify-center rounded border-2 border-ink font-semibold hover:bg-surface"
                                @click="close"
                            >
                                Ver carrinho
                            </Link>
                        </div>
                    </DialogPanel>
                </TransitionChild>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
