// Store menu (docs/03-funcionalidades.md §3.1). Routes are created in Phase 1.
export const storeMenu = [
    { label: 'Masculino', href: '/masculino' },
    { label: 'Feminino', href: '/feminino' },
    { label: 'Infantil', href: '/infantil' },
    { label: 'Corrida', href: '/corrida' },
    { label: 'Casual', href: '/casual' },
    { label: 'Treino', href: '/treino' },
    { label: 'Marcas', href: '/marcas' },
    { label: 'Ofertas', href: '/ofertas', highlight: true },
];

export const footerLinks = {
    institutional: [
        { label: 'Sobre nós', href: '/sobre' },
        { label: 'Privacidade', href: '/privacidade' },
        { label: 'Cookies', href: '/cookies' },
        { label: 'Termos de uso', href: '/termos' },
    ],
    help: [
        { label: 'Como comprar', href: '/como-comprar' },
        { label: 'Formas de pagamento', href: '/formas-de-pagamento' },
        { label: 'Frete e entrega', href: '/frete-e-entrega' },
        { label: 'Trocas e devoluções', href: '/trocas-e-devolucoes' },
        { label: 'Perguntas frequentes', href: '/faq' },
        { label: 'Contato', href: '/contato' },
    ],
};

export const paymentMethods = ['Pix', 'Visa', 'Mastercard', 'Elo', 'Amex', 'Hipercard', 'Boleto'];
