<?php

use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\User;

it('shows Deleted User for blocked and deleted members', function (MemberStatus $status) {
    $user = User::factory()->create(['first_name' => 'Maya', 'last_name' => 'Lind', 'status' => $status]);

    expect($user->displayName())->toBe('Deleted User');
})->with([MemberStatus::Blocked, MemberStatus::Deleted]);

it('shows the full name for everyone else', function (MemberStatus $status) {
    $user = User::factory()->create(['first_name' => 'Maya', 'last_name' => 'Lind', 'status' => $status]);

    expect($user->displayName())->toBe('Maya Lind');
})->with([MemberStatus::Pending, MemberStatus::Approved, MemberStatus::Rejected]);

it('isStaff is true for admins and organizers only', function () {
    expect(User::factory()->admin()->make()->isStaff())->toBeTrue()
        ->and(User::factory()->organizer()->make()->isStaff())->toBeTrue()
        ->and(User::factory()->make()->isStaff())->toBeFalse();
});

it('knows its role and status', function () {
    $admin = User::factory()->admin()->approved()->make();

    expect($admin->isAdmin())->toBeTrue()
        ->and($admin->isOrganizer())->toBeFalse()
        ->and($admin->isApproved())->toBeTrue()
        ->and(User::factory()->pending()->make()->isApproved())->toBeFalse();
});

it('defaults to a verified pending member', function () {
    $user = User::factory()->create();

    expect($user->role)->toBe(Role::Member)
        ->and($user->status)->toBe(MemberStatus::Pending)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->must_change_password)->toBeFalse();
});

it('has a state for every status and an unverified state', function () {
    expect(User::factory()->rejected()->make()->status)->toBe(MemberStatus::Rejected)
        ->and(User::factory()->blocked()->make()->status)->toBe(MemberStatus::Blocked)
        ->and(User::factory()->unverified()->make()->email_verified_at)->toBeNull();
});

it('is hidden when blocked or deleted only', function () {
    expect(User::factory()->blocked()->make()->isHidden())->toBeTrue()
        ->and(User::factory()->make(['status' => MemberStatus::Deleted])->isHidden())->toBeTrue()
        ->and(User::factory()->approved()->make()->isHidden())->toBeFalse();
});
