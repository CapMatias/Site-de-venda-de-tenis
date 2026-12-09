<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ApplyPromotions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductColor;
use App\Models\Promotion;
use App\Services\Audit;
use App\Services\ImageStorage;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MarketingController extends Controller
{
    /** Home shelves the team can switch on and off (HomeController builds them). */
    /** The team types dates in Brasília time; the app stores UTC. */
    public const TZ = 'America/Sao_Paulo';

    public const SHELVES = ['lancamentos' => 'Lançamentos', 'mais-vendidos' => 'Mais vendidos', 'ofertas' => 'Ofertas', 'corrida' => 'Para correr', 'marca' => 'Destaques da marca'];

    public function index(Request $request, Settings $settings): Response
    {
        $promoIds = array_filter(array_map('intval', explode(',', (string) $request->query('promo'))));

        return Inertia::render('Admin/Marketing', [
            'coupons' => Coupon::query()->latest('id')->get()->map(fn (Coupon $c) => [
                ...$c->only(['id', 'code', 'max_uses', 'uses_per_user', 'used_count', 'first_purchase_only', 'is_active']),
                'type' => $c->type->value,
                'type_label' => $c->type->label(),
                'value' => $c->type->value === 'fixed' ? $c->value / 100 : $c->value,
                'min_order' => $c->min_order_cents ? $c->min_order_cents / 100 : null,
                'starts_at' => $c->starts_at?->setTimezone(self::TZ)->format('Y-m-d\TH:i'),
                'ends_at' => $c->ends_at?->setTimezone(self::TZ)->format('Y-m-d\TH:i'),
                'brands' => $c->restrictions['brands'] ?? [],
                'categories' => $c->restrictions['categories'] ?? [],
                'products' => $c->restrictions['products'] ?? [],
            ]),
            'promotions' => Promotion::query()->latest('id')->limit(50)->get()->map(fn (Promotion $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'percent' => $p->percent,
                'colors' => count($p->product_color_ids),
                'period' => $p->starts_at->setTimezone(self::TZ)->format('d/m H:i').' a '.$p->ends_at->setTimezone(self::TZ)->format('d/m H:i'),
                'status' => $p->status,
            ]),
            'banners' => Banner::query()->orderBy('position')->get()->map(fn (Banner $b) => [
                ...$b->only(['id', 'title', 'url', 'position', 'is_active', 'image_desktop', 'image_mobile']),
                'starts_at' => $b->starts_at?->setTimezone(self::TZ)->format('Y-m-d\TH:i'),
                'ends_at' => $b->ends_at?->setTimezone(self::TZ)->format('Y-m-d\TH:i'),
            ]),
            'home' => [
                'announcements' => $settings->get('announcements', config('brand.announcements')),
                'shelves' => $settings->get('home_shelves', array_keys(self::SHELVES)),
            ],
            'shelfOptions' => self::SHELVES,
            'promoProducts' => Product::query()->whereIn('id', $promoIds)->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeCoupon(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($request->attributesForModel());
        Audit::log('coupon.created', $coupon, [], $coupon->only(['code', 'type', 'value']));

        return back()->with('success', "Cupom {$coupon->code} criado.");
    }

    public function updateCoupon(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        Audit::save('coupon.updated', $coupon->fill($request->attributesForModel()));

        return back()->with('success', "Cupom {$coupon->code} salvo.");
    }

    public function destroyCoupon(Coupon $coupon): RedirectResponse
    {
        // Used coupons stay for the reports; they are only switched off.
        if ($coupon->redemptions()->exists()) {
            Audit::save('coupon.updated', $coupon->fill(['is_active' => false]));

            return back()->with('success', 'Cupom já usado: foi desativado em vez de excluído.');
        }
        Audit::log('coupon.deleted', $coupon, $coupon->only(['code']));
        $coupon->delete();

        return back()->with('success', 'Cupom excluído.');
    }

    public function storePromotion(Request $request, ApplyPromotions $apply): RedirectResponse
    {
        self::toUtc($request, ['starts_at', 'ends_at']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'percent' => ['required', 'integer', 'min:1', 'max:90'],
            'products' => ['required', 'array', 'min:1'],
            'products.*' => ['integer', 'exists:products,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at', 'after:now'],
        ]);

        $colorIds = ProductColor::query()->whereIn('product_id', $data['products'])->pluck('id')->all();
        // Two promotions on the same colour would restore the wrong price at the end.
        $overlap = Promotion::query()->whereIn('status', ['scheduled', 'active'])
            ->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->get()
            ->contains(fn (Promotion $p) => array_intersect($p->product_color_ids, $colorIds) !== []);
        if ($overlap) {
            throw ValidationException::withMessages(['products' => 'Algum produto já está em outra promoção nesse período.']);
        }

        $promotion = Promotion::query()->create([...$data, 'product_color_ids' => $colorIds, 'status' => 'scheduled']);
        if ($promotion->starts_at->lte(now())) {
            $apply->start($promotion);
        }
        Audit::log('promotion.created', $promotion, [], ['percent' => $promotion->percent, 'colors' => count($colorIds)]);

        return to_route('admin.marketing')->with('success', 'Promoção agendada.');
    }

    public function endPromotion(Promotion $promotion, ApplyPromotions $apply): RedirectResponse
    {
        $apply->end($promotion);
        Audit::log('promotion.ended', $promotion);

        return back()->with('success', 'Promoção encerrada e preços restaurados.');
    }

    public function saveBanner(Request $request, ImageStorage $images, ?Banner $banner = null): RedirectResponse
    {
        self::toUtc($request, ['starts_at', 'ends_at']);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'url' => ['nullable', 'string', 'max:255', 'regex:#^(/|https://)#'],
            'position' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'desktop' => [$banner ? 'nullable' : 'required', 'image', 'max:5120'],
            'mobile' => ['nullable', 'image', 'max:5120'],
        ]);

        $banner ??= new Banner;
        $banner->fill(array_diff_key($data, array_flip(['desktop', 'mobile'])));
        if ($request->hasFile('desktop')) {
            $banner->image_desktop = $images->store($request->file('desktop'), 'banners');
        }
        if ($request->hasFile('mobile')) {
            $banner->image_mobile = $images->store($request->file('mobile'), 'banners');
        }
        $banner->image_mobile ??= $banner->image_desktop;
        Audit::save($banner->exists ? 'banner.updated' : 'banner.created', $banner);

        return back()->with('success', 'Banner salvo.');
    }

    public function destroyBanner(Banner $banner): RedirectResponse
    {
        Audit::log('banner.deleted', $banner, $banner->only(['title']));
        $banner->delete();

        return back()->with('success', 'Banner excluído.');
    }

    public function saveHome(Request $request, Settings $settings): RedirectResponse
    {
        $data = $request->validate([
            'announcements' => ['array', 'max:5'],
            'announcements.*' => ['nullable', 'string', 'max:90'],
            'shelves' => ['array'],
            'shelves.*' => ['in:'.implode(',', array_keys(self::SHELVES))],
        ]);

        $before = ['announcements' => $settings->get('announcements'), 'home_shelves' => $settings->get('home_shelves')];
        $settings->set('announcements', array_values(array_filter($data['announcements'] ?? [])));
        $settings->set('home_shelves', array_values($data['shelves'] ?? []));
        Audit::log('settings.home', null, $before, ['announcements' => $settings->get('announcements'), 'home_shelves' => $settings->get('home_shelves')]);

        return back()->with('success', 'Home atualizada.');
    }

    /** @param  list<string>  $keys */
    public static function toUtc(Request $request, array $keys): void
    {
        foreach ($keys as $key) {
            if ($request->filled($key) && strtotime((string) $request->input($key)) !== false) {
                $request->merge([$key => Carbon::parse((string) $request->input($key), self::TZ)->utc()->toDateTimeString()]);
            }
        }
    }
}
