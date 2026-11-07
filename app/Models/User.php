<?php

namespace App\Models;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['first_name', 'last_name', 'age', 'email', 'password', 'photo_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => MemberStatus::class,
            'must_change_password' => 'boolean',
        ];
    }

    /** Pending people who have confirmed their email: the approval queue. */
    #[Scope]
    protected function awaitingReview(Builder $query): void
    {
        $query->where('status', MemberStatus::Pending)->whereNotNull('email_verified_at');
    }

    /** Send the confirmation email through the queue. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedVerifyEmail);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isOrganizer(): bool
    {
        return $this->role === Role::Organizer;
    }

    /** An admin or an organizer. */
    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isOrganizer();
    }

    public function isApproved(): bool
    {
        return $this->status === MemberStatus::Approved;
    }

    /** Blocked and deleted people are never shown by name or photo. */
    public function isHidden(): bool
    {
        return in_array($this->status, [MemberStatus::Blocked, MemberStatus::Deleted], true);
    }

    public function displayName(): string
    {
        return $this->isHidden() ? 'Deleted User' : "{$this->first_name} {$this->last_name}";
    }
}
