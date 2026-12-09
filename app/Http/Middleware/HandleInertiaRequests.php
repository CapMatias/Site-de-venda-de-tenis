<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Store\ConsentController;
use App\Models\Brand;
use App\Models\Category;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            // Only what every page needs: never ship CPF, phone or staff flags to the browser.
            'auth' => [
                'user' => $request->user()?->only(['id', 'name', 'email', 'email_verified_at']),
            ],
            'brand' => fn () => [...config('brand'), 'announcements' => app(Settings::class)->get('announcements', config('brand.announcements'))],
            // Admin menu visibility only; routes check permissions on the server.
            'permissions' => fn () => $request->user()?->is_staff ? $request->user()->getAllPermissions()->pluck('name') : [],
            // Product ids in the wishlist, for the heart buttons.
            'wishlist' => fn () => $request->user()?->wishlists()->pluck('product_id')->all() ?? [],
            // Mini-cart and header badge (read-only; the cart page recomputes everything).
            'cart' => fn () => app(CartSummary::class)->mini(app(CartService::class)->current($request)),
            'lastCep' => fn () => app(CartService::class)->lastCep($request),
            'googleLogin' => filled(config('services.google.client_id')),
            // WhatsApp button, analytics ids and the visitor's cookie choices (Phase 7).
            'store' => fn () => $this->store($request),
            // Mega-menu data; invalidated when categories or brands change in the admin (Phase 6).
            'menu' => fn () => Cache::remember('store.menu', now()->addHour(), fn () => [
                'categories' => Category::query()->whereNull('parent_id')->orderBy('position')->get(['name', 'slug'])->toArray(),
                'brands' => Brand::query()->orderBy('name')->get(['name', 'slug'])->toArray(),
            ]),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function store(Request $request): array
    {
        $settings = app(Settings::class);
        $number = $settings->get('whatsapp_number');

        return [
            'whatsapp' => $settings->get('whatsapp_enabled') && filled($number) ? [
                'number' => $number,
                'start' => $settings->int('whatsapp_hours_start'),
                'end' => $settings->int('whatsapp_hours_end'),
                'message' => $settings->get('whatsapp_message'),
                'product' => $settings->get('whatsapp_message_product'),
                'order' => $settings->get('whatsapp_message_order'),
            ] : null,
            'analytics' => ['ga4' => $settings->get('ga4_id'), 'pixel' => $settings->get('meta_pixel_id')],
            'consent' => ConsentController::current($request),
            'turnstile' => config('services.turnstile.secret') ? config('services.turnstile.site_key') : null,
        ];
    }
}
