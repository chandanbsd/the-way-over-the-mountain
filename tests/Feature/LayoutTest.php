<?php

it('renders the title with the app name', function () {
    $this->blade('<x-layouts.app title="About">x</x-layouts.app>')
        ->assertSee('About · The Way Over The Mountain', false);
});

it('declares the page language', function () {
    $this->blade('<x-layouts.app title="About">x</x-layouts.app>')
        ->assertSee('<html lang="en"', false);
});
