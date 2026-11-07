<?php

use App\Models\BannedEmail;

it('treats case and whitespace variants as the same email', function () {
    BannedEmail::ban('foo@example.com', 'rejected');

    expect(BannedEmail::isBanned('Foo@Example.COM '))->toBeTrue()
        ->and(BannedEmail::isBanned('foo@example.COM'))->toBeTrue()
        ->and(BannedEmail::isBanned('bar@example.com'))->toBeFalse();
});

it('stores no plain email', function () {
    BannedEmail::ban('foo@example.com', 'rejected');

    $row = BannedEmail::query()->firstOrFail();

    expect(json_encode($row->getAttributes()))->not->toContain('@')->not->toContain('foo');
});

it('banning twice keeps one row', function () {
    BannedEmail::ban('foo@example.com', 'rejected');
    BannedEmail::ban(' FOO@example.com', 'rejected');

    expect(BannedEmail::count())->toBe(1);
});

it('keys the hash with the app key', function () {
    $hash = BannedEmail::hash('foo@example.com');

    expect($hash)->toBe(hash_hmac('sha256', 'foo@example.com', config('app.key')))
        ->and($hash)->not->toBe(hash('sha256', 'foo@example.com'));
});
