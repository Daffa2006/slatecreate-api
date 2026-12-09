<?php

use App\Models\User;

it('revokes only the token used for the request', function () {
    $user = User::factory()->create();
    $currentToken = $user->createToken('api')->plainTextToken;
    $user->createToken('other-device');

    $this->withToken($currentToken)->postJson(route('auth.logout'))->assertNoContent();

    expect($user->tokens()->pluck('name')->all())->toBe(['other-device']);
});

it('returns 401 when no token is provided', function () {
    $this->postJson(route('auth.logout'))->assertUnauthorized();
});

it('returns 401 for the current user endpoint when no token is provided', function () {
    $this->getJson(route('user'))->assertUnauthorized();
});
