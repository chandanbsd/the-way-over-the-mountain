<x-layouts.app title="Choose a new password">
    <main class="mx-auto max-w-md px-6 py-12">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Almost there</p>
        <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Choose a new password</h1>

        <form method="POST" action="{{ route('password.update') }}" class="mt-8 flex flex-col gap-5">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-input name="email" label="Email" type="email" value="{{ old('email', $request->email) }}" autocomplete="email" required />
            <x-input name="password" label="New password" type="password" hint="At least 10 characters." autocomplete="new-password" required />
            <x-input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" required />
            <div>
                <x-button type="submit">Save password</x-button>
            </div>
        </form>
    </main>
</x-layouts.app>
