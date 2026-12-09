<?php

namespace App\Http\Controllers\Api\Auth;

use App\Enums\SocialProvider;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\SocialAccount;
use App\Models\User;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as ProviderUser;
use Laravel\Socialite\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class SocialLoginController extends Controller
{
    /**
     * Get the provider's authorization URL for the client to open.
     */
    public function redirect(SocialProvider $provider): JsonResponse
    {
        $authorizationUrl = Socialite::driver($provider->value)
            ->stateless()
            ->redirect()
            ->getTargetUrl();

        return response()->json(['url' => $authorizationUrl]);
    }

    /**
     * Handle the provider callback and issue an API token.
     */
    public function callback(Request $request, SocialProvider $provider): JsonResponse
    {
        if ($request->filled('error')) {
            return response()->json(['message' => 'Authorization was denied.'], 401);
        }

        try {
            $providerUser = Socialite::driver($provider->value)->stateless()->user();
        } catch (InvalidStateException|ClientException) {
            return response()->json(['message' => 'Unable to authenticate with '.$provider->label().'.'], 401);
        }

        if (blank($providerUser->getEmail())) {
            throw ValidationException::withMessages([
                'email' => 'Your '.$provider->label().' account does not share an email address.',
            ]);
        }

        $user = DB::transaction(fn (): User => $this->resolveUser($provider, $providerUser));

        return UserResource::make($user)
            ->additional(['token' => $user->issueApiToken()])
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Find the user linked to the provider account, or link it by email.
     */
    private function resolveUser(SocialProvider $provider, ProviderUser $providerUser): User
    {
        $socialAccount = SocialAccount::query()
            ->with('user')
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $providerUser->getId())
            ->first();

        if ($socialAccount !== null) {
            $socialAccount->update(['avatar_url' => $providerUser->getAvatar()]);

            return $socialAccount->user;
        }

        $user = User::findOrRegisterVerified(
            strtolower($providerUser->getEmail()),
            $providerUser->getName() ?: $providerUser->getNickname(),
        );

        $user->socialAccounts()->create([
            'provider' => $provider,
            'provider_user_id' => (string) $providerUser->getId(),
            'avatar_url' => $providerUser->getAvatar(),
        ]);

        return $user;
    }
}
