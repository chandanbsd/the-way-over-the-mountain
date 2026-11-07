<?php

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\URL;

afterEach(function () {
    URL::forceScheme(null);
    URL::forceRootUrl(null);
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

it('accepts a signed link generated as https when the proxy forwards the original scheme', function () {
    config(['app.url' => 'https://hikes.example.org']);
    (new AppServiceProvider($this->app))->boot();
    URL::forceRootUrl('https://hikes.example.org');

    $user = User::factory()->unverified()->create();
    $signed = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    // The container itself only ever sees plain http from the reverse proxy.
    $this->actingAs($user)
        ->withServerVariables(['HTTPS' => 'off'])
        ->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'hikes.example.org', 'X-Forwarded-For' => '203.0.113.7'])
        ->get(str_replace('https://', 'http://', $signed))
        ->assertRedirect();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});
