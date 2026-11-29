<?php

use App\Mail\WelcomeMail;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/** @return array<string, mixed> */
function registration(array $overrides = []): array
{
    return [
        'name' => 'Ana Paula Souza',
        'email' => 'Ana@Example.com',
        'cpf' => '529.982.247-25',
        'phone' => '(11) 91234-5678',
        'birth_date' => '1995-04-10',
        'password' => 'SenhaForte123',
        'password_confirmation' => 'SenhaForte123',
        'terms' => true,
        'marketing_opt_in' => false,
        ...$overrides,
    ];
}

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk();
});

test('new customers register with CPF, phone and accepted terms', function () {
    Mail::fake();
    Notification::fake();

    $this->post('/register', registration())->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    $user = User::query()->firstOrFail();

    expect($user->email)->toBe('ana@example.com')
        ->and($user->cpf)->toBe('52998224725')
        ->and($user->phone)->toBe('11912345678')
        ->and($user->marketing_opt_in)->toBeFalse()
        ->and($user->marketing_opt_in_at)->toBeNull()
        ->and($user->terms_version)->toBe(config('store.terms_version'))
        ->and(Hash::info($user->password)['algoName'])->toBe('argon2id');

    Mail::assertQueued(WelcomeMail::class);
    Notification::assertSentTo($user, QueuedVerifyEmail::class);
});

test('registration validates CPF, phone, terms and duplicates', function () {
    User::factory()->create(['cpf' => '52998224725']);

    $this->post('/register', registration(['cpf' => '111.111.111-11', 'phone' => '1234', 'terms' => false]))
        ->assertSessionHasErrors(['cpf', 'phone', 'terms']);

    $this->post('/register', registration(['email' => 'outra@example.com']))
        ->assertSessionHasErrors(['cpf' => 'Já existe uma conta com este CPF. Tente entrar ou recuperar a senha.']);

    $this->assertGuest();
});

test('marketing opt-in is recorded with its date', function () {
    $this->post('/register', registration(['marketing_opt_in' => true]));

    expect(User::query()->first()->marketing_opt_in_at)->not->toBeNull();
});

test('login locks out after five wrong passwords', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $user->email, 'password' => 'errada']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
