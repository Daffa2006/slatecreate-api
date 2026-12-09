<?php

use App\Models\EmailLoginCode;
use App\Models\User;
use App\Notifications\EmailLoginCodeNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/**
 * Request a login code for the email and return the plain code that was mailed.
 */
function requestLoginCode(string $email): string
{
    test()->postJson(route('auth.email.code'), ['email' => $email])->assertAccepted();

    $sentCode = null;

    Notification::assertSentOnDemand(
        EmailLoginCodeNotification::class,
        function (EmailLoginCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$sentCode): bool {
            $sentCode = $notification->code;

            return $notifiable->routes['mail'] === strtolower($email);
        },
    );

    return $sentCode;
}

beforeEach(function () {
    Notification::fake();
});

describe('requesting a code', function () {
    it('emails a six digit code and stores only its hash', function () {
        $code = requestLoginCode('jane@example.com');

        expect($code)->toMatch('/^\d{6}$/');

        $storedCode = EmailLoginCode::query()->sole();
        expect($storedCode->email)->toBe('jane@example.com')
            ->and($storedCode->code_hash)->not->toBe($code);
    });

    it('names the application in the email subject', function () {
        config(['app.name' => 'Slatecrate']);
        requestLoginCode('jane@example.com');

        Notification::assertSentOnDemand(
            EmailLoginCodeNotification::class,
            fn (EmailLoginCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notification->toMail($notifiable)->subject === 'Your Slatecrate login code',
        );
    });

    it('normalizes the email to lowercase', function () {
        requestLoginCode('Jane@Example.com');

        expect(EmailLoginCode::query()->sole()->email)->toBe('jane@example.com');
    });

    it('replaces the previous code for the same email', function () {
        $firstCode = requestLoginCode('jane@example.com');
        $this->travel(1)->minutes();
        requestLoginCode('jane@example.com');

        expect(EmailLoginCode::query()->count())->toBe(1);

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $firstCode])
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);
    });

    it('returns 422 when the email is invalid', function () {
        $this->postJson(route('auth.email.code'), ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        Notification::assertNothingSent();
    });

    it('returns 429 after too many requests for the same email', function () {
        foreach (range(1, 3) as $attempt) {
            $this->postJson(route('auth.email.code'), ['email' => 'jane@example.com'])->assertAccepted();
        }

        $this->postJson(route('auth.email.code'), ['email' => 'jane@example.com'])->assertTooManyRequests();
    });
});

describe('verifying a code', function () {
    it('registers a verified user and returns a token for a new email', function () {
        $code = requestLoginCode('jane@example.com');

        $response = $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $code]);

        $response->assertOk()
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.name', 'jane')
            ->assertJsonStructure(['data' => ['id', 'name', 'email'], 'token']);

        $user = User::query()->where('email', 'jane@example.com')->sole();
        expect($user->hasVerifiedEmail())->toBeTrue()
            ->and($user->tokens()->count())->toBe(1)
            ->and(EmailLoginCode::query()->count())->toBe(0);
    });

    it('logs in an existing user without creating another account', function () {
        $user = User::factory()->unverified()->create(['email' => 'jane@example.com', 'name' => 'Jane Doe']);
        $code = requestLoginCode('jane@example.com');

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $code])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.name', 'Jane Doe');

        expect(User::query()->count())->toBe(1)
            ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    it('returns a token that authenticates API requests', function () {
        $code = requestLoginCode('jane@example.com');
        $token = $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $code])->json('token');

        $this->withToken($token)->getJson(route('user'))
            ->assertOk()
            ->assertJsonPath('data.email', 'jane@example.com');
    });

    it('returns 422 and counts the attempt when the code is wrong', function () {
        $code = requestLoginCode('jane@example.com');
        $wrongCode = $code === '000000' ? '111111' : '000000';

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $wrongCode])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);

        expect(EmailLoginCode::query()->sole()->attempts)->toBe(1)
            ->and(User::query()->count())->toBe(0);
    });

    it('returns 422 when the code has expired', function () {
        EmailLoginCode::factory()->expired()->create(['email' => 'jane@example.com']);

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => '123456'])
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);
    });

    it('returns 422 when the code has used up its attempts even if it is correct', function () {
        EmailLoginCode::factory()->exhausted()->create(['email' => 'jane@example.com']);

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => '123456'])
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);
    });

    it('returns 422 when no code was requested for the email', function () {
        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => '123456'])
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);
    });

    it('rejects a code that has already been used', function () {
        $code = requestLoginCode('jane@example.com');
        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $code])->assertOk();

        $this->postJson(route('auth.email.verify'), ['email' => 'jane@example.com', 'code' => $code])
            ->assertJsonValidationErrors(['code' => 'The login code is invalid or has expired.']);
    });

    it('returns 422 when the payload is empty', function () {
        $this->postJson(route('auth.email.verify'), [])
            ->assertJsonValidationErrors(['email', 'code']);
    });
});
