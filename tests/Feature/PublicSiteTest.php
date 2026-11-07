<?php

use App\Enums\Role;
use App\Models\GroupSetting;
use App\Models\User;

function seedPeople(): array
{
    return [
        'admin' => User::factory()->admin()->approved()->create(['first_name' => 'Ada', 'last_name' => 'Admin', 'photo_path' => 'profile-photos/a.jpg']),
        'organizer' => User::factory()->organizer()->approved()->create(['first_name' => 'Olive', 'last_name' => 'Organizer', 'photo_path' => 'profile-photos/o.jpg']),
        'member' => User::factory()->approved()->create(['first_name' => 'Mia', 'last_name' => 'Member', 'photo_path' => 'profile-photos/m.jpg']),
    ];
}

it('shows strangers the group, admins and organizers but no regular member', function () {
    $people = seedPeople();
    GroupSetting::current()->update(['name' => 'Ridge Walkers', 'description' => 'We walk ridges on Sundays.']);
    User::factory()->pending()->create(['first_name' => 'Pat', 'last_name' => 'Pending']);

    $this->get('/about')
        ->assertOk()
        ->assertSee('Ridge Walkers')
        ->assertSee('We walk ridges on Sundays.')
        ->assertSee('Ada Admin')
        ->assertSee('Olive Organizer')
        ->assertSee(route('profile-photos.show', $people['admin']), false)
        ->assertDontSee('Mia Member')
        ->assertDontSee('Pat Pending')
        ->assertDontSee(route('profile-photos.show', $people['member']), false);
});

it('shows approved members the member list', function () {
    seedPeople();
    User::factory()->approved()->create(['first_name' => 'Lena', 'last_name' => 'Lind']);

    $this->actingAs(User::factory()->approved()->create())
        ->get('/about')
        ->assertOk()
        ->assertSee('Mia Member')
        ->assertSee('Lena Lind');
});

it('keeps the member list from pending, rejected and blocked viewers', function (string $state) {
    seedPeople();

    $this->actingAs(User::factory()->{$state}()->create())
        ->get('/about')
        ->assertOk()
        ->assertDontSee('Mia Member');
})->with(['pending', 'rejected', 'blocked']);

it('shows blocked members as Deleted User and never their real name', function () {
    User::factory()->blocked()->create(['first_name' => 'Bea', 'last_name' => 'Blocked', 'photo_path' => 'profile-photos/b.jpg']);
    $deleted = User::factory()->create(['first_name' => 'Dan', 'last_name' => 'Deleted', 'status' => 'deleted']);

    $this->actingAs(User::factory()->approved()->create())
        ->get('/about')
        ->assertSee('Deleted User')
        ->assertDontSee('Bea')
        ->assertDontSee('Dan Deleted')
        ->assertDontSee(route('profile-photos.show', $deleted), false);
});

it('keeps counted people stable: blocked and deleted still take a place in the list', function () {
    User::factory()->approved()->count(2)->create();
    User::factory()->blocked()->create();

    $html = $this->actingAs(User::factory()->approved()->create())->get('/about')->getContent();

    expect(substr_count($html, 'data-member-entry'))->toBe(4);
});

it('shows the right banner for each status', function (string $state, string $words) {
    $user = match ($state) {
        'unverified' => User::factory()->pending()->unverified()->create(),
        default => User::factory()->{$state}()->create(),
    };

    $this->actingAs($user)->get('/about')->assertSee($words)->assertSee('role="status"', false);
})->with([
    ['unverified', 'Check your email to confirm your address'],
    ['pending', 'Your membership is pending approval'],
    ['rejected', "Your registration wasn't accepted"],
    ['blocked', 'Your account is blocked'],
]);

it('shows no banner to guests, approved members, organizers and admins', function (string $kind) {
    $user = match ($kind) {
        'guest' => null,
        'member' => User::factory()->approved()->create(),
        'organizer' => User::factory()->organizer()->approved()->create(),
        'admin' => User::factory()->admin()->approved()->create(),
    };

    $response = $user ? $this->actingAs($user)->get('/about') : $this->get('/about');

    $response->assertOk()->assertDontSee('pending approval')->assertDontSee("wasn't accepted")->assertDontSee('is blocked');
})->with(['guest', 'member', 'organizer', 'admin']);

it('shows empty states for hikes', function () {
    $this->get('/')->assertOk()->assertSee('No hikes are planned yet');
    $this->actingAs(User::factory()->approved()->create())->get('/my-hikes')->assertOk()->assertSee("You haven't signed up for any hikes yet", false);
});

it('asks guests to log in to see their hikes', function () {
    $this->get('/my-hikes')->assertOk()->assertSee('Log in to see your hikes');
});

it('shows the header with the group name and tabs', function () {
    GroupSetting::current()->update(['name' => 'Ridge Walkers']);

    $this->get('/')
        ->assertSee('Ridge Walkers')
        ->assertSee('Upcoming hikes')
        ->assertSee('My hikes')
        ->assertSee('About')
        ->assertSee('aria-current="page"', false);
});

it('offers guests log in and register', function () {
    $this->get('/')->assertSee('Log in')->assertSee('Register')->assertDontSee('Log out');
});

it('offers signed-in people log out, and Manage only to staff', function () {
    $this->actingAs(User::factory()->approved()->create())->get('/')->assertSee('Log out')->assertDontSee('>Manage<', false);
    $this->actingAs(User::factory()->organizer()->approved()->create())->get('/')->assertSee('>Manage<', false);
    $this->actingAs(User::factory()->organizer()->pending()->create())->get('/')->assertDontSee('>Manage<', false);
});

it('hides the profile link from rejected people who cannot use it', function () {
    $this->actingAs(User::factory()->rejected()->create())->get('/')->assertDontSee('Your profile');
    $this->actingAs(User::factory()->pending()->create())->get('/')->assertSee('Your profile');
});

it('keeps the forced password change in force on the public pages', function (string $path) {
    $admin = User::factory()->admin()->approved()->create(['must_change_password' => true]);

    $this->actingAs($admin)->get($path)->assertRedirect(route('account.password'));
})->with(['/about', '/my-hikes']);

it('names routes for the tabs', function () {
    expect(route('home', absolute: false))->toBe('/')
        ->and(route('about', absolute: false))->toBe('/about')
        ->and(route('my-hikes', absolute: false))->toBe('/my-hikes');
});

it('classifies roles for the staff list', function () {
    seedPeople();

    expect(User::query()->publicStaff()->pluck('role')->all())->each->toBeIn([Role::Admin, Role::Organizer]);
});
