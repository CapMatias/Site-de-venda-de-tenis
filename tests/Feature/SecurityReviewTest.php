<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

// docs/08 review (Fase 8): bot protection and logged staff access to personal data.

it('requires a valid Turnstile token on public forms once the keys are set', function () {
    Mail::fake();
    config(['services.turnstile' => ['site_key' => 'site-key', 'secret' => 'secret-key'], 'brand.contact.email' => 'sac@example.com']);
    Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);
    $form = ['name' => 'Ana Souza', 'email' => 'ana@example.com', 'message' => 'Quero saber do meu pedido.'];

    $this->get('/contato')->assertInertia(fn ($page) => $page->where('store.turnstile', 'site-key'));
    $this->post('/contato', $form)->assertSessionHasErrors('turnstile');
    $this->post('/contato', [...$form, 'turnstile' => 'bad'])->assertSessionHasErrors('turnstile');
    $this->post('/contato', [...$form, 'turnstile' => 'good'])->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'siteverify') && ($request->data()['secret'] ?? null) === 'secret-key' && ($request->data()['response'] ?? null) === 'good');
    $this->post('/register', ['name' => 'Ana Souza'])->assertSessionHasErrors('turnstile');
    $this->post('/avise-me', ['email' => 'ana@example.com'])->assertSessionHasErrors('turnstile');
});

it('stays out of the way while Turnstile is not configured', function () {
    config(['services.turnstile' => ['site_key' => null, 'secret' => null]]);

    $this->get('/contato')->assertInertia(fn ($page) => $page->where('store.turnstile', null));
    $this->post('/avise-me', ['email' => 'ana@example.com'])->assertSessionDoesntHaveErrors('turnstile');
});

it('logs when staff opens a customer profile', function () {
    $customer = User::factory()->create();

    asStaff($this, staffUser())->get("/admin/clientes/{$customer->id}")->assertOk();

    expect(AuditLog::query()->where('action', 'customer.viewed')->where('auditable_id', $customer->id)->exists())->toBeTrue();
});
