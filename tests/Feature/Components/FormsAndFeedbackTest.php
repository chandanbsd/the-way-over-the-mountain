<?php

it('links the label to the input', function () {
    $this->blade('<x-input name="email" label="Email" />')
        ->assertSee('for="email"', false)
        ->assertSee('id="email"', false)
        ->assertSee('Email');
});

it('passes wire:model through to the input', function () {
    $this->blade('<x-input name="email" label="Email" wire:model="form.email" />')
        ->assertSee('wire:model="form.email"', false);
});

it('marks an invalid input for assistive tech', function () {
    $this->withViewErrors(['email' => 'Enter a valid email.'])
        ->blade('<x-input name="email" label="Email" />')
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('aria-describedby="email-error"', false)
        ->assertSee('id="email-error"', false)
        ->assertSee('Enter a valid email.');
});

it('does not flag a valid input', function () {
    $this->blade('<x-input name="email" label="Email" />')
        ->assertDontSee('aria-invalid', false);
});

it('shows a hint under the input', function () {
    $this->blade('<x-input name="age" label="Age" hint="At least 22." />')
        ->assertSee('At least 22.');
});

it('marks an invalid file input for assistive tech', function () {
    $this->withViewErrors(['photo' => 'Choose a photo.'])
        ->blade('<x-file-input name="photo" label="Photo" accept="image/*" />')
        ->assertSee('type="file"', false)
        ->assertSee('accept="image/*"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('Choose a photo.');
});

it('banner announces itself as a status', function (string $tone) {
    $this->blade('<x-banner tone="'.$tone.'">Words here</x-banner>')
        ->assertSee('role="status"', false)
        ->assertSee('Words here');
})->with(['unverified', 'pending', 'rejected', 'blocked']);

it('gives rejected and blocked banners a trail border and pending ones sand', function () {
    expect((string) $this->blade('<x-banner tone="rejected">x</x-banner>'))->toContain('border-trail');
    expect((string) $this->blade('<x-banner tone="pending">x</x-banner>'))->toContain('bg-sand');
});

it('marks the active tab with aria-current', function () {
    $html = (string) $this->blade(<<<'BLADE'
        <x-tabs>
            <x-tabs.item href="/" :active="true">Upcoming</x-tabs.item>
            <x-tabs.item href="/about">About</x-tabs.item>
        </x-tabs>
        BLADE);

    expect(substr_count($html, 'aria-current="page"'))->toBe(1);
    expect($html)->toContain('border-trail');
});

it('modal declares itself a dialog', function () {
    $this->blade('<x-modal name="reject" title="Reject this person?">Sure?</x-modal>')
        ->assertSee('role="dialog"', false)
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Reject this person?')
        ->assertSee('open-modal', false);
});

it('toast announces itself as a status', function () {
    $this->blade('<x-toast />')
        ->assertSee('role="status"', false)
        ->assertSee('toast.window', false);
});
