<?php

namespace App\Actions;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeMemberRole
{
    /**
     * Promote or demote an approved member.
     *
     * Both people are reloaded inside the transaction, and SQLite transactions take the write
     * lock immediately (config/database.php), so decisions are made one at a time on fresh
     * data. A stale copy of an admin who has just been demoted therefore cannot act, which is
     * what stops two admins demoting each other and leaving the group with none.
     */
    public function handle(User $actor, User $member, Role $role): void
    {
        DB::transaction(function () use ($actor, $member, $role) {
            $actor->refresh();
            $member->refresh();

            Gate::forUser($actor)->authorize('changeRole', [$member, $role]);

            $member->forceFill(['role' => $role])->save();
        });
    }
}
