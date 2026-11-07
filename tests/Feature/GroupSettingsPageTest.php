<?php

use App\Livewire\Manage\Group;
use App\Models\GroupSetting;
use App\Models\User;
use Livewire\Livewire;

it('lets only admins open the group settings', function (string $kind, int $status) {
    $user = match ($kind) {
        'member' => User::factory()->approved()->create(),
        'organizer' => User::factory()->organizer()->approved()->create(),
        'admin' => User::factory()->admin()->approved()->create(),
        'pending admin' => User::factory()->admin()->pending()->create(),
    };

    $this->actingAs($user)->get('/manage/group')->assertStatus($status);
})->with([['member', 403], ['organizer', 403], ['pending admin', 403], ['admin', 200]]);

it('sends guests to log in', function () {
    $this->get('/manage/group')->assertRedirect(route('login'));
});

it('lets an admin rename the group and set its details', function () {
    Livewire::actingAs(User::factory()->admin()->approved()->create())->test(Group::class)
        ->assertSet('form.name', 'My Hiking Group')
        ->set('form.name', 'Ridge Walkers')
        ->set('form.description', 'Sunday ridge walks.')
        ->set('form.default_timezone', 'Europe/Lisbon')
        ->call('save')
        ->assertHasNoErrors();

    $settings = GroupSetting::current();

    expect($settings->name)->toBe('Ridge Walkers')
        ->and($settings->description)->toBe('Sunday ridge walks.')
        ->and($settings->default_timezone)->toBe('Europe/Lisbon');

    $this->get('/')->assertSee('Ridge Walkers');
});

it('rejects an unknown timezone', function () {
    Livewire::actingAs(User::factory()->admin()->approved()->create())->test(Group::class)
        ->set('form.default_timezone', 'Mars/Olympus')
        ->call('save')
        ->assertHasErrors(['form.default_timezone']);

    expect(GroupSetting::current()->default_timezone)->toBe('UTC');
});

it('validates the name', function (string $name) {
    Livewire::actingAs(User::factory()->admin()->approved()->create())->test(Group::class)
        ->set('form.name', $name)
        ->call('save')
        ->assertHasErrors(['form.name']);
})->with(['empty' => '', 'too long' => str_repeat('x', 81)]);

it('stops an organizer who calls the save action directly', function () {
    Livewire::actingAs(User::factory()->organizer()->approved()->create())->test(Group::class)
        ->set('form.name', 'Hijacked')
        ->call('save')
        ->assertForbidden();

    expect(GroupSetting::current()->name)->toBe('My Hiking Group');
});

it('warns admins when mail is not configured', function (string $mailer, bool $warns) {
    config(['mail.default' => $mailer]);

    $response = $this->actingAs(User::factory()->admin()->approved()->create())->get('/manage/approvals')->assertOk();

    $warns
        ? $response->assertSee('No mail server is set up')
        : $response->assertDontSee('No mail server is set up');
})->with([['log', true], ['array', true], ['smtp', false]]);
