<?php

use App\Actions\Admin\ApplyPromotions;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Banner;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

it('lists customers, exports and anonymizes them only with the LGPD permission', function () {
    $customer = User::factory()->create(['name' => 'Joana Cliente', 'cpf' => '52998224725']);

    asStaff($this, staffUser('Atendimento'))->get('/admin/clientes?q=529.982')
        ->assertInertia(fn (Assert $page) => $page->component('Admin/Customers/Index')->where('customers.data.0.name', 'Joana Cliente'));
    asStaff($this, staffUser('Atendimento'))->get("/admin/clientes/{$customer->id}")->assertInertia(fn (Assert $page) => $page->where('customer.cpf', '52998224725'));
    asStaff($this, staffUser('Gerente'))->get("/admin/clientes/{$customer->id}/exportar")->assertForbidden();

    $admin = staffUser();
    asStaff($this, $admin)->get("/admin/clientes/{$customer->id}/exportar")->assertOk()->assertJsonPath('conta.cpf', '52998224725');
    asStaff($this, $admin)->post("/admin/clientes/{$customer->id}/anonimizar", ['confirm' => 'sim'])->assertSessionHasErrors('confirm');
    asStaff($this, $admin)->post("/admin/clientes/{$customer->id}/anonimizar", ['confirm' => 'ANONIMIZAR'])->assertRedirect('/admin/clientes');

    expect(User::withTrashed()->find($customer->id))->cpf->toBeNull()->name->toBe('Cliente removido');
    asStaff($this, $admin)->get("/admin/clientes/{$admin->id}")->assertNotFound();
});

it('creates coupons in cents with restrictions and keeps used ones', function () {
    $marketing = staffUser('Marketing');
    $product = Product::factory()->create();

    asStaff($this, $marketing)->post('/admin/cupons', ['code' => ' bemvindo ', 'type' => 'fixed', 'value' => '25.50', 'min_order' => '199.90', 'products' => [$product->id], 'is_active' => true, 'starts_at' => '2026-12-10T08:00'])
        ->assertSessionHasNoErrors();
    $coupon = Coupon::query()->sole();
    expect($coupon->code)->toBe('BEMVINDO')->and($coupon->value)->toBe(2550)->and($coupon->min_order_cents)->toBe(19990)
        ->and($coupon->restrictions)->toBe(['products' => [$product->id]])
        ->and($coupon->starts_at->toDateTimeString())->toBe('2026-12-10 11:00:00'); // Brasília 08:00 = 11:00 UTC

    asStaff($this, $marketing)->post('/admin/cupons', ['code' => 'BEMVINDO', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors(['code', 'value']);
    asStaff($this, $marketing)->put("/admin/cupons/{$coupon->id}", ['code' => 'BEMVINDO', 'type' => 'free_shipping', 'is_active' => true])->assertSessionHasNoErrors();
    expect($coupon->fresh()->type)->toBe(CouponType::FreeShipping)->and($coupon->fresh()->restrictions)->toBeNull();

    $order = adminOrder(OrderStatus::Paid);
    $coupon->redemptions()->create(['user_id' => $order->user_id, 'order_id' => $order->id]);
    asStaff($this, $marketing)->delete("/admin/cupons/{$coupon->id}");
    expect($coupon->fresh())->not->toBeNull()->is_active->toBeFalse();
});

it('runs a scheduled promotion and restores prices at the end', function () {
    $marketing = staffUser('Marketing');
    $color = ProductColor::factory()->create(['price_cents' => 40000, 'sale_price_cents' => 35000]);

    asStaff($this, $marketing)->post('/admin/promocoes', [
        'name' => 'Black Friday', 'percent' => 30, 'products' => [$color->product_id],
        'starts_at' => now('America/Sao_Paulo')->addHour()->format('Y-m-d\TH:i'), 'ends_at' => now('America/Sao_Paulo')->addDays(2)->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();
    $promotion = Promotion::query()->sole();
    expect($promotion->status)->toBe('scheduled')->and($color->fresh()->sale_price_cents)->toBe(35000);

    asStaff($this, $marketing)->post('/admin/promocoes', [
        'name' => 'Outra', 'percent' => 10, 'products' => [$color->product_id],
        'starts_at' => now('America/Sao_Paulo')->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now('America/Sao_Paulo')->addDays(3)->format('Y-m-d\TH:i'),
    ])->assertSessionHasErrors('products');

    $this->travel(2)->hours();
    app(ApplyPromotions::class)();
    expect($promotion->fresh()->status)->toBe('active')->and($color->fresh()->sale_price_cents)->toBe(28000);

    $this->travel(3)->days();
    app(ApplyPromotions::class)();
    expect($promotion->fresh()->status)->toBe('ended')->and($color->fresh()->sale_price_cents)->toBe(35000);
});

it('manages banners and what the home shows', function () {
    Storage::fake('public');
    $marketing = staffUser('Marketing');

    asStaff($this, $marketing)->post('/admin/banners', ['title' => 'Verão', 'url' => 'javascript:alert(1)', 'desktop' => UploadedFile::fake()->image('d.jpg', 1920, 600)])->assertSessionHasErrors('url');
    asStaff($this, $marketing)->post('/admin/banners', ['title' => 'Verão', 'url' => '/ofertas', 'is_active' => true, 'desktop' => UploadedFile::fake()->image('d.jpg', 1920, 600)])->assertSessionHasNoErrors();
    $banner = Banner::query()->sole();
    expect($banner->image_mobile)->toBe($banner->image_desktop);

    asStaff($this, $marketing)->put('/admin/home', ['announcements' => ['Troca grátis', ''], 'shelves' => ['ofertas']])->assertSessionHasNoErrors();
    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('brand.announcements', ['Troca grátis'])
        ->has('shelves', 1)->where('shelves.0.title', 'Ofertas')
        ->where('banners.0.title', 'Verão'));
});

it('moderates reviews with a public reply', function () {
    $product = Product::factory()->create();
    $review = Review::query()->create(['product_id' => $product->id, 'user_id' => User::factory()->create()->id, 'rating' => 4, 'title' => 'Bom', 'body' => 'Confortável', 'status' => ReviewStatus::Pending]);

    asStaff($this, staffUser('Estoque'))->get('/admin/avaliacoes')->assertForbidden();
    asStaff($this, staffUser('Atendimento'))->get('/admin/avaliacoes')->assertInertia(fn (Assert $page) => $page->component('Admin/Reviews')->has('reviews.data', 1));
    asStaff($this, staffUser('Atendimento'))->post("/admin/avaliacoes/{$review->id}", ['action' => 'approve', 'store_reply' => 'Obrigado!'])->assertSessionHas('success');

    expect($review->fresh())->status->toBe(ReviewStatus::Approved)->store_reply->toBe('Obrigado!')
        ->and($product->fresh()->rating_count)->toBe(1);
});
