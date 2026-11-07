<?php

namespace App\Actions;

use App\Enums\MemberStatus;
use App\Models\BannedEmail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RejectMember
{
    /**
     * Reject a pending registration and permanently ban the email. Nothing is sent to the
     * person; they find out from the banner when they next log in.
     */
    public function handle(User $actor, User $member): void
    {
        DB::transaction(function () use ($actor, $member) {
            $actor->refresh();
            $member->refresh();

            Gate::forUser($actor)->authorize('reject', $member);

            $member->forceFill(['status' => MemberStatus::Rejected])->save();

            BannedEmail::ban($member->email, 'rejected');
        });
    }
}
