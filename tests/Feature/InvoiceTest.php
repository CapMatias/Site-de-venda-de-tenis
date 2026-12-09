<?php

use App\Contracts\InvoiceProvider;
use App\Models\User;
use App\Services\Providers\NullInvoiceProvider;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('uses the manual invoice provider by default', function () {
    $order = adminOrder(attributes: ['invoice_number' => '123', 'invoice_status' => 'issued']);
    $provider = app(InvoiceProvider::class);

    expect($provider)->toBeInstanceOf(NullInvoiceProvider::class)
        ->and($provider->status($order)->number)->toBe('123')
        ->and($provider->issue($order)->status)->toBe('issued');
});

it('lets fulfillment staff attach the NF-e file and only the buyer download it', function () {
    Storage::fake('local');
    $order = adminOrder();
    $staff = staffUser('Estoque');

    asStaff($this, $staff)->post("/admin/pedidos/{$order->id}/nota-fiscal", [
        'invoice_number' => '1001',
        'invoice_file' => UploadedFile::fake()->create('nota.exe', 10, 'application/x-msdownload'),
    ])->assertSessionHasErrors('invoice_file');

    asStaff($this, $staff)->post("/admin/pedidos/{$order->id}/nota-fiscal", [
        'invoice_number' => '1001',
        'invoice_file' => UploadedFile::fake()->create('danfe.pdf', 50, 'application/pdf'),
    ])->assertSessionHasNoErrors();

    $order->refresh();
    expect($order->invoice_path)->toBe("invoices/{$order->number}.pdf")->and($order->invoice_status)->toBe('issued');
    Storage::disk('local')->assertExists($order->invoice_path);

    asStaff($this, $staff)->get("/admin/pedidos/{$order->id}/nota-fiscal")->assertOk()->assertDownload("nota-fiscal-{$order->number}.pdf");
    asStaff($this, staffUser('Marketing'))->get("/admin/pedidos/{$order->id}/nota-fiscal")->assertForbidden();

    $this->actingAs($order->user)->get("/conta/pedidos/{$order->number}/nota-fiscal")->assertOk();
    $this->actingAs($order->user)->get("/conta/pedidos/{$order->number}")
        ->assertInertia(fn ($page) => $page->where('order.invoice_url', route('account.orders.invoice', $order)));
    $this->actingAs(User::factory()->create())->get("/conta/pedidos/{$order->number}/nota-fiscal")->assertNotFound();
});
