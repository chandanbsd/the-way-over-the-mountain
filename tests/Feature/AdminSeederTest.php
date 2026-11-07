<?php

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\GroupSetting;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('creates one approved, verified admin who must change the password', function () {
    $this->seed(AdminSeeder::class);

    $admin = User::query()->sole();

    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->status)->toBe(MemberStatus::Approved)
        ->and($admin->first_name)->toBe('Admin')
        ->and($admin->last_name)->toBe('Admin')
        ->and($admin->age)->toBe(22)
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and($admin->must_change_password)->toBeTrue();
});

it('is idempotent', function () {
    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe(1);
});

it('reads email and password from config', function () {
    config(['hiking.admin.email' => 'boss@trail.test', 'hiking.admin.password' => 'a-long-secret-1']);

    $this->seed(AdminSeeder::class);

    $admin = User::query()->sole();

    expect($admin->email)->toBe('boss@trail.test')
        ->and(Hash::check('a-long-secret-1', $admin->password))->toBeTrue();
});

it('does not create a second admin when one exists', function () {
    User::factory()->admin()->approved()->create(['email' => 'first@trail.test']);

    $this->seed(AdminSeeder::class);

    expect(User::count())->toBe(1)
        ->and(User::query()->sole()->email)->toBe('first@trail.test');
});

it('has documented defaults', function () {
    expect(config('hiking.admin.email'))->toBe('admin@example.com')
        ->and(config('hiking.admin.password'))->toBe('change-me-now');
});

it('database seeder runs the admin seeder and creates the group settings', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(1)->and(GroupSetting::count())->toBe(1);
});

it('lowercases and trims the admin email so the admin can log in', function () {
    config(['hiking.admin.email' => '  Owner@Example.ORG ', 'hiking.admin.password' => 'a-long-secret-1']);

    $this->seed(AdminSeeder::class);

    expect(User::query()->sole()->email)->toBe('owner@example.org');

    $this->post('/login', ['email' => 'Owner@Example.org', 'password' => 'a-long-secret-1'])->assertRedirect('/');
    $this->assertAuthenticated();
});
