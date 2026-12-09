<?php

use App\Http\Controllers\Store\ConsentController;
use App\Mail\ContactMail;
use App\Models\AuditLog;
use App\Models\Consent;
use App\Models\Page;
use App\Models\ProductColor;
use App\Models\Variant;
use App\Services\Settings;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

it('shows institutional pages with tokens replaced and FAQ structured data', function () {
    config(['brand.legal.company_name' => 'Tênis & Cia Ltda']);

    $this->get('/privacidade')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Store/Page')
        ->where('page.slug', 'privacidade')
        ->where('page.body', fn (string $body) => str_contains($body, 'Tênis &amp; Cia Ltda') && ! str_contains($body, '{empresa}'))
        ->where('faq', null));

    $this->get('/faq')->assertInertia(fn (Assert $page) => $page->has('faq', 6)->where('faq.0.q', 'Os produtos são originais?'));
    $this->get('/pagina-que-nao-existe')->assertNotFound();
});

it('sends the contact form to the SAC inbox, ignoring bots', function () {
    Mail::fake();
    config(['brand.contact.email' => 'sac@example.com']);
    $form = ['name' => 'Ana Souza', 'email' => 'ana@example.com', 'order' => '', 'message' => 'Quero saber do meu pedido.'];

    $this->post('/contato', $form)->assertSessionHasNoErrors()->assertSessionHas('success');
    Mail::assertQueued(ContactMail::class, fn (ContactMail $mail) => $mail->hasTo('sac@example.com') && $mail->hasReplyTo('ana@example.com'));

    $this->post('/contato', [...$form, 'website' => 'http://spam.example'])->assertSessionHas('success');
    Mail::assertQueuedCount(1);

    $this->post('/contato', [...$form, 'message' => 'curta', 'email' => 'x'])->assertSessionHasErrors(['message', 'email']);
});

it('records cookie consent and shares it with the pages', function () {
    $this->get('/sobre')->assertInertia(fn (Assert $page) => $page->where('store.consent', null));

    $response = $this->post('/cookies/consentimento', ['performance' => true, 'marketing' => false])->assertRedirect();
    $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === ConsentController::COOKIE);
    expect($cookie)->not->toBeNull()->and($cookie->isHttpOnly())->toBeTrue();

    $consent = Consent::query()->sole();
    expect($consent->categories)->toEqual(['necessary' => true, 'performance' => true, 'marketing' => false])
        ->and($consent->version)->toBe(config('store.consent_version'));

    $value = json_encode(['id' => $consent->cookie_id, 'v' => config('store.consent_version'), 'performance' => true, 'marketing' => false]);
    $this->withCookie(ConsentController::COOKIE, $value)->get('/sobre')
        ->assertInertia(fn (Assert $page) => $page->where('store.consent', ['performance' => true, 'marketing' => false]));

    // A new policy version asks again.
    $old = json_encode(['id' => 'x', 'v' => '2020-01', 'performance' => true, 'marketing' => true]);
    $this->withCookie(ConsentController::COOKIE, $old)->get('/sobre')->assertInertia(fn (Assert $page) => $page->where('store.consent', null));

    $this->post('/cookies/consentimento', ['performance' => 'talvez'])->assertSessionHasErrors(['performance', 'marketing']);
});

it('sends security headers with a nonce-based CSP', function () {
    $response = $this->get('/sobre')->assertOk();

    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("'nonce-")->toContain("object-src 'none'")->toContain("frame-ancestors 'self'");
});

it('serves sitemap, robots and the Google Shopping feed', function () {
    $color = ProductColor::factory()->create(['price_cents' => 29990, 'sale_price_cents' => 24990]);
    $color->product->update(['is_active' => true]);
    Variant::factory()->create(['product_color_id' => $color->id, 'sku' => 'SKU-40', 'ean' => '7891234567895', 'size' => '40', 'stock' => 2, 'reserved' => 0]);
    Variant::factory()->create(['product_color_id' => $color->id, 'sku' => 'SKU-41', 'ean' => null, 'size' => '41', 'stock' => 1, 'reserved' => 1]);

    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(url("/produto/{$color->product->slug}"), false)->assertSee(url('/privacidade'), false);

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.url('/sitemap.xml'));

    $feed = $this->get('/feeds/google.xml')->assertOk()->getContent();
    expect($feed)->toContain('<g:id>SKU-40</g:id>')
        ->toContain('<g:price>299.90 BRL</g:price>')
        ->toContain('<g:sale_price>249.90 BRL</g:sale_price>')
        ->toContain('<g:gtin>7891234567895</g:gtin>')
        ->toContain('<g:availability>in_stock</g:availability>')
        ->toContain('<g:availability>out_of_stock</g:availability>')
        ->toContain('<g:identifier_exists>no</g:identifier_exists>')
        ->toContain('<g:size_system>BR</g:size_system>');
    expect(simplexml_load_string($feed))->not->toBeFalse();
});

it('lets admins edit institutional pages, sanitized and audited', function () {
    $form = ['title' => 'Sobre a loja', 'seo_description' => 'Nossa história', 'body' => '<p>Olá</p><script>alert(1)</script>'];

    asStaff($this, staffUser('Estoque'))->put('/admin/paginas/sobre', $form)->assertForbidden();
    asStaff($this, staffUser())->get('/admin/paginas/faq')->assertInertia(fn (Assert $page) => $page->component('Admin/Pages')->where('current.slug', 'faq')->has('pages', 10));
    asStaff($this, staffUser())->put('/admin/paginas/sobre', $form)->assertSessionHasNoErrors();

    expect(Page::query()->where('slug', 'sobre')->sole()->body)->toBe('<p>Olá</p>')
        ->and(AuditLog::query()->where('action', 'page.updated')->exists())->toBeTrue();
});

it('shares the WhatsApp button settings only when it is on and has a number', function () {
    $settings = app(Settings::class);
    $settings->set('whatsapp_number', null);
    $this->get('/sobre')->assertInertia(fn (Assert $page) => $page->where('store.whatsapp', null));

    $settings->set('whatsapp_number', '5511999999999');
    $this->get('/sobre')->assertInertia(fn (Assert $page) => $page->where('store.whatsapp.number', '5511999999999')->where('store.whatsapp.start', 9));

    $settings->set('whatsapp_enabled', false);
    $this->get('/sobre')->assertInertia(fn (Assert $page) => $page->where('store.whatsapp', null));
});
