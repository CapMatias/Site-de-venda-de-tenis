<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Cookie banner (docs/08): stores the choice in an encrypted cookie and keeps proof in `consents`. */
class ConsentController extends Controller
{
    public const COOKIE = 'consent';

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'performance' => ['required', 'boolean'],
            'marketing' => ['required', 'boolean'],
        ]);
        $choice = ['performance' => (bool) $data['performance'], 'marketing' => (bool) $data['marketing']];
        $id = self::read($request)['id'] ?? Str::random(32);

        Consent::query()->create([
            'user_id' => $request->user()?->id,
            'cookie_id' => $id,
            'categories' => ['necessary' => true, ...$choice],
            'version' => config('store.consent_version'),
            'ip' => $request->ip(),
        ]);

        $value = (string) json_encode(['id' => $id, 'v' => config('store.consent_version'), ...$choice]);

        return back()->withCookie(cookie(self::COOKIE, $value, 60 * 24 * 180));
    }

    /**
     * Current choice, or null when the visitor has not chosen yet or the policy version changed.
     *
     * @return array{performance: bool, marketing: bool}|null
     */
    public static function current(Request $request): ?array
    {
        $raw = self::read($request);
        if (($raw['v'] ?? null) !== config('store.consent_version')) {
            return null;
        }

        return ['performance' => (bool) ($raw['performance'] ?? false), 'marketing' => (bool) ($raw['marketing'] ?? false)];
    }

    /** @return array<string, mixed> */
    private static function read(Request $request): array
    {
        $raw = json_decode((string) $request->cookie(self::COOKIE), true);

        return is_array($raw) ? $raw : [];
    }
}
