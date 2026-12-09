<?php

namespace App\Models;

use Database\Factories\EmailLoginCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

#[Fillable(['email', 'code_hash', 'expires_at'])]
#[Hidden(['code_hash'])]
class EmailLoginCode extends Model
{
    /** @use HasFactory<EmailLoginCodeFactory> */
    use HasFactory;

    /**
     * How long an issued login code stays valid.
     */
    public const int LIFETIME_MINUTES = 10;

    /**
     * How many wrong guesses are allowed before the code is invalidated.
     */
    public const int MAX_ATTEMPTS = 5;

    /**
     * Issue a fresh code for the email, replacing any previous one.
     *
     * @return array{0: self, 1: string} The stored record and the plain code.
     */
    public static function issueFor(string $email): array
    {
        static::query()->where('email', $email)->delete();

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $loginCode = static::query()->create([
            'email' => $email,
            'code_hash' => Hash::make($plainCode),
            'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES),
        ]);

        return [$loginCode, $plainCode];
    }

    /**
     * Determine whether the code can still be used.
     */
    public function isUsable(): bool
    {
        return $this->expires_at->isFuture() && $this->attempts < self::MAX_ATTEMPTS;
    }

    /**
     * Check the given code, counting a failed attempt when it does not match.
     */
    public function matches(string $plainCode): bool
    {
        if (Hash::check($plainCode, $this->code_hash)) {
            return true;
        }

        $this->increment('attempts');

        return false;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }
}
