import { router } from '@inertiajs/vue3';

// GA4 and Meta Pixel load only after the visitor accepts the matching cookie category (docs/08).
const PIXEL_EVENTS = {
    view_item: 'ViewContent',
    add_to_wishlist: 'AddToWishlist',
    add_to_cart: 'AddToCart',
    begin_checkout: 'InitiateCheckout',
    add_payment_info: 'AddPaymentInfo',
    purchase: 'Purchase',
    contact_whatsapp: 'Contact',
};

let ids = {};
let consent = { performance: false, marketing: false };
const loaded = { ga: false, pixel: false };
let lastPixelUrl = null;

function loadScript(src) {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    document.head.appendChild(script);
}

function pixelPageView() {
    if (loaded.pixel && consent.marketing && lastPixelUrl !== location.href) {
        lastPixelUrl = location.href;
        window.fbq('track', 'PageView');
    }
}

export function applyConsent(store) {
    if (typeof window === 'undefined' || !store) return;
    ids = store.analytics ?? {};
    consent = store.consent ?? { performance: false, marketing: false };

    if (ids.ga4) {
        window[`ga-disable-${ids.ga4}`] = !consent.performance;
        if (consent.performance && !loaded.ga) {
            loaded.ga = true;
            window.dataLayer = window.dataLayer || [];
            window.gtag = function gtag() {
                window.dataLayer.push(arguments); // eslint-disable-line prefer-rest-params
            };
            window.gtag('js', new Date());
            window.gtag('config', ids.ga4); // later Inertia visits are counted by GA4 history-change tracking
            loadScript(`https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(ids.ga4)}`);
        }
    }

    if (ids.pixel) {
        if (consent.marketing && !loaded.pixel) {
            loaded.pixel = true;
            const fbq = (window.fbq = function fbq() {
                fbq.callMethod ? fbq.callMethod.apply(fbq, arguments) : fbq.queue.push(arguments); // eslint-disable-line prefer-rest-params
            });
            window._fbq = fbq;
            Object.assign(fbq, { push: fbq, loaded: true, version: '2.0', queue: [] });
            fbq('init', ids.pixel);
            loadScript('https://connect.facebook.net/en_US/fbevents.js');
        } else if (loaded.pixel) {
            window.fbq('consent', consent.marketing ? 'grant' : 'revoke');
        }
        pixelPageView();
    }
}

export function initAnalytics(store) {
    applyConsent(store);
    router.on('navigate', (event) => applyConsent(event.detail.page.props.store));
}

/** GA4 e-commerce event; mirrored to the Meta Pixel standard event when there is one. */
export function track(event, params = {}) {
    if (typeof window === 'undefined') return;
    if (loaded.ga && consent.performance) window.gtag('event', event, params);
    if (loaded.pixel && consent.marketing && PIXEL_EVENTS[event]) {
        window.fbq('track', PIXEL_EVENTS[event], {
            value: params.value,
            currency: params.currency,
            content_ids: params.items?.map((item) => item.item_id),
            content_type: 'product',
        });
    }
}

/** GA4 item from a product card or page ({ id, name, brand, price.cents }). */
export function gaItem(product, extra = {}) {
    return {
        item_id: String(product.reference ?? product.id),
        item_name: product.name,
        item_brand: product.brand?.name ?? product.brand,
        price: (product.price?.cents ?? 0) / 100,
        ...extra,
    };
}
