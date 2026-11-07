<?php

use App\Actions\RegisterMember;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Livewire\Pages\Register;
use App\Models\BannedEmail;
use App\Models\User;
use App\Notifications\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

const GENERIC_EMAIL_ERROR = "This email can't be used to register.";

beforeEach(function () {
    Storage::fake('local');
});

function fillRegistration(array $overrides = []): array
{
    return array_merge([
        'first_name' => 'Maya',
        'last_name' => 'Lind',
        'age' => 31,
        'email' => 'maya@trail.test',
        'password' => 'a-long-password',
        'password_confirmation' => 'a-long-password',
        'photo' => UploadedFile::fake()->image('maya.jpg', 600, 600),
    ], $overrides);
}

function submitRegistration(array $overrides = [])
{
    $component = Livewire::test(Register::class);

    foreach (fillRegistration($overrides) as $field => $value) {
        $component->set("form.$field", $value);
    }

    return $component->call('register');
}

it('shows the registration page', function () {
    $this->get('/register')->assertOk()->assertSee('Register')->assertSee('Photo');
});

it('registers a pending member with a private photo', function () {
    submitRegistration()->assertHasNoErrors()->assertRedirect('/');

    $user = User::query()->sole();

    expect($user->role)->toBe(Role::Member)
        ->and($user->status)->toBe(MemberStatus::Pending)
        ->and($user->email)->toBe('maya@trail.test')
        ->and($user->age)->toBe(31)
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('a-long-password', $user->password))->toBeTrue();

    Storage::disk('local')->assertExists($user->photo_path);
    $this->assertAuthenticatedAs($user);
});

it('normalises the email before saving', function () {
    submitRegistration(['email' => '  Maya@Trail.TEST '])->assertHasNoErrors();

    expect(User::query()->sole()->email)->toBe('maya@trail.test');
});

it('rejects age 21 and accepts age 22', function () {
    submitRegistration(['age' => 21])->assertHasErrors(['form.age']);
    expect(User::count())->toBe(0);

    submitRegistration(['age' => 22])->assertHasNoErrors();
    expect(User::count())->toBe(1);
});

it('validates the other fields', function (string $field, mixed $value) {
    submitRegistration([$field => $value])->assertHasErrors(["form.$field"]);
    expect(User::count())->toBe(0);
})->with([
    ['first_name', ''],
    ['last_name', str_repeat('x', 61)],
    ['age', 'abc'],
    ['age', 121],
    ['email', 'not-an-email'],
    ['password', 'short'],
]);

it('requires the password confirmation to match', function () {
    submitRegistration(['password_confirmation' => 'something-else-entirely'])->assertHasErrors(['form.password']);

    expect(User::count())->toBe(0);
});

it('refuses a file that looks like an image but cannot be decoded', function () {
    // Passes the form's checks by name and type, but its bytes are not an image.
    $corrupt = UploadedFile::fake()->createWithContent('x.png', "\x89PNG\r\n\x1a\nnot really");

    submitRegistration(['photo' => $corrupt])->assertHasErrors(['form.photo']);

    expect(User::count())->toBe(0)->and(Storage::disk('local')->allFiles())->toBeEmpty();
});

it('queues the confirmation email', function () {
    Notification::fake();

    submitRegistration();

    Notification::assertSentTo(User::query()->sole(), QueuedVerifyEmail::class);
});

it('implements the queue for the confirmation email', function () {
    expect(new QueuedVerifyEmail)->toBeInstanceOf(ShouldQueue::class);
});

it('gives the same error for banned and already-registered emails', function () {
    BannedEmail::ban('banned@trail.test', 'rejected');
    User::factory()->create(['email' => 'taken@trail.test']);

    $banned = submitRegistration(['email' => 'banned@trail.test'])->assertHasErrors(['form.email']);
    $taken = submitRegistration(['email' => 'taken@trail.test'])->assertHasErrors(['form.email']);

    expect($banned->errors()->first('form.email'))->toBe(GENERIC_EMAIL_ERROR)
        ->and($taken->errors()->first('form.email'))->toBe(GENERIC_EMAIL_ERROR);
});

it('catches banned-email variants', function (string $variant) {
    BannedEmail::ban('foo@example.com', 'rejected');

    submitRegistration(['email' => $variant])
        ->assertHasErrors(['form.email'])
        ->tap(fn ($component) => expect($component->errors()->first('form.email'))->toBe(GENERIC_EMAIL_ERROR));

    expect(User::count())->toBe(0);
})->with(['foo@example.com', 'Foo@Example.com ', 'foo@example.COM', ' FOO@EXAMPLE.COM']);

it('catches an already-registered email in any case', function () {
    User::factory()->create(['email' => 'taken@trail.test']);

    submitRegistration(['email' => 'TAKEN@trail.test'])->assertHasErrors(['form.email']);

    expect(User::count())->toBe(1);
});

it('refuses banned emails even when the action is called directly', function () {
    BannedEmail::ban('foo@example.com', 'rejected');

    expect(fn () => app(RegisterMember::class)->handle([
        'first_name' => 'A', 'last_name' => 'B', 'age' => 30, 'email' => 'FOO@example.com', 'password' => 'a-long-password',
    ], UploadedFile::fake()->image('a.jpg')))->toThrow(ValidationException::class);

    expect(User::count())->toBe(0);
});

it('rejects hostile uploads', function (string $kind) {
    $file = match ($kind) {
        'text file named jpg' => UploadedFile::fake()->createWithContent('x.jpg', 'definitely not an image'),
        'gif' => UploadedFile::fake()->image('x.gif', 100, 100),
        'too large' => UploadedFile::fake()->image('x.jpg', 100, 100)->size(5121),
        'php script named png' => UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;'),
    };

    submitRegistration(['photo' => $file])->assertHasErrors(['form.photo']);

    expect(User::count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBeEmpty();
})->with(['text file named jpg', 'gif', 'too large', 'php script named png']);

it('accepts jpeg, png and webp photos', function (string $name) {
    submitRegistration(['photo' => UploadedFile::fake()->image($name, 300, 300)])->assertHasNoErrors();

    expect(User::count())->toBe(1);
})->with(['a.jpg', 'a.jpeg', 'a.png', 'a.webp']);

it('requires a photo', function () {
    submitRegistration(['photo' => null])->assertHasErrors(['form.photo']);
});

it('succeeds when the mail transport is down', function () {
    // The notification is only queued, so a broken mail server cannot fail registration.
    config(['queue.default' => 'database', 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'unreachable.invalid']);

    submitRegistration()->assertHasNoErrors();

    expect(User::count())->toBe(1)->and(DB::table('jobs')->count())->toBe(1);
});

it('limits how many people can register from one address', function () {
    foreach (range(1, 5) as $i) {
        submitRegistration(['email' => "person{$i}@trail.test"])->assertHasNoErrors();
        auth()->logout();
    }

    $sixth = submitRegistration(['email' => 'person6@trail.test'])->assertHasErrors(['form.email']);

    expect($sixth->errors()->first('form.email'))->toContain('Too many')
        ->and(User::count())->toBe(5);
});
