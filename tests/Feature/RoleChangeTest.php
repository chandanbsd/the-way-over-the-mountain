<?php

use App\Actions\ChangeMemberRole;
use App\Enums\Role;
use App\Livewire\Manage\Members;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

it('promotes and demotes between member, organizer and admin', function () {
    $admin = User::factory()->admin()->approved()->create();
    $member = User::factory()->approved()->create();

    foreach ([Role::Organizer, Role::Admin, Role::Organizer, Role::Member] as $role) {
        app(ChangeMemberRole::class)->handle($admin, $member, $role);

        expect($member->refresh()->role)->toBe($role);
    }
});

it('refuses changing your own role', function () {
    $admin = User::factory()->admin()->approved()->create();
    User::factory()->admin()->approved()->create();

    expect(fn () => app(ChangeMemberRole::class)->handle($admin, $admin, Role::Member))->toThrow(AuthorizationException::class);

    expect($admin->refresh()->role)->toBe(Role::Admin);
});

it('refuses promoting pending, rejected or blocked people', function (string $state) {
    $admin = User::factory()->admin()->approved()->create();
    $person = User::factory()->{$state}()->create();

    expect(fn () => app(ChangeMemberRole::class)->handle($admin, $person, Role::Organizer))->toThrow(AuthorizationException::class);

    expect($person->refresh()->role)->toBe(Role::Member);
})->with(['pending', 'rejected', 'blocked']);

it('refuses organizers and members as actors', function (string $kind) {
    $actor = $kind === 'organizer'
        ? User::factory()->organizer()->approved()->create()
        : User::factory()->approved()->create();
    $member = User::factory()->approved()->create();

    expect(fn () => app(ChangeMemberRole::class)->handle($actor, $member, Role::Admin))->toThrow(AuthorizationException::class);

    expect($member->refresh()->role)->toBe(Role::Member);
})->with(['organizer', 'member']);

it('stops a stale admin who was just demoted', function () {
    $adminA = User::factory()->admin()->approved()->create();
    $adminB = User::factory()->admin()->approved()->create();
    $staleB = User::find($adminB->id);

    // A demotes B. B's page still holds the old "admin" copy of B.
    app(ChangeMemberRole::class)->handle($adminA, $adminB, Role::Member);

    expect(fn () => app(ChangeMemberRole::class)->handle($staleB, $adminA, Role::Member))->toThrow(AuthorizationException::class);

    expect($adminA->refresh()->role)->toBe(Role::Admin)
        ->and(User::where('role', Role::Admin)->count())->toBeGreaterThanOrEqual(1);
});

it('can never leave the group without an admin', function () {
    $adminA = User::factory()->admin()->approved()->create();
    $adminB = User::factory()->admin()->approved()->create();
    $copyOfA = User::find($adminA->id);
    $copyOfB = User::find($adminB->id);

    $outcomes = [];
    foreach ([[$copyOfA, $copyOfB], [$copyOfB, $copyOfA]] as [$actor, $target]) {
        try {
            app(ChangeMemberRole::class)->handle($actor, $target, Role::Member);
            $outcomes[] = 'changed';
        } catch (AuthorizationException) {
            $outcomes[] = 'refused';
        }
    }

    expect($outcomes)->toBe(['changed', 'refused'])
        ->and(User::where('role', Role::Admin)->count())->toBe(1);
});

it('uses immediate transactions on SQLite so read-then-write rules are serialised', function () {
    expect(config('database.connections.sqlite.transaction_mode'))->toBe('IMMEDIATE');
});

it('stops organizers, members and pending admins using the members page', function (string $kind) {
    $user = match ($kind) {
        'organizer' => User::factory()->organizer()->approved()->create(),
        'member' => User::factory()->approved()->create(),
        'pending admin' => User::factory()->admin()->pending()->create(),
    };

    $this->actingAs($user)->get('/manage/members')->assertForbidden();
})->with(['organizer', 'member', 'pending admin']);

it('sends guests to log in', function () {
    $this->get('/manage/members')->assertRedirect(route('login'));
});

it('lists approved members with their roles for admins', function () {
    User::factory()->approved()->create(['first_name' => 'Olive', 'last_name' => 'Organizer', 'role' => Role::Organizer]);
    User::factory()->approved()->create(['first_name' => 'Mia', 'last_name' => 'Member']);
    User::factory()->pending()->create(['first_name' => 'Pat', 'last_name' => 'Pending']);

    $this->actingAs(User::factory()->admin()->approved()->create())
        ->get('/manage/members')
        ->assertOk()
        ->assertSee('Olive Organizer')
        ->assertSee('Mia Member')
        ->assertDontSee('Pat Pending');
});

it('changes a role from the page', function () {
    $member = User::factory()->approved()->create();

    Livewire::actingAs(User::factory()->admin()->approved()->create())->test(Members::class)
        ->call('changeRole', $member->id, 'organizer');

    expect($member->refresh()->role)->toBe(Role::Organizer);
});

it('ignores an unknown role from the page', function () {
    $member = User::factory()->approved()->create();

    Livewire::actingAs(User::factory()->admin()->approved()->create())->test(Members::class)
        ->call('changeRole', $member->id, 'wizard')
        ->assertStatus(422);

    expect($member->refresh()->role)->toBe(Role::Member);
});

it('stops an organizer who calls the page action directly', function () {
    $member = User::factory()->approved()->create();

    Livewire::actingAs(User::factory()->organizer()->approved()->create())->test(Members::class)
        ->call('changeRole', $member->id, 'admin')
        ->assertForbidden();

    expect($member->refresh()->role)->toBe(Role::Member);
});
