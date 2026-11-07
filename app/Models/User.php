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

    /** Approved admins and organizers: the people shown publicly on the About page. */
    #[Scope]
    protected function publicStaff(Builder $query): void
    {
        $query->where('status', MemberStatus::Approved)
            ->whereIn('role', [Role::Admin, Role::Organizer])
            ->orderBy('role')->orderBy('first_name')->orderBy('last_name');
    }

    /**
     * The member list, for approved viewers: approved regular members by name, then blocked and
     * deleted people (shown only as "Deleted User", so the count never changes).
     */
    #[Scope]
    protected function memberList(Builder $query): void
    {
        $query
            ->where(fn (Builder $q) => $q->where('status', MemberStatus::Approved)->where('role', Role::Member))
            ->orWhereIn('status', [MemberStatus::Blocked, MemberStatus::Deleted])
            ->orderByRaw("case when status in ('blocked', 'deleted') then 1 else 0 end")
            ->orderBy('first_name')->orderBy('last_name')->orderBy('id');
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

    /** Which status notice this person sees above the tabs, if any. */
    public function bannerTone(): ?string
    {
        return match (true) {
            $this->isHidden() => 'blocked',
            $this->status === MemberStatus::Rejected => 'rejected',
            $this->status === MemberStatus::Pending && ! $this->hasVerifiedEmail() => 'unverified',
            $this->status === MemberStatus::Pending => 'pending',
            default => null,
        };
    }

    public function displayName(): string
    {
        return $this->isHidden() ? 'Deleted User' : "{$this->first_name} {$this->last_name}";
    }
}
