<?php

use App\Livewire\Pages\Account;
use App\Livewire\Pages\ChangePassword;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('local');
});

it('lets pending people edit their profile', function () {
    $user = User::factory()->pending()->create(['first_name' => 'Maya', 'last_name' => 'Lind', 'age' => 30]);

    Livewire::actingAs($user)->test(Account::class)
        ->assertSet('form.first_name', 'Maya')
        ->set('form.first_name', 'Mia')
        ->set('form.age', '31')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->refresh()->first_name)->toBe('Mia')->and($user->age)->toBe(31);
});

it('lets approved members edit their profile', function () {
    Livewire::actingAs(User::factory()->approved()->create())->test(Account::class)->assertOk();
});

it('stops rejected and blocked people editing their profile', function (string $state) {
    $user = User::factory()->{$state}()->create();

    Livewire::actingAs($user)->test(Account::class)->assertForbidden();

    $this->actingAs($user)->get('/account')->assertForbidden();
})->with(['rejected', 'blocked']);

it('keeps the minimum age when editing', function () {
    $user = User::factory()->approved()->create(['age' => 30]);

    Livewire::actingAs($user)->test(Account::class)
        ->set('form.age', '21')
        ->call('save')
        ->assertHasErrors(['form.age']);

    expect($user->refresh()->age)->toBe(30);
});

it('replaces the photo and removes the old file', function () {
    $user = User::factory()->approved()->create();
    Storage::disk('local')->put('profile-photos/old.jpg', 'old');
    $user->forceFill(['photo_path' => 'profile-photos/old.jpg'])->save();

    Livewire::actingAs($user)->test(Account::class)
        ->set('form.photo', UploadedFile::fake()->image('new.png', 400, 400))
        ->call('save')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->photo_path)->not->toBe('profile-photos/old.jpg');
    Storage::disk('local')->assertExists($user->photo_path);
    Storage::disk('local')->assertMissing('profile-photos/old.jpg');
});

it('rejects a hostile replacement photo and keeps the old one', function () {
    $user = User::factory()->approved()->create();
    Storage::disk('local')->put('profile-photos/old.jpg', 'old');
    $user->forceFill(['photo_path' => 'profile-photos/old.jpg'])->save();

    Livewire::actingAs($user)->test(Account::class)
        ->set('form.photo', UploadedFile::fake()->image('x.gif', 100, 100))
        ->call('save')
        ->assertHasErrors(['form.photo']);

    expect($user->refresh()->photo_path)->toBe('profile-photos/old.jpg');
});

it('clears the flag after a password change', function () {
    $admin = User::factory()->admin()->approved()->create(['must_change_password' => true]);

    Livewire::actingAs($admin)->test(ChangePassword::class)
        ->set('form.current_password', 'password')
        ->set('form.password', 'a-brand-new-password')
        ->set('form.password_confirmation', 'a-brand-new-password')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $admin->refresh();

    expect($admin->must_change_password)->toBeFalse()
        ->and(Hash::check('a-brand-new-password', $admin->password))->toBeTrue();

    $this->actingAs($admin)->get('/')->assertOk();
});

it('refuses a wrong current password', function () {
    $user = User::factory()->approved()->create();

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('form.current_password', 'not-it')
        ->set('form.password', 'a-brand-new-password')
        ->set('form.password_confirmation', 'a-brand-new-password')
        ->call('save')
        ->assertHasErrors(['form.current_password']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

it('refuses a new password that is too short, unconfirmed or unchanged', function (string $new, string $confirmation) {
    $user = User::factory()->approved()->create();

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('form.current_password', 'password')
        ->set('form.password', $new)
        ->set('form.password_confirmation', $confirmation)
        ->call('save')
        ->assertHasErrors(['form.password']);
})->with([
    'too short' => ['short', 'short'],
    'unconfirmed' => ['a-brand-new-password', 'different-one-here'],
]);

it('refuses reusing the current password', function () {
    $user = User::factory()->approved()->create(['password' => 'a-long-old-password']);

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('form.current_password', 'a-long-old-password')
        ->set('form.password', 'a-long-old-password')
        ->set('form.password_confirmation', 'a-long-old-password')
        ->call('save')
        ->assertHasErrors(['form.password']);
});

it('lets rejected people change their password', function () {
    $user = User::factory()->rejected()->create();

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('form.current_password', 'password')
        ->set('form.password', 'a-brand-new-password')
        ->set('form.password_confirmation', 'a-brand-new-password')
        ->call('save')
        ->assertHasNoErrors();
});
