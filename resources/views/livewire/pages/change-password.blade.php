<main class="mx-auto max-w-md px-6 py-12">
    <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Your account</p>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Change password</h1>

    @if ($mustChange)
        <x-banner tone="pending" class="mt-6">Choose a new password before you continue</x-banner>
    @endif

    <form wire:submit="save" class="mt-8 flex flex-col gap-5" novalidate>
        <x-input name="form.current_password" id="current_password" label="Current password" type="password" wire:model="form.current_password" autocomplete="current-password" />
        <x-input name="form.password" id="password" label="New password" type="password" hint="At least 10 characters." wire:model="form.password" autocomplete="new-password" />
        <x-input name="form.password_confirmation" id="password_confirmation" label="Confirm new password" type="password" wire:model="form.password_confirmation" autocomplete="new-password" />

        <div>
            <x-button type="submit" wire:loading.attr="disabled">Change password</x-button>
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-8">
        @csrf
        <x-button type="submit" variant="ghost">Log out</x-button>
    </form>
</main>
