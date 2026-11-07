<main class="mx-auto max-w-xl px-6 py-12">
    <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Your account</p>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Your profile</h1>

    <div class="mt-6 flex items-center gap-4">
        <x-avatar :user="$user" size="lg" />
        <p class="text-ink-soft">{{ $user->email }}</p>
    </div>

    <form wire:submit="save" class="mt-8 flex flex-col gap-5" novalidate>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="form.first_name" id="first_name" label="First name" wire:model="form.first_name" autocomplete="given-name" />
            <x-input name="form.last_name" id="last_name" label="Last name" wire:model="form.last_name" autocomplete="family-name" />
        </div>
        <x-input name="form.age" id="age" label="Age" type="number" inputmode="numeric" wire:model="form.age" />
        <x-file-input name="form.photo" id="photo" label="New photo" accept="image/jpeg,image/png,image/webp" hint="Leave empty to keep your current photo." wire:model="form.photo" />

        <div class="flex items-center gap-6">
            <x-button type="submit" wire:loading.attr="disabled">Save</x-button>
            <a href="{{ route('account.password') }}" class="font-data text-sm font-semibold uppercase tracking-[0.14em] text-water-text underline">Change password</a>
        </div>
    </form>
</main>
