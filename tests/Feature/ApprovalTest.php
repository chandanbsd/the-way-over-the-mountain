<?php

use App\Actions\ApproveMember;
use App\Actions\RejectMember;
use App\Enums\MemberStatus;
use App\Livewire\Manage\Approvals;
use App\Livewire\Pages\Register;
use App\Mail\MembershipApproved;
use App\Models\BannedEmail;
use App\Models\GroupSetting;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('approves and queues exactly one email', function () {
    Mail::fake();
    $organizer = User::factory()->organizer()->approved()->create();
    $member = User::factory()->pending()->create();

    app(ApproveMember::class)->handle($organizer, $member);

    expect($member->refresh()->status)->toBe(MemberStatus::Approved);
    Mail::assertQueuedCount(1);
    Mail::assertQueued(MembershipApproved::class, fn ($mail) => $mail->hasTo($member->email));
});

it('writes the approval email in the group voice', function () {
    GroupSetting::current()->update(['name' => 'Ridge Walkers']);
    $member = User::factory()->pending()->create(['first_name' => 'Maya']);

    $mail = new MembershipApproved($member);

    $mail->assertHasSubject("You're in: welcome to Ridge Walkers");
    $mail->assertSeeInHtml('Maya');
    $mail->assertSeeInHtml('Ridge Walkers');
});

it('rejects and bans the email, sending nothing', function () {
    Mail::fake();
    Notification::fake();
    $organizer = User::factory()->organizer()->approved()->create();
    $member = User::factory()->pending()->create(['email' => 'Nope@Trail.test']);

    app(RejectMember::class)->handle($organizer, $member);

    expect($member->refresh()->status)->toBe(MemberStatus::Rejected)
        ->and(BannedEmail::isBanned('nope@trail.test'))->toBeTrue();
    Mail::assertNothingQueued();
    Mail::assertNothingSent();
    Notification::assertNothingSent();
});

it('refuses unauthorized actors', function (string $kind) {
    $actor = match ($kind) {
        'member' => User::factory()->approved()->create(),
        'pending' => User::factory()->pending()->create(),
        'blocked organizer' => User::factory()->organizer()->blocked()->create(),
    };
    $member = User::factory()->pending()->create();

    expect(fn () => app(ApproveMember::class)->handle($actor, $member))->toThrow(AuthorizationException::class);
    expect(fn () => app(RejectMember::class)->handle($actor, $member))->toThrow(AuthorizationException::class);

    expect($member->refresh()->status)->toBe(MemberStatus::Pending)
        ->and(BannedEmail::count())->toBe(0);
})->with(['member', 'pending', 'blocked organizer']);

it('refuses staff approving themselves', function () {
    $organizer = User::factory()->organizer()->pending()->create();

    expect(fn () => app(ApproveMember::class)->handle($organizer, $organizer))->toThrow(AuthorizationException::class);
});

it('refuses to approve or reject someone who is not pending', function (string $state) {
    $organizer = User::factory()->organizer()->approved()->create();
    $person = User::factory()->{$state}()->create();

    expect(fn () => app(ApproveMember::class)->handle($organizer, $person))->toThrow(AuthorizationException::class);
    expect(fn () => app(RejectMember::class)->handle($organizer, $person))->toThrow(AuthorizationException::class);
})->with(['approved', 'rejected', 'blocked']);

it('refuses people with an unconfirmed email', function () {
    $organizer = User::factory()->organizer()->approved()->create();
    $unverified = User::factory()->pending()->unverified()->create();

    expect(fn () => app(ApproveMember::class)->handle($organizer, $unverified))->toThrow(AuthorizationException::class);
});

it('sends only one email when two organizers approve the same person', function () {
    Mail::fake();
    $first = User::factory()->organizer()->approved()->create();
    $second = User::factory()->organizer()->approved()->create();
    $member = User::factory()->pending()->create();
    $staleCopy = User::find($member->id);

    app(ApproveMember::class)->handle($first, $member);

    // The second organizer's page still holds the old "pending" copy.
    expect(fn () => app(ApproveMember::class)->handle($second, $staleCopy))->toThrow(AuthorizationException::class);
    Mail::assertQueuedCount(1);
});

it('returns 403 on /manage/approvals for members, pending and unverified people', function (string $kind) {
    $user = match ($kind) {
        'member' => User::factory()->approved()->create(),
        'pending' => User::factory()->pending()->create(),
        'unverified' => User::factory()->unverified()->create(),
        'pending organizer' => User::factory()->organizer()->pending()->create(),
    };

    $this->actingAs($user)->get('/manage/approvals')->assertForbidden();
})->with(['member', 'pending', 'unverified', 'pending organizer']);

it('sends guests to log in', function () {
    $this->get('/manage/approvals')->assertRedirect(route('login'));
});

it('shows staff the queue of verified pending people only', function () {
    User::factory()->pending()->create(['first_name' => 'Verified', 'last_name' => 'Vera', 'age' => 41]);
    User::factory()->pending()->unverified()->create(['first_name' => 'Unconfirmed', 'last_name' => 'Ulla']);
    User::factory()->approved()->create(['first_name' => 'Already', 'last_name' => 'Approved']);

    $this->actingAs(User::factory()->organizer()->approved()->create())
        ->get('/manage/approvals')
        ->assertOk()
        ->assertSee('Verified Vera')
        ->assertSee('41')
        ->assertDontSee('Unconfirmed')
        ->assertDontSee('Already Approved');
});

it('shows an empty state when nobody is waiting', function () {
    $this->actingAs(User::factory()->admin()->approved()->create())
        ->get('/manage/approvals')
        ->assertOk()
        ->assertSee('Nobody is waiting');
});

it('approves from the page', function () {
    Mail::fake();
    $member = User::factory()->pending()->create();

    Livewire::actingAs(User::factory()->organizer()->approved()->create())->test(Approvals::class)
        ->call('approve', $member->id)
        ->assertDontSee($member->first_name);

    expect($member->refresh()->isApproved())->toBeTrue();
    Mail::assertQueuedCount(1);
});

it('rejects from the page', function () {
    $member = User::factory()->pending()->create();

    Livewire::actingAs(User::factory()->organizer()->approved()->create())->test(Approvals::class)
        ->call('reject', $member->id);

    expect($member->refresh()->status)->toBe(MemberStatus::Rejected)
        ->and(BannedEmail::isBanned($member->email))->toBeTrue();
});

it('stops a plain member who calls the page actions directly', function () {
    $member = User::factory()->pending()->create();

    Livewire::actingAs(User::factory()->approved()->create())->test(Approvals::class)
        ->call('approve', $member->id)
        ->assertForbidden();

    expect($member->refresh()->status)->toBe(MemberStatus::Pending);
});

it('ignores a person who no longer exists', function () {
    Livewire::actingAs(User::factory()->organizer()->approved()->create())->test(Approvals::class)
        ->call('approve', 99999)
        ->assertNotFound();
});

it('lets a rejected email never register again', function () {
    Storage::fake('local');
    $member = User::factory()->pending()->create(['email' => 'banned.later@trail.test']);

    app(RejectMember::class)->handle(User::factory()->organizer()->approved()->create(), $member);

    $component = Livewire::test(Register::class)
        ->set('form.first_name', 'Ban')
        ->set('form.last_name', 'Ned')
        ->set('form.age', '30')
        ->set('form.email', 'Banned.Later@trail.test ')
        ->set('form.password', 'a-long-password')
        ->set('form.password_confirmation', 'a-long-password')
        ->set('form.photo', UploadedFile::fake()->image('p.jpg'))
        ->call('register')
        ->assertHasErrors(['form.email']);

    expect($component->errors()->first('form.email'))->toBe("This email can't be used to register.");
});
