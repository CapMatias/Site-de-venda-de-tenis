<?php

use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\SearchLog;
use App\Services\Settings;

it('exports sales reports as CSV for the chosen period', function () {
    $order = adminOrder(OrderStatus::Paid, ['coupon_code' => 'BEMVINDO', 'discount_cents' => 1000]);
    adminOrder(OrderStatus::PendingPayment);
    SearchLog::query()->create(['term' => 'Tenis Roxo', 'results_count' => 0]);
    $range = '?from='.now('America/Sao_Paulo')->toDateString().'&to='.now('America/Sao_Paulo')->toDateString();
    $marketing = staffUser('Marketing');

    $csv = asStaff($this, $marketing)->get('/admin/relatorios/vendas-periodo'.$range)->assertOk()->streamedContent();
    expect($csv)->toContain(now('America/Sao_Paulo')->format('d/m/Y').';1;100,00;10,00;0,00');

    foreach (['vendas-produto' => '"Tênis Teste - Preto";1;1;100,00', 'vendas-uf' => 'RJ;1;100,00', 'vendas-pagamento' => 'pix;1;100,00', 'vendas-tamanho' => '40;1;1;100,00',
        'cupons' => 'BEMVINDO;1;10,00;100,00', 'buscas-sem-resultado' => '"tenis roxo";1', 'conciliacao' => $order->number.';paid;mp-'.$order->id] as $report => $line) {
        expect(asStaff($this, $marketing)->get("/admin/relatorios/{$report}{$range}")->streamedContent())->toContain($line);
    }
    foreach (['vendas-marca', 'carrinhos-abandonados', 'equipe'] as $report) {
        asStaff($this, $marketing)->get("/admin/relatorios/{$report}{$range}")->assertOk();
    }
    asStaff($this, $marketing)->get('/admin/relatorios/nao-existe'.$range)->assertNotFound();
    asStaff($this, staffUser('Estoque'))->get('/admin/relatorios/vendas-uf'.$range)->assertForbidden();
});

it('saves commercial settings with audit, only for admins', function () {
    $form = ['pix_discount_percent' => 7, 'pix_expires_minutes' => 30, 'boleto_due_days' => 3, 'max_installments_no_interest' => 6, 'min_installment_cents' => '25.00',
        'handling_days' => 2, 'shipping_extra_cents' => '1.50', 'shipping_extra_percent' => 0, 'free_shipping_min_cents' => '399.90', 'free_shipping_states' => 'sp, rj',
        'max_quantity_per_item' => 5, 'low_stock_threshold' => 3, 'regret_days' => 7, 'exchange_days' => 30, 'defect_days' => 90,
        'whatsapp_enabled' => true, 'whatsapp_number' => '', 'whatsapp_hours_start' => 9, 'whatsapp_hours_end' => 18,
        'whatsapp_message' => 'Olá!', 'whatsapp_message_product' => 'Olá! {nome}', 'whatsapp_message_order' => 'Pedido {numero}', 'ga4_id' => '', 'meta_pixel_id' => ''];

    asStaff($this, staffUser('Gerente'))->put('/admin/configuracoes', $form)->assertForbidden();
    asStaff($this, staffUser())->put('/admin/configuracoes', $form)->assertSessionHasNoErrors();

    $settings = app(Settings::class);
    expect($settings->get('pix_discount_percent'))->toBe(7)
        ->and($settings->get('free_shipping_min_cents'))->toBe(39990)
        ->and($settings->get('free_shipping_states'))->toBe(['SP', 'RJ'])
        ->and(AuditLog::query()->where('action', 'settings.updated')->sole()->after)->toHaveKeys(['pix_discount_percent', 'free_shipping_min_cents']);

    asStaff($this, staffUser())->put('/admin/configuracoes', [...$form, 'regret_days' => 3, 'free_shipping_states' => 'São Paulo'])->assertSessionHasErrors(['regret_days', 'free_shipping_states']);
});
