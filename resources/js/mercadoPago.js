// Loads the Mercado Pago JS SDK once, only on the payment page (card data never touches our server).
let instance = null;

export function loadMercadoPago(publicKey) {
    instance ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://sdk.mercadopago.com/js/v2';
        script.onload = () => resolve(new window.MercadoPago(publicKey, { locale: 'pt-BR' }));
        script.onerror = () => {
            instance = null;
            reject(new Error('Mercado Pago SDK failed to load'));
        };
        document.head.appendChild(script);
    });
    return instance;
}

// Laravel's XSRF-TOKEN cookie, for the few JSON POSTs done with fetch.
export function xsrfToken() {
    return decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
}
