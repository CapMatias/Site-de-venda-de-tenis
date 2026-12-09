<script setup>
import { Link } from '@inertiajs/vue3';
import PriceBlock from './PriceBlock.vue';
import RatingStars from './RatingStars.vue';
import WishlistButton from './WishlistButton.vue';
defineProps({
    product: { type: Object, required: true },
    eager: { type: Boolean, default: false },
});
</script>

<template>
    <article class="group relative flex flex-col">
        <Link :href="product.url" tabindex="-1" aria-hidden="true" class="relative block aspect-square overflow-hidden rounded bg-surface">
            <img
                v-if="product.image"
                :src="product.image.url"
                :alt="product.image.alt"
                width="400"
                height="400"
                :loading="eager ? 'eager' : 'lazy'"
                :fetchpriority="eager ? 'high' : 'auto'"
                decoding="async"
                class="h-full w-full object-cover transition-opacity duration-300"
                :class="product.image_hover ? 'group-hover:opacity-0' : ''"
            />
            <img
                v-if="product.image_hover"
                :src="product.image_hover.url"
                alt=""
                width="400"
                height="400"
                loading="lazy"
                decoding="async"
                class="absolute inset-0 h-full w-full object-cover opacity-0 transition-opacity duration-300 group-hover:opacity-100"
            />
            <span
                v-if="product.badge"
                class="absolute left-2 top-2 rounded-sm px-2 py-0.5 text-xs font-bold"
                :class="product.badge.type === 'discount' ? 'bg-accent text-ink' : 'bg-ink text-bg'"
            >
                {{ product.badge.label }}
            </span>
        </Link>
        <WishlistButton class="absolute right-2 top-2" :product-id="product.id" :product-slug="product.slug" :product-name="product.name" />

        <div class="mt-3 flex flex-1 flex-col gap-1">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">{{ product.brand }}</p>
            <h3 class="line-clamp-2 text-sm font-medium leading-snug">
                <Link :href="product.url" class="hover:text-brand">
                    {{ product.name }}
                    <span class="absolute inset-0" aria-hidden="true" />
                </Link>
            </h3>
            <RatingStars v-if="product.rating_count" :rating="product.rating" :count="product.rating_count" />
            <PriceBlock v-if="product.price" :price="product.price" class="mt-1" />
            <ul class="mt-2 flex items-center gap-1.5" :aria-label="`${product.colors.length} cores disponíveis`">
                <li
                    v-for="color in product.colors.slice(0, 4)"
                    :key="color.slug"
                    class="h-4 w-4 rounded-full border"
                    :style="{ backgroundColor: color.hex }"
                    :title="color.name"
                />
                <li v-if="product.colors.length > 4" class="text-xs text-ink-muted">+{{ product.colors.length - 4 }}</li>
            </ul>
        </div>
    </article>
</template>
