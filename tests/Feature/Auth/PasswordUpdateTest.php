<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('password can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/conta/dados')
        ->put('/password', [
            'current_password' => 'password',
            'password' => 'NovaSenha123',
            'password_confirmation' => 'NovaSenha123',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/conta/dados');

    $this->assertTrue(Hash::check('NovaSenha123', $user->refresh()->password));
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/conta/dados')
        ->put('/password', [
            'current_password' => 'wrong-password',
            'password' => 'NovaSenha123',
            'password_confirmation' => 'NovaSenha123',
        ]);

    $response
        ->assertSessionHasErrors('current_password')
        ->assertRedirect('/conta/dados');
});
