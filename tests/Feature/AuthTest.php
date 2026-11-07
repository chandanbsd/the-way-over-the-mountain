<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

it('shows the login, forgot-password and reset-password screens', function () {
    $this->get('/login')->assertOk()->assertSee('Log in');
    $this->get('/forgot-password')->assertOk()->assertSee('Reset your password');
    $this->get('/reset-password/some-token?email=a@b.test')->assertOk()->assertSee('Choose a new password');
});

it('logs in with email and password', function () {
    $user = User::factory()->approved()->create(['email' => 'maya@trail.test']);

    $this->post('/login', ['email' => 'Maya@Trail.test', 'password' => 'password'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
});

it('lets pending, rejected and blocked people log in', function (string $state) {
    $user = User::factory()->{$state}()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');

    $this->assertAuthenticatedAs($user);
})->with(['pending', 'rejected', 'blocked']);

it('rejects a wrong password', function () {
    $user = User::factory()->approved()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('throttles after five bad attempts', function () {
    RateLimiter::clear('maya@trail.test|127.0.0.1');
    $user = User::factory()->approved()->create(['email' => 'maya@trail.test']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    $this->assertGuest();
});

it('logs out', function () {
    $this->actingAs(User::factory()->approved()->create())->post('/logout')->assertRedirect('/');

    $this->assertGuest();
});

it('sends password reset links and lets people choose a new password', function () {
    Notification::fake();
    $user = User::factory()->approved()->create();

    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    Notification::assertSentTo($user, ResetPassword::class);

    $token = Password::createToken($user);

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'a-brand-new-password',
        'password_confirmation' => 'a-brand-new-password',
    ])->assertRedirect(route('login'));

    expect(Hash::check('a-brand-new-password', $user->refresh()->password))->toBeTrue();
});

it('refuses a short password on reset', function () {
    $user = User::factory()->approved()->create();

    $this->post('/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'short',
        'password_confirmation' => 'short',
    ])->assertSessionHasErrors('password');
});

it('clears the forced-change flag when the password is reset', function () {
    $user = User::factory()->approved()->create(['must_change_password' => true]);

    $this->post('/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'a-brand-new-password',
        'password_confirmation' => 'a-brand-new-password',
    ]);

    expect($user->refresh()->must_change_password)->toBeFalse();
});

it('forces the seeded admin to change the password first', function (string $path) {
    $admin = User::factory()->admin()->approved()->create(['must_change_password' => true]);

    $this->actingAs($admin)->get($path)->assertRedirect(route('account.password'));
})->with(['/', '/account', '/photos/1', '/manage/approvals']);

it('lets a person who must change their password reach the change page and log out', function () {
    $admin = User::factory()->admin()->approved()->create(['must_change_password' => true]);

    $this->actingAs($admin)->get(route('account.password'))->assertOk();
    $this->actingAs($admin)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

it('does not redirect people who need no change', function () {
    $this->actingAs(User::factory()->approved()->create())->get('/')->assertOk();
});

it('keeps guests out of the account pages', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/account', '/account/password']);
