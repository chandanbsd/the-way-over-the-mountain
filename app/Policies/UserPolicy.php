<?php

namespace App\Policies;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\User;

/**
 * Who may do what with people. The single home for membership rules (ADR 0005).
 */
class UserPolicy
{
    /** The member list: approved members only. */
    public function viewAny(User $viewer): bool
    {
        return $viewer->isApproved();
    }

    /** Approved staff may approve a verified pending member, but never themselves. */
    public function approve(User $actor, User $member): bool
    {
        return $this->canReviewRegistration($actor, $member);
    }

    public function reject(User $actor, User $member): bool
    {
        return $this->canReviewRegistration($actor, $member);
    }

    /** Only an approved admin changes roles, only of approved members, never their own. */
    public function changeRole(User $actor, User $member, Role $role): bool
    {
        return $actor->isAdmin()
            && $actor->isApproved()
            && $member->isApproved()
            && ! $actor->is($member);
    }

    /**
     * Who may see a profile photo. The viewer may be a guest.
     * Owners always see their own; blocked and deleted photos are hidden from everyone else;
     * admin and organizer photos are public; everyone else's go to approved members only.
     */
    public function viewPhoto(?User $viewer, User $owner): bool
    {
        if ($viewer?->is($owner)) {
            return true;
        }

        if (in_array($owner->status, [MemberStatus::Blocked, MemberStatus::Deleted], true)) {
            return false;
        }

        if ($owner->isStaff() && $owner->isApproved()) {
            return true;
        }

        return (bool) $viewer?->isApproved();
    }

    /** People edit only themselves, while pending or approved. */
    public function updateProfile(User $actor, User $target): bool
    {
        return $actor->is($target)
            && in_array($actor->status, [MemberStatus::Pending, MemberStatus::Approved], true);
    }

    private function canReviewRegistration(User $actor, User $member): bool
    {
        return $actor->isStaff()
            && $actor->isApproved()
            && ! $actor->is($member)
            && $member->status === MemberStatus::Pending
            && $member->email_verified_at !== null;
    }
}
