<main class="mx-auto max-w-xl px-6 py-12">
    <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Join the group</p>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Register</h1>
    <p class="mt-3 text-ink-soft">
        Tell us who you are. We will email you a link to confirm your address, then an organizer will review your request.
    </p>

    <form wire:submit="register" class="mt-8 flex flex-col gap-5" novalidate>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="form.first_name" id="first_name" label="First name" wire:model="form.first_name" autocomplete="given-name" />
            <x-input name="form.last_name" id="last_name" label="Last name" wire:model="form.last_name" autocomplete="family-name" />
        </div>

        <x-input name="form.age" id="age" label="Age" type="number" inputmode="numeric" hint="You must be at least 22." wire:model="form.age" />
        <x-input name="form.email" id="email" label="Email" type="email" wire:model="form.email" autocomplete="email" />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="form.password" id="password" label="Password" type="password" hint="At least 10 characters." wire:model="form.password" autocomplete="new-password" />
            <x-input name="form.password_confirmation" id="password_confirmation" label="Confirm password" type="password" wire:model="form.password_confirmation" autocomplete="new-password" />
        </div>

        <x-file-input name="form.photo" id="photo" label="Photo" accept="image/jpeg,image/png,image/webp" hint="JPEG, PNG or WebP, up to 5 MB. Organizers see it when reviewing your request." wire:model="form.photo" />

        <div>
            <x-button type="submit" wire:loading.attr="disabled">Register</x-button>
        </div>
    </form>
</main>
