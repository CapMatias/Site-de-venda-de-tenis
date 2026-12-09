<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\TeamInvitation;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use PragmaRX\Google2FA\Google2FA;

it('keeps guests and customers out of the panel', function () {
    $this->get('/admin')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('forces staff to set up 2FA before anything else', function () {
    (new RolesSeeder)->run();
    $user = User::factory()->create();
    $user->forceFill(['is_staff' => true])->save();
    $user->assignRole('Gerente');

    $this->actingAs($user)->get('/admin/equipe')->assertRedirect('/admin/2fa/configurar');
    $this->actingAs($user)->get('/admin/2fa/configurar')->assertInertia(fn (Assert $page) => $page->component('Admin/TwoFactorSetup')->whereNot('qr', null));

    $secret = decrypt($user->fresh()->two_factor_secret);
    $this->actingAs($user)->post('/admin/2fa/configurar', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->actingAs($user)->post('/admin/2fa/configurar', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/admin/2fa/configurar');

    expect($user->fresh()->two_factor_confirmed_at)->not->toBeNull();
    $this->actingAs($user)->get('/admin')->assertOk();
});

it('asks for the 2FA code on each new session and accepts a recovery code once', function () {
    $user = staffUser();
    $user->forceFill(['two_factor_recovery_codes' => encrypt(json_encode(['abcde-fghij']))])->save();

    $this->actingAs($user)->get('/admin/equipe')->assertRedirect('/admin/2fa');
    $this->actingAs($user)->post('/admin/2fa', ['code' => '123456'])->assertSessionHasErrors('code');
    $this->actingAs($user)->post('/admin/2fa', ['code' => (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXP')])->assertRedirect('/admin/equipe');

    $this->flushSession();
    $this->actingAs($user)->post('/admin/2fa', ['code' => 'abcde-fghij'])->assertRedirect('/admin');
    expect($user->fresh()->recoveryCodes())->not->toContain('abcde-fghij');
});

it('ends the session of a deactivated member', function () {
    $user = staffUser('Atendimento');
    $user->forceFill(['deactivated_at' => now()])->save();

    asStaff($this, $user)->get('/admin')->assertRedirect('/login');
    $this->assertGuest();
});

// One GET per area of the matrix (docs/06). Write routes use the same middleware groups.
it('applies the permission matrix on the server', function (string $role, array $allowed) {
    $areas = [
        '/admin/produtos' => 'products.view', '/admin/produtos/novo' => 'products.manage', '/admin/estoque' => 'stock.manage',
        '/admin/pedidos' => 'orders.view', '/admin/clientes' => 'customers.view', '/admin/marketing' => 'marketing.manage',
        '/admin/avaliacoes' => 'reviews.moderate', '/admin/trocas' => 'returns', '/admin/relatorios' => 'reports.view',
        '/admin/configuracoes' => 'settings.manage', '/admin/equipe' => 'users.manage', '/admin/auditoria' => 'audit.view',
    ];
    $user = staffUser($role);
    asStaff($this, $user)->get('/admin')->assertOk();
    foreach ($areas as $url => $area) {
        asStaff($this, $user)->get($url)->assertStatus(in_array($area, $allowed, true) ? 200 : 403);
    }
})->with([
    'Administrador' => ['Administrador', ['products.view', 'products.manage', 'stock.manage', 'orders.view', 'customers.view', 'marketing.manage', 'reviews.moderate', 'returns', 'reports.view', 'settings.manage', 'users.manage', 'audit.view']],
    'Gerente' => ['Gerente', ['products.view', 'products.manage', 'stock.manage', 'orders.view', 'customers.view', 'marketing.manage', 'reviews.moderate', 'returns', 'reports.view', 'audit.view']],
    'Estoque' => ['Estoque', ['products.view', 'stock.manage', 'orders.view', 'returns']],
    'Atendimento' => ['Atendimento', ['products.view', 'orders.view', 'customers.view', 'reviews.moderate', 'returns']],
    'Marketing' => ['Marketing', ['products.view', 'marketing.manage', 'reviews.moderate', 'reports.view']],
]);

it('hides revenue from roles without dashboard.view', function () {
    asStaff($this, staffUser('Estoque'))->get('/admin')->assertInertia(fn (Assert $page) => $page->where('sales', null));
    asStaff($this, staffUser('Marketing'))->get('/admin')->assertInertia(fn (Assert $page) => $page->whereNot('sales', null));
});

it('invites a team member with a password link and audits it', function () {
    Notification::fake();
    $admin = staffUser();

    asStaff($this, $admin)->post('/admin/equipe', ['name' => 'Bia Estoque', 'email' => 'bia@example.com', 'role' => 'Estoque'])->assertSessionHasNoErrors();

    $member = User::query()->where('email', 'bia@example.com')->sole();
    expect($member->is_staff)->toBeTrue()->and($member->hasRole('Estoque'))->toBeTrue();
    Notification::assertSentTo($member, TeamInvitation::class, fn ($n) => str_contains((string) $n->passwordUrl, 'reset-password'));
    expect(AuditLog::query()->where('action', 'team.invited')->exists())->toBeTrue();

    asStaff($this, $admin)->patch("/admin/equipe/{$member->id}", ['active' => false])->assertRedirect();
    expect($member->fresh()->deactivated_at)->not->toBeNull();
    asStaff($this, $admin)->patch("/admin/equipe/{$admin->id}", ['active' => false])->assertStatus(422);
});

it('promotes the first admin from the command line', function () {
    $user = User::factory()->create(['email' => 'dona@example.com']);

    $this->artisan('admin:promote', ['email' => 'dona@example.com'])->assertSuccessful();

    expect($user->fresh()->is_staff)->toBeTrue()->and($user->fresh()->hasRole('Administrador'))->toBeTrue();
});
