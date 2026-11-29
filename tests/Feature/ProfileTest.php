<?php

use App\Models\Address;
use App\Models\User;

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->create())->get('/conta/dados')->assertOk();
});

test('profile information can be updated, CPF can be set once', function () {
    $user = User::factory()->create(['cpf' => null]);

    $this->actingAs($user)->patch('/conta/dados', [
        'name' => 'Novo Nome',
        'email' => $user->email,
        'cpf' => '529.982.247-25',
        'phone' => '(21) 99876-5432',
        'marketing_opt_in' => true,
    ])->assertSessionHasNoErrors()->assertRedirect('/conta/dados');

    $user->refresh();
    expect($user->name)->toBe('Novo Nome')
        ->and($user->cpf)->toBe('52998224725')
        ->and($user->phone)->toBe('21998765432')
        ->and($user->marketing_opt_in_at)->not->toBeNull();

    // Changing it afterwards is refused.
    $this->actingAs($user)->patch('/conta/dados', ['name' => 'X Y Z', 'email' => $user->email, 'cpf' => '111.444.777-35'])
        ->assertSessionHasErrors('cpf');
});

test('changing the e-mail requires verifying it again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/conta/dados', ['name' => $user->name, 'email' => 'nova@example.com'])->assertSessionHasNoErrors();

    expect($user->refresh()->email_verified_at)->toBeNull();
});

test('deleting the account anonymizes personal data and keeps the record', function () {
    $user = User::factory()->create(['cpf' => '52998224725', 'phone' => '11912345678']);
    Address::query()->create(['user_id' => $user->id, 'recipient' => 'Ana', 'cep' => '01001000', 'street' => 'Praça da Sé', 'number' => '1', 'neighborhood' => 'Sé', 'city' => 'São Paulo', 'state' => 'SP']);

    $this->actingAs($user)->delete('/conta/dados', ['password' => 'password'])->assertRedirect('/');

    $this->assertGuest();
    $this->assertSoftDeleted($user);
    $row = User::withTrashed()->find($user->id);
    expect($row->name)->toBe('Cliente removido')
        ->and($row->email)->toEndWith('@anonimizado.invalid')
        ->and($row->cpf)->toBeNull()
        ->and($row->phone)->toBeNull()
        ->and(Address::query()->count())->toBe(0);
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/conta/dados')->delete('/conta/dados', ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');

    expect($user->fresh())->not->toBeNull();
});

test('google-only accounts confirm deletion by typing EXCLUIR', function () {
    $user = User::factory()->create(['password' => null, 'google_id' => 'g-1']);

    $this->actingAs($user)->delete('/conta/dados', ['confirmation' => 'sim'])->assertSessionHasErrors('confirmation');
    $this->actingAs($user)->delete('/conta/dados', ['confirmation' => 'EXCLUIR'])->assertRedirect('/');

    $this->assertSoftDeleted($user);
});

test('customers can download their data as JSON', function () {
    $user = User::factory()->create(['cpf' => '52998224725']);

    $this->actingAs($user)->get('/conta/dados/exportar')
        ->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="meus-dados.json"')
        ->assertJsonPath('conta.cpf', '52998224725')
        ->assertJsonPath('conta.email', $user->email);
});
