<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function userWithPhoto(array $states = [], array $attributes = []): User
{
    $factory = User::factory();
    foreach ($states as $state) {
        $factory = $factory->{$state}();
    }

    $user = $factory->create($attributes);
    $path = 'profile-photos/'.$user->id.'.jpg';
    Storage::disk('local')->put($path, 'REAL-PHOTO-BYTES');
    $user->forceFill(['photo_path' => $path])->save();

    return $user;
}

function placeholderBody(): string
{
    return file_get_contents(public_path('images/placeholder-avatar.svg'));
}

it('gives strangers a placeholder for regular members', function () {
    $member = userWithPhoto(['approved']);

    $response = $this->get(route('profile-photos.show', $member));

    $response->assertOk();
    expect(file_get_contents($response->baseResponse->getFile()->getPathname()))->toBe(placeholderBody());
});

it('gives strangers the real photo for organizers and admins', function (string $role) {
    $owner = userWithPhoto([$role, 'approved']);

    $this->get(route('profile-photos.show', $owner))
        ->assertOk()
        ->assertStreamedContent('REAL-PHOTO-BYTES');
})->with(['organizer', 'admin']);

it('gives approved members the real photo of members', function () {
    $owner = userWithPhoto(['approved']);

    $this->actingAs(User::factory()->approved()->create())
        ->get(route('profile-photos.show', $owner))
        ->assertOk()
        ->assertStreamedContent('REAL-PHOTO-BYTES');
});

it('shows pending people their own photo', function () {
    $pending = userWithPhoto(['pending']);

    $this->actingAs($pending)
        ->get(route('profile-photos.show', $pending))
        ->assertOk()
        ->assertStreamedContent('REAL-PHOTO-BYTES');
});

it('serves the identical placeholder for blocked, deleted and unknown users', function () {
    $blocked = userWithPhoto(['blocked']);
    $deleted = userWithPhoto([], ['status' => 'deleted']);
    $admin = User::factory()->admin()->approved()->create();

    $responses = [
        $this->actingAs($admin)->get(route('profile-photos.show', $blocked)),
        $this->actingAs($admin)->get(route('profile-photos.show', $deleted)),
        $this->actingAs($admin)->get('/photos/999999'),
        $this->actingAs($admin)->get('/photos/not-a-number'),
    ];

    $fingerprints = collect($responses)->map(fn ($response) => [
        $response->getStatusCode(),
        $response->headers->get('Content-Type'),
        $response->headers->get('Cache-Control'),
        md5(file_get_contents($response->baseResponse->getFile()->getPathname())),
    ])->unique(fn ($fingerprint) => json_encode($fingerprint));

    expect($fingerprints)->toHaveCount(1)
        ->and($fingerprints->first()[0])->toBe(200)
        ->and($fingerprints->first()[2])->toContain('no-store');
});

it('serves a placeholder when the file is missing', function () {
    $member = User::factory()->approved()->create(['photo_path' => 'profile-photos/gone.jpg']);

    $this->actingAs(User::factory()->approved()->create())
        ->get(route('profile-photos.show', $member))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml');
});

it('never lets a photo be cached by shared caches', function () {
    $owner = userWithPhoto(['organizer', 'approved']);

    expect($this->get(route('profile-photos.show', $owner))->headers->get('Cache-Control'))
        ->toContain('private')->toContain('no-store');
});

it('avatar points at the photo route for people with a photo', function () {
    $user = userWithPhoto(['approved'], ['first_name' => 'Maya', 'last_name' => 'Lind']);

    $this->blade('<x-avatar :user="$user" />', ['user' => $user])
        ->assertSee(route('profile-photos.show', $user), false)
        ->assertSee('alt="Maya Lind"', false);
});

it('avatar uses the placeholder and Deleted User for blocked people', function () {
    $user = userWithPhoto(['blocked'], ['first_name' => 'Maya', 'last_name' => 'Lind']);

    $this->blade('<x-avatar :user="$user" />', ['user' => $user])
        ->assertSee('placeholder-avatar.svg', false)
        ->assertSee('alt="Deleted User"', false)
        ->assertDontSee('Maya')
        ->assertDontSee(route('profile-photos.show', $user), false);
});

it('avatar falls back to initials when a person has no photo', function () {
    $user = User::factory()->approved()->create(['first_name' => 'Maya', 'last_name' => 'Lind']);

    $this->blade('<x-avatar :user="$user" />', ['user' => $user])
        ->assertDontSee('<img', false)
        ->assertSee('ML');
});

it('keeps photos of people who were never admitted from ordinary members', function (string $state) {
    $applicant = userWithPhoto([$state]);
    $member = User::factory()->approved()->create();

    $response = $this->actingAs($member)->get(route('profile-photos.show', $applicant));

    expect($response->headers->get('Content-Type'))->toBe('image/svg+xml');
})->with(['pending', 'rejected']);

it('lets staff see the photos of people they review', function (string $state) {
    $applicant = userWithPhoto([$state]);

    $this->actingAs(User::factory()->organizer()->approved()->create())
        ->get(route('profile-photos.show', $applicant))
        ->assertStreamedContent('REAL-PHOTO-BYTES');
})->with(['pending', 'rejected']);
