<?php

namespace App\Enums;

enum SocialProvider: string
{
    case Google = 'google';
    case Github = 'github';

    /**
     * Get the provider's display name for user-facing messages.
     */
    public function label(): string
    {
        return match ($this) {
            self::Google => 'Google',
            self::Github => 'GitHub',
        };
    }
}
