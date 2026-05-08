<?php

use App\Enums\RoleSlug;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    seedRolesAndPermissions();
    Notification::fake();
});

it('registers a new employee user', function () {
    $payload = [
        'first_name'            => 'Asha',
        'last_name'             => 'Mwangi',
        'email'                 => 'asha@example.com',
        'national_id'           => '12345678',
        'password'              => 'CorrectHorse-Battery-9!',
        'password_confirmation' => 'CorrectHorse-Battery-9!',
    ];

    $this->postJson('/api/v1/auth/register', $payload)
        ->assertCreated()
        ->assertJsonPath('data.email', 'asha@example.com');

    $user = User::where('email', 'asha@example.com')->firstOrFail();
    expect($user->hasRole(RoleSlug::Employee))->toBeTrue();
});

it('rejects weak passwords', function () {
    $payload = [
        'first_name'            => 'A',
        'last_name'             => 'B',
        'email'                 => 'a@b.example',
        'password'              => 'password',
        'password_confirmation' => 'password',
    ];

    $this->postJson('/api/v1/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});

it('rejects malformed national id', function () {
    $payload = [
        'first_name'            => 'A',
        'last_name'             => 'B',
        'email'                 => 'a@b.example',
        'national_id'           => '123',
        'password'              => 'CorrectHorse-Battery-9!',
        'password_confirmation' => 'CorrectHorse-Battery-9!',
    ];

    $this->postJson('/api/v1/auth/register', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('national_id');
});
