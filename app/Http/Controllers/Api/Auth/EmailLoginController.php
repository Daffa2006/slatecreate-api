<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RequestEmailLoginCodeRequest;
use App\Http\Requests\Auth\VerifyEmailLoginCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\EmailLoginCode;
use App\Models\User;
use App\Notifications\EmailLoginCodeNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class EmailLoginController extends Controller
{
    /**
     * Send a one-time login code to the given email address.
     */
    public function store(RequestEmailLoginCodeRequest $request): JsonResponse
    {
        $email = $request->validated('email');

        [, $plainCode] = EmailLoginCode::issueFor($email);

        Notification::route('mail', $email)->notify(new EmailLoginCodeNotification($plainCode));

        return response()->json([
            'message' => 'A login code has been sent to your email.',
            'expires_in_minutes' => EmailLoginCode::LIFETIME_MINUTES,
        ], 202);
    }

    /**
     * Exchange a valid login code for an API token.
     */
    public function verify(VerifyEmailLoginCodeRequest $request): JsonResponse
    {
        $email = $request->validated('email');

        $loginCode = EmailLoginCode::query()->where('email', $email)->latest('id')->first();

        if (! $loginCode?->isUsable() || ! $loginCode->matches($request->validated('code'))) {
            throw ValidationException::withMessages([
                'code' => 'The login code is invalid or has expired.',
            ]);
        }

        $user = DB::transaction(function () use ($loginCode, $email): User {
            $loginCode->delete();

            return User::findOrRegisterVerified($email);
        });

        return UserResource::make($user)
            ->additional(['token' => $user->issueApiToken()])
            ->response()
            ->setStatusCode(200);
    }
}
