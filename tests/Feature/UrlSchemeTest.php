<?php

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

afterEach(function () {
    URL::forceScheme(null);
});

it('generates https links when APP_URL is https, even behind a proxy that speaks http', function () {
    config(['app.url' => 'https://hikes.example.org']);

    (new AppServiceProvider($this->app))->boot();

    expect(url('/login'))->toStartWith('https://')
        ->and(route('verification.notice'))->toStartWith('https://');
});

it('leaves links alone when APP_URL is http', function () {
    config(['app.url' => 'http://localhost:8080']);

    (new AppServiceProvider($this->app))->boot();

    expect(url('/login'))->toStartWith('http://');
});
