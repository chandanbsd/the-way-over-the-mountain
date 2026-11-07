<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email_hash', 'reason', 'banned_at'])]
class BannedEmail extends Model
{
    protected function casts(): array
    {
        return ['banned_at' => 'datetime'];
    }

    /**
     * A keyed hash of the normalised email. Keyed with APP_KEY so the list cannot be
     * guessed from a leaked database; APP_KEY must therefore never be rotated.
     */
    public static function hash(string $email): string
    {
        return hash_hmac('sha256', strtolower(trim($email)), config('app.key'));
    }

    public static function isBanned(string $email): bool
    {
        return static::query()->where('email_hash', static::hash($email))->exists();
    }

    public static function ban(string $email, string $reason): self
    {
        return static::query()->firstOrCreate(
            ['email_hash' => static::hash($email)],
            ['reason' => $reason, 'banned_at' => now()],
        );
    }
}
