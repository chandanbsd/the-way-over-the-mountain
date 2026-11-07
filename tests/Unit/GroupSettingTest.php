<?php

use App\Models\GroupSetting;

it('current() creates one row and then reuses it', function () {
    $first = GroupSetting::current();
    $second = GroupSetting::current();

    expect($first->id)->toBe($second->id)
        ->and(GroupSetting::count())->toBe(1)
        ->and($first->name)->toBe('My Hiking Group')
        ->and($first->default_timezone)->toBe('UTC')
        ->and($first->description)->toBeNull();
});
