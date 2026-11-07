<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function person(string $kind): ?User
{
    return match ($kind) {
        'stranger' => null,
        'unverified' => User::factory()->unverified()->create(),
        'pending' => User::factory()->pending()->create(),
        'rejected' => User::factory()->rejected()->create(),
        'blocked' => User::factory()->blocked()->create(),
        'member' => User::factory()->approved()->create(),
        'organizer' => User::factory()->organizer()->approved()->create(),
        'admin' => User::factory()->admin()->approved()->create(),
    };
}

function can(?User $actor, string $ability, mixed ...$arguments): bool
{
    return Gate::forUser($actor)->allows($ability, $arguments);
}

it('lets only approved people see the member list', function (string $kind, bool $allowed) {
    expect(can(person($kind), 'viewAny', User::class))->toBe($allowed);
})->with([
    ['stranger', false], ['unverified', false], ['pending', false], ['rejected', false],
    ['blocked', false], ['member', true], ['organizer', true], ['admin', true],
]);

it('lets organizers approve verified pending members only', function (string $kind, bool $allowed) {
    $applicant = User::factory()->pending()->create();

    expect(can(person($kind), 'approve', $applicant))->toBe($allowed)
        ->and(can(person($kind), 'reject', $applicant))->toBe($allowed);
})->with([
    ['stranger', false], ['pending', false], ['member', false], ['blocked', false],
    ['organizer', true], ['admin', true],
]);

it('refuses to approve or reject people who are not verified pending', function (string $targetKind) {
    $organizer = person('organizer');

    expect(can($organizer, 'approve', person($targetKind)))->toBeFalse()
        ->and(can($organizer, 'reject', person($targetKind)))->toBeFalse();
})->with(['unverified', 'member', 'rejected', 'blocked', 'admin']);

it('stops staff approving themselves', function () {
    $organizer = User::factory()->organizer()->pending()->create();

    expect(can($organizer, 'approve', $organizer))->toBeFalse();
});

it('stops a pending organizer acting as staff', function () {
    $pendingOrganizer = User::factory()->organizer()->pending()->create();

    expect(can($pendingOrganizer, 'approve', User::factory()->pending()->create()))->toBeFalse()
        ->and(Gate::forUser($pendingOrganizer)->allows('access-manage'))->toBeFalse();
});

it('stops organizers changing roles', function () {
    $member = person('member');

    expect(can(person('organizer'), 'changeRole', $member, Role::Organizer))->toBeFalse()
        ->and(can(person('member'), 'changeRole', $member, Role::Organizer))->toBeFalse()
        ->and(can(person('admin'), 'changeRole', $member, Role::Organizer))->toBeTrue();
});

it('only changes the role of approved members, never your own', function () {
    $admin = person('admin');

    expect(can($admin, 'changeRole', person('pending'), Role::Organizer))->toBeFalse()
        ->and(can($admin, 'changeRole', person('rejected'), Role::Organizer))->toBeFalse()
        ->and(can($admin, 'changeRole', $admin, Role::Member))->toBeFalse();
});

it('keeps regular member photos from strangers', function (string $viewerKind, bool $allowed) {
    $owner = person('member');

    expect(can(person($viewerKind), 'viewPhoto', $owner))->toBe($allowed);
})->with([
    ['stranger', false], ['pending', false], ['rejected', false], ['member', true], ['organizer', true],
]);

it('shows organizer and admin photos to strangers', function (string $ownerKind) {
    expect(can(null, 'viewPhoto', person($ownerKind)))->toBeTrue();
})->with(['organizer', 'admin']);

it('always lets people see their own photo', function (string $kind) {
    $person = person($kind);

    expect(can($person, 'viewPhoto', $person))->toBeTrue();
})->with(['pending', 'rejected', 'blocked', 'member', 'unverified']);

it('hides blocked and deleted photos from everyone but the owner', function () {
    $blocked = User::factory()->blocked()->create();
    $blockedOrganizer = User::factory()->organizer()->blocked()->create();

    expect(can(person('admin'), 'viewPhoto', $blocked))->toBeFalse()
        ->and(can(person('member'), 'viewPhoto', $blocked))->toBeFalse()
        ->and(can(null, 'viewPhoto', $blockedOrganizer))->toBeFalse()
        ->and(can($blocked, 'viewPhoto', $blocked))->toBeTrue();
});

it('lets only pending and approved people edit their own profile', function (string $kind, bool $allowed) {
    $person = person($kind);

    expect(can($person, 'updateProfile', $person))->toBe($allowed);
})->with([['pending', true], ['member', true], ['rejected', false], ['blocked', false]]);

it('stops people editing someone else', function () {
    expect(can(person('admin'), 'updateProfile', person('member')))->toBeFalse();
});

it('guards the manage area for approved staff only', function (string $kind, bool $allowed) {
    expect(Gate::forUser(person($kind))->allows('access-manage'))->toBe($allowed);
})->with([
    ['stranger', false], ['member', false], ['pending', false], ['organizer', true], ['admin', true],
]);

it('guards group settings for approved admins only', function (string $kind, bool $allowed) {
    expect(Gate::forUser(person($kind))->allows('edit-group'))->toBe($allowed);
})->with([
    ['stranger', false], ['member', false], ['organizer', false], ['admin', true],
]);
