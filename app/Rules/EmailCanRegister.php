<?php

namespace App\Rules;

use App\Models\BannedEmail;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Fails for an email that is banned or already registered, with one message for both,
 * so the error never reveals which it was.
 */
class EmailCanRegister implements ValidationRule
{
    public const MESSAGE = "This email can't be used to register.";

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));

        $registered = User::query()->whereRaw('lower(email) = ?', [$email])->exists();

        if ($registered || BannedEmail::isBanned($email)) {
            $fail(self::MESSAGE);
        }
    }
}
