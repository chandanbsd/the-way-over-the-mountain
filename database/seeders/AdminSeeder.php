<?php

namespace Database\Seeders;

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Create the first admin, unless an admin already exists.
     */
    public function run(): void
    {
        if (User::query()->where('role', Role::Admin)->exists()) {
            return;
        }

        // forceFill: role and status are deliberately not mass-assignable.
        (new User)->forceFill([
            'first_name' => 'Admin',
            'last_name' => 'Admin',
            'age' => 22,
            'email' => Str::lower(trim(config('hiking.admin.email'))),
            'password' => config('hiking.admin.password'),
            'role' => Role::Admin,
            'status' => MemberStatus::Approved,
            'email_verified_at' => now(),
            'must_change_password' => true,
        ])->save();
    }
}
