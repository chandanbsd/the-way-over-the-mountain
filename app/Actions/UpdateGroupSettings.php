<?php

namespace App\Actions;

use App\Models\GroupSetting;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UpdateGroupSettings
{
    /**
     * Rename the group and set its description and default timezone. Admins only.
     *
     * @param  array{name: string, description: ?string, default_timezone: string}  $data
     */
    public function handle(User $actor, array $data): GroupSetting
    {
        $actor->refresh();

        Gate::forUser($actor)->authorize('edit-group');

        $settings = GroupSetting::current();
        $settings->update($data);

        return $settings;
    }
}
