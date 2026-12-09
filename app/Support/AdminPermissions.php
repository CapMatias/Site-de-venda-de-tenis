<?php

namespace App\Support;

/** Permission matrix of docs/06. Roles are created by RolesSeeder; admins may add custom ones. */
final class AdminPermissions
{
    public const ADMIN_ROLE = 'Administrador';

    /** @var array<string, string> */
    public const LABELS = [
        'dashboard.view' => 'Ver faturamento no dashboard',
        'products.view' => 'Ver produtos',
        'products.manage' => 'Criar e editar produtos e preços',
        'stock.manage' => 'Ajustar estoque',
        'orders.view' => 'Ver pedidos',
        'orders.fulfill' => 'Separar, etiqueta, rastreio e nota fiscal',
        'orders.cancel' => 'Cancelar pedidos',
        'orders.refund' => 'Estornar pagamentos',
        'customers.view' => 'Ver clientes',
        'customers.export_delete' => 'Exportar e anonimizar clientes (LGPD)',
        'returns.approve' => 'Aprovar ou recusar trocas',
        'returns.receive' => 'Receber devoluções',
        'reviews.moderate' => 'Moderar avaliações',
        'marketing.manage' => 'Cupons, promoções, banners e vitrines',
        'reports.view' => 'Relatórios',
        'settings.manage' => 'Configurações da loja',
        'users.manage' => 'Equipe e perfis',
        'audit.view' => 'Auditoria',
    ];

    /** @var array<string, list<string>> */
    public const ROLES = [
        'Gerente' => ['dashboard.view', 'products.view', 'products.manage', 'stock.manage', 'orders.view', 'orders.fulfill', 'orders.cancel',
            'orders.refund', 'customers.view', 'returns.approve', 'returns.receive', 'reviews.moderate', 'marketing.manage', 'reports.view', 'audit.view'],
        'Estoque' => ['products.view', 'stock.manage', 'orders.view', 'orders.fulfill', 'returns.receive'],
        'Atendimento' => ['products.view', 'orders.view', 'orders.cancel', 'customers.view', 'returns.approve', 'reviews.moderate'],
        'Marketing' => ['dashboard.view', 'products.view', 'reviews.moderate', 'marketing.manage', 'reports.view'],
    ];
}
