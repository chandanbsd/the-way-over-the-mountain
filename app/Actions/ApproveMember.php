<?php

namespace App\Actions;

use App\Enums\MemberStatus;
use App\Mail\MembershipApproved;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class ApproveMember
{
    /**
     * Approve a pending registration and queue the welcome email.
     *
     * Both people are reloaded inside the transaction: another organizer may have just decided
     * (so a second approval, and a second email, is refused) or the actor may just have been demoted.
     */
    public function handle(User $actor, User $member): void
    {
        DB::transaction(function () use ($actor, $member) {
            $actor->refresh();
            $member->refresh();

            Gate::forUser($actor)->authorize('approve', $member);

            $member->forceFill(['status' => MemberStatus::Approved])->save();
        });

        Mail::to($member)->queue(new MembershipApproved($member));
    }
}
