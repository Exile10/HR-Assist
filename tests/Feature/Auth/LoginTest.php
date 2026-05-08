<?php

use App\Models\User;

beforeEach(fn () => seedRolesAndPermissions());

it('logs in with correct credentials and returns a bearer token', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/v1/auth/login', [
        'email'    => 'jane@example.com',
        'password' => 'Password!1234',
    ])->assertOk()
      ->assertJsonStructure(['data', 'access_token', 'token_type']);
});

it('rejects bad credentials', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/v1/auth/login', [
        'email'    => 'jane@example.com',
        'password' => 'WrongPass!1234',
    ])->assertUnprocessable()
      ->assertJsonValidationErrors('email');
});

it('locks account after repeated failures', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email'    => 'jane@example.com',
            'password' => "wrong-{$i}-pass!",
        ]);
    }

    $user->refresh();
    expect($user->status->value)->toBe('locked');
});
