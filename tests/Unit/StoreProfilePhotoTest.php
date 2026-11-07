<?php

use App\Actions\StoreProfilePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::fake('public');
});

it('shrinks a large image to 800px', function () {
    $path = (new StoreProfilePhoto)->handle(UploadedFile::fake()->image('big.png', 2000, 1000));

    [$width, $height, $type] = getimagesizefromstring(Storage::disk('local')->get($path));

    expect($width)->toBe(800)
        ->and($height)->toBe(400)
        ->and($type)->toBe(IMAGETYPE_JPEG);
});

it('shrinks by the longest side for tall images too', function () {
    $path = (new StoreProfilePhoto)->handle(UploadedFile::fake()->image('tall.jpg', 500, 1600));

    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));

    expect($height)->toBe(800)->and($width)->toBe(250);
});

it('does not enlarge a small image', function () {
    $path = (new StoreProfilePhoto)->handle(UploadedFile::fake()->image('small.jpg', 300, 200));

    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get($path));

    expect($width)->toBe(300)->and($height)->toBe(200);
});

it('stores on the private disk, not public', function () {
    $path = (new StoreProfilePhoto)->handle(UploadedFile::fake()->image('me.jpg', 100, 100));

    expect($path)->toStartWith('profile-photos/');
    Storage::disk('local')->assertExists($path);
    Storage::disk('public')->assertMissing($path);
});
