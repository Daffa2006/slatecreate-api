<?php

use App\Enums\SocialProvider;
use App\Models\SocialAccount;
use App\Models\User;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as ProviderUser;

dataset('providers', ['google', 'github']);

it('returns the provider authorization url', function (string $provider) {
    Socialite::fake($provider);

    $this->getJson(route('auth.social.redirect', $provider))
        ->assertOk()
        ->assertJsonPath('url', "https://socialite.fake/{$provider}/authorize");
})->with('providers');

it('returns 404 for an unsupported provider', function () {
    $this->getJson('/api/auth/facebook/redirect')->assertNotFound();
});

it('registers a verified user, links the account and returns a token', function (string $provider) {
    Socialite::fake($provider, ProviderUser::fake([
        'id' => 'provider-123',
        'name' => 'Jane Doe',
        'email' => 'Jane@Example.com',
        'avatar' => 'https://example.com/avatar.png',
    ]));

    $response = $this->getJson(route('auth.social.callback', $provider));

    $response->assertOk()
        ->assertJsonPath('data.email', 'jane@example.com')
        ->assertJsonPath('data.name', 'Jane Doe')
        ->assertJsonStructure(['data' => ['id', 'name', 'email'], 'token']);

    $user = User::query()->where('email', 'jane@example.com')->sole();
    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->tokens()->count())->toBe(1);

    $this->assertDatabaseHas('social_accounts', [
        'user_id' => $user->id,
        'provider' => $provider,
        'provider_user_id' => 'provider-123',
        'avatar_url' => 'https://example.com/avatar.png',
    ]);
})->with('providers');

it('links the provider to an existing user with the same email', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);
    Socialite::fake('github', ProviderUser::fake(['id' => 'gh-1', 'name' => 'Jane', 'email' => 'jane@example.com']));

    $this->getJson(route('auth.social.callback', 'github'))
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    expect(User::query()->count())->toBe(1)
        ->and($user->socialAccounts()->sole()->provider)->toBe(SocialProvider::Github);
});

it('logs in the linked user even after their provider email changes', function () {
    $socialAccount = SocialAccount::factory()->create([
        'provider' => SocialProvider::Google,
        'provider_user_id' => 'google-1',
    ]);
    Socialite::fake('google', ProviderUser::fake(['id' => 'google-1', 'email' => 'new-address@example.com']));

    $this->getJson(route('auth.social.callback', 'google'))
        ->assertOk()
        ->assertJsonPath('data.id', $socialAccount->user_id);

    expect(User::query()->count())->toBe(1)
        ->and(SocialAccount::query()->count())->toBe(1);
});

it('returns 422 when the provider does not share an email', function () {
    Socialite::fake('github', ProviderUser::fake(['id' => 'gh-1', 'email' => null]));

    $this->getJson(route('auth.social.callback', 'github'))
        ->assertJsonValidationErrors(['email' => 'Your github account does not share an email address.']);

    expect(User::query()->count())->toBe(0);
});

it('returns 401 when the user denies authorization', function () {
    Socialite::fake('google');

    $this->getJson(route('auth.social.callback', ['provider' => 'google', 'error' => 'access_denied']))
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Authorization was denied.');
});

it('returns 401 when the provider rejects the callback', function () {
    Socialite::fake('google', fn () => throw new InvalidStateException);

    $this->getJson(route('auth.social.callback', 'google'))
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unable to authenticate with google.');
});
