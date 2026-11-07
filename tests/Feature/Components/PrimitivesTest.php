<?php

it('renders a link when href is given', function () {
    $this->blade('<x-button href="/x">Go</x-button>')
        ->assertSee('<a', false)
        ->assertSee('href="/x"', false)
        ->assertDontSee('<button', false);
});

it('renders a plain button when there is no href', function () {
    $this->blade('<x-button>Go</x-button>')->assertSee('<button type="button"', false);
});

it('renders ghost, primary and destructive variants with distinct classes', function () {
    $primary = (string) $this->blade('<x-button variant="primary">A</x-button>');
    $ghost = (string) $this->blade('<x-button variant="ghost">A</x-button>');
    $destructive = (string) $this->blade('<x-button variant="destructive">A</x-button>');

    expect($primary)->toContain('bg-trail')->toContain('shadow-stamp');
    expect($ghost)->toContain('bg-transparent')->not->toContain('shadow-stamp')->not->toContain('text-trail');
    expect($destructive)->toContain('text-trail')->not->toContain('shadow-stamp');
});

it('renders stones with an accessible label', function () {
    $html = (string) $this->blade('<x-stones :taken="5" :total="8" />');

    expect($html)->toContain('aria-label="5 of 8 taken"');
    expect(substr_count($html, 'data-stone="'))->toBe(8);
    expect(substr_count($html, 'data-stone="taken"'))->toBe(5);
});

it('avatar uses the fallback when src is null', function () {
    $this->blade('<x-avatar :src="null" name="Maya Lind" />')
        ->assertDontSee('<img', false)
        ->assertSee('bg-mist', false)
        ->assertSee('ML');
});

it('avatar shows the image with the name as alt text', function () {
    $this->blade('<x-avatar src="/photos/1" name="Maya Lind" />')
        ->assertSee('<img', false)
        ->assertSee('alt="Maya Lind"', false);
});

it('renders a card with its named slots', function () {
    $this->blade(<<<'BLADE'
        <x-card>
            <x-slot:eyebrow>Hike No. 14</x-slot:eyebrow>
            <x-slot:title>Falls loop</x-slot:title>
            <x-slot:subtitle>Cedar Falls</x-slot:subtitle>
            <x-slot:legend>Spots</x-slot:legend>
            Body text
        </x-card>
        BLADE)->assertSeeInOrder(['Hike No. 14', 'Falls loop', 'Cedar Falls', 'Body text', 'Spots']);
});

it('renders a badge and a legend heading', function () {
    $this->blade('<x-badge tone="woodland">Open</x-badge>')->assertSee('bg-woodland', false);
    $this->blade('<x-legend heading="Details">x</x-legend>')->assertSee('Details');
});
