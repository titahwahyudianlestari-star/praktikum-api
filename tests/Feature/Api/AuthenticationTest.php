<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $keyPath = storage_path('framework/testing/passport');

    if (! is_dir($keyPath)) {
        mkdir($keyPath, 0777, true);
    }

    Passport::loadKeysFrom($keyPath);

    if (! file_exists($keyPath.'/oauth-private.key') || ! file_exists($keyPath.'/oauth-public.key')) {
        $this->artisan('passport:keys', ['--length' => 2048])->assertExitCode(0);
    }

    app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client');
});

it('registers a user with the default user role', function (): void {
    $response = $this->postJson('/api/register', [
        'name' => 'Titah',
        'email' => 'titah@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'role' => 'admin',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.name', 'Titah')
        ->assertJsonPath('data.role', 'user');

    $this->assertDatabaseHas('users', [
        'email' => 'titah@example.com',
        'role' => 'user',
    ]);
});

it('rejects invalid registration data', function (): void {
    $this->postJson('/api/register', [
        'name' => '',
        'email' => 'not-an-email',
        'password' => 'short',
        'password_confirmation' => 'different',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('logs in and returns a bearer access token', function (): void {
    User::factory()->create([
        'email' => 'titah@example.com',
        'password' => 'password123',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'titah@example.com',
        'password' => 'password123',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('data.email', 'titah@example.com')
        ->assertJsonPath('data.role', 'user');

    expect($response->json('access_token'))->not->toBeEmpty();

    $user = User::query()->where('email', 'titah@example.com')->firstOrFail();
    $token = $user->tokens()->latest()->firstOrFail();

    expect($token->scopes)->toContain('blogs:read', 'blogs:create', 'blogs:update:own', 'blogs:delete:own');
});

it('rejects incorrect login credentials', function (): void {
    User::factory()->create([
        'email' => 'titah@example.com',
        'password' => 'password123',
    ]);

    $this->postJson('/api/login', [
        'email' => 'titah@example.com',
        'password' => 'wrong-password',
    ])->assertUnauthorized();
});

it('returns the authenticated user profile and revokes the token on logout', function (): void {
    User::factory()->create([
        'email' => 'titah@example.com',
        'password' => 'password123',
    ]);

    $login = $this->postJson('/api/login', [
        'email' => 'titah@example.com',
        'password' => 'password123',
    ])->assertOk();

    $accessToken = $login->json('access_token');

    $this->withToken($accessToken)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'titah@example.com');

    $this->withToken($accessToken)
        ->postJson('/api/logout')
        ->assertOk();

    $tokenRecord = User::query()
        ->where('email', 'titah@example.com')
        ->firstOrFail()
        ->tokens()
        ->latest()
        ->firstOrFail();

    expect($tokenRecord->fresh()->revoked)->toBeTrue();

    // A new HTTP request uses a fresh Passport guard; clear the guard cached by the test client.
    Auth::forgetGuards();

    $this->withToken($accessToken)
        ->getJson('/api/me')
        ->assertUnauthorized();
});

it('issues full blog management scopes only to an admin account', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.com',
        'password' => 'password123',
    ]);
    $admin->forceFill(['role' => 'admin'])->save();

    $this->postJson('/api/login', [
        'email' => 'admin@example.com',
        'password' => 'password123',
    ])->assertOk();

    $token = $admin->tokens()->latest()->firstOrFail();

    expect($token->scopes)->toEqual([
        'blogs:read',
        'blogs:create',
        'blogs:update',
        'blogs:delete',
    ]);
});
