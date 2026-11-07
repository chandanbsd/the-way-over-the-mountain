<?php

namespace Database\Seeders;

use App\Models\GroupSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        GroupSetting::current();
    }
}
